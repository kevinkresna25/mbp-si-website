<?php

namespace App\Filament\Resources\Transaksi\Schemas;

use App\Enums\Arah;
use App\Enums\JenisKategori;
use App\Exceptions\KeuanganException;
use App\Filament\Support\IsianRupiah;
use App\Models\Dana;
use App\Models\Kategori;
use App\Models\Rekening;
use App\Models\User;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Throwable;

class TransaksiForm
{
    private const int MAX_NOMINAL = 1_000_000_000_000;

    /** @var list<string>|null */
    private static ?array $buktiBaruTersimpan = null;

    /**
     * @return list<Component>
     */
    public static function catatFields(): array
    {
        return [
            self::tanggalField(),
            self::kategoriField(),
            self::danaField(),
            self::rekeningField(),
            self::nominalField(),
            Textarea::make('keterangan')
                ->label('Keterangan')
                ->rows(2)
                ->nullable(),
            self::buktiField(),
        ];
    }

    /**
     * @return list<Component>
     */
    public static function koreksiFields(): array
    {
        return [
            ...self::catatFields(),
            Textarea::make('alasan')
                ->label('Alasan Koreksi')
                ->rows(2)
                ->required(),
        ];
    }

    /**
     * @return list<Component>
     */
    public static function penyesuaianFields(): array
    {
        return [
            self::tanggalField(),
            Select::make('arah')
                ->label('Arah')
                ->options([
                    Arah::Masuk->value => Arah::Masuk->label(),
                    Arah::Keluar->value => Arah::Keluar->label(),
                ])
                ->required(),
            self::kategoriField(),
            self::danaField(),
            self::rekeningField(),
            self::nominalField(),
            Textarea::make('alasan')
                ->label('Alasan Penyesuaian')
                ->rows(2)
                ->required(),
            self::buktiField(),
        ];
    }

    /**
     * @return list<Component>
     */
    public static function transferFields(): array
    {
        return [
            self::tanggalField(),
            self::danaField(),
            self::rekeningField('dari_rekening_id', 'Dari Rekening'),
            self::rekeningField('ke_rekening_id', 'Ke Rekening'),
            self::nominalField(),
            Textarea::make('keterangan')
                ->label('Keterangan')
                ->rows(2)
                ->nullable(),
        ];
    }

    /**
     * @return list<Component>
     */
    public static function pindahDanaFields(): array
    {
        return [
            self::tanggalField(),
            self::danaField('dari_dana_id', 'Dari Dana'),
            self::danaField('ke_dana_id', 'Ke Dana'),
            self::rekeningField(),
            self::nominalField(),
            Textarea::make('alasan')
                ->label('Alasan')
                ->rows(2)
                ->required(),
        ];
    }

    /**
     * @return list<Component>
     */
    public static function saldoAwalFields(): array
    {
        return [
            self::tanggalField(),
            self::danaField(),
            self::rekeningField(),
            self::nominalField(),
        ];
    }

    /**
     * Menjalankan operasi Keuangan dari aksi modal dengan penanganan KeuanganException terpusat.
     *
     * @param  Closure(User): mixed  $operasi
     */
    public static function jalankan(Action $action, Closure $operasi, string $pesanSukses): void
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            $action->halt();

            return;
        }

        $sebelum = self::$buktiBaruTersimpan;
        self::$buktiBaruTersimpan = [];

        try {
            $operasi($user);
        } catch (KeuanganException $e) {
            self::hapusBuktiBaru();

            Notification::make()
                ->danger()
                ->title($e->getMessage())
                ->send();

            $action->halt();

            return;
        } catch (Throwable $e) {
            self::hapusBuktiBaru();

            throw $e;
        } finally {
            self::$buktiBaruTersimpan = $sebelum;
        }

        Notification::make()
            ->success()
            ->title($pesanSukses)
            ->send();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{tanggal: string, kategori_id: int, dana_id: int, rekening_id: int, nominal: int, keterangan: ?string, bukti: ?string}
     */
    public static function ekstrakDataBiasa(array $data, ?string $buktiLama = null): array
    {
        return [
            ...self::ekstrakDasar($data, $buktiLama),
            'keterangan' => filled($data['keterangan'] ?? null) ? (string) $data['keterangan'] : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{tanggal: string, kategori_id: int, dana_id: int, rekening_id: int, arah: string, nominal: int, bukti: ?string}
     */
    public static function ekstrakDataPenyesuaian(array $data, ?string $buktiLama = null): array
    {
        return [
            ...self::ekstrakDasar($data, $buktiLama),
            'arah' => (string) $data['arah'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{tanggal: string, kategori_id: int, dana_id: int, rekening_id: int, nominal: int, bukti: ?string}
     */
    private static function ekstrakDasar(array $data, ?string $buktiLama = null): array
    {
        return [
            'tanggal' => (string) $data['tanggal'],
            'kategori_id' => (int) $data['kategori_id'],
            'dana_id' => (int) $data['dana_id'],
            'rekening_id' => (int) $data['rekening_id'],
            'nominal' => (int) $data['nominal'],
            'bukti' => self::simpanBukti($data['bukti'] ?? null, $buktiLama),
        ];
    }

    private static function simpanBukti(mixed $bukti, ?string $buktiLama = null): ?string
    {
        if ($bukti instanceof UploadedFile) {
            $path = $bukti->storeAs('bukti-transaksi', $bukti->hashName(), [
                'disk' => 'local',
                'visibility' => 'private',
            ]);

            if (! is_string($path) || $path === '') {
                throw new KeuanganException('Berkas bukti gagal disimpan.');
            }

            if (self::$buktiBaruTersimpan !== null) {
                self::$buktiBaruTersimpan[] = $path;
            }

            return $path;
        }

        if ($bukti === null || $bukti === '' || $bukti === []) {
            return null;
        }

        if (is_string($bukti) && $buktiLama !== null && $buktiLama !== '' && $bukti === $buktiLama) {
            return $bukti;
        }

        throw new KeuanganException('Berkas bukti tidak valid.');
    }

    private static function hapusBuktiBaru(): void
    {
        if (self::$buktiBaruTersimpan === null || self::$buktiBaruTersimpan === []) {
            return;
        }

        Storage::disk('local')->delete(self::$buktiBaruTersimpan);
        self::$buktiBaruTersimpan = [];
    }

    private static function tanggalField(): DatePicker
    {
        return DatePicker::make('tanggal')
            ->label('Tanggal')
            ->default(fn (): string => now()->format('Y-m-d'))
            ->maxDate(fn (): string => now()->format('Y-m-d'))
            ->required();
    }

    private static function kategoriField(): Select
    {
        return Select::make('kategori_id')
            ->label('Kategori')
            ->options(fn (): array => self::kategoriGroupedOptions())
            ->searchable()
            ->required();
    }

    private static function danaField(string $name = 'dana_id', string $label = 'Dana'): Select
    {
        return Select::make($name)
            ->label($label)
            ->options(fn (): array => self::danaAktifOptions())
            ->searchable()
            ->required();
    }

    private static function rekeningField(string $name = 'rekening_id', string $label = 'Rekening'): Select
    {
        return Select::make($name)
            ->label($label)
            ->options(fn (): array => self::rekeningAktifOptions())
            ->searchable()
            ->required();
    }

    private static function nominalField(): TextInput
    {
        return IsianRupiah::make('nominal')
            ->label('Nominal')
            ->integer()
            ->minValue(1)
            ->maxValue(self::MAX_NOMINAL)
            ->required();
    }

    private static function buktiField(): FileUpload
    {
        return FileUpload::make('bukti')
            ->label('Bukti')
            ->disk('local')
            ->directory('bukti-transaksi')
            ->visibility('private')
            ->storeFiles(false)
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'application/pdf'])
            ->maxSize(2048)
            ->nullable();
    }

    /**
     * @return array<string, array<int, string>>
     */
    private static function kategoriGroupedOptions(): array
    {
        $hasil = [];

        foreach (JenisKategori::cases() as $jenis) {
            $items = Kategori::query()
                ->where('aktif', true)
                ->where('jenis', $jenis)
                ->orderBy('nama')
                ->pluck('nama', 'id')
                ->all();

            if ($items !== []) {
                $hasil[$jenis->label()] = $items;
            }
        }

        return $hasil;
    }

    /**
     * @return array<int, string>
     */
    private static function danaAktifOptions(): array
    {
        return Dana::query()
            ->where('aktif', true)
            ->orderBy('nama')
            ->pluck('nama', 'id')
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private static function rekeningAktifOptions(): array
    {
        return Rekening::query()
            ->where('aktif', true)
            ->orderBy('nama')
            ->pluck('nama', 'id')
            ->all();
    }
}
