<?php

namespace App\Filament\Resources\Relawan;

use App\Exceptions\RelawanException;
use App\Filament\Resources\Relawan\Pages\ListRelawan;
use App\Filament\Resources\Relawan\Tables\RelawanTable;
use App\Models\Relawan;
use App\Models\User;
use App\Support\Relawan\RelawanLayanan;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use UnitEnum;

class RelawanResource extends Resource
{
    protected static ?string $model = Relawan::class;

    protected static string|UnitEnum|null $navigationGroup = 'Relawan';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Relawan';

    protected static ?string $modelLabel = 'Relawan';

    protected static ?string $pluralModelLabel = 'Relawan';

    protected static ?string $slug = 'volunteers';

    public static function table(Table $table): Table
    {
        return RelawanTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRelawan::route('/'),
        ];
    }

    /**
     * Membuat field Select Jamaah yang dapat dicari dengan format "Nama — Alamat".
     */
    public static function selectJamaah(?Relawan $draf = null): Select
    {
        $opsiAwal = function () use ($draf): array {
            $opsi = RelawanLayanan::pilihanJamaah();

            if ($draf !== null && $draf->user !== null) {
                $draf->user->loadMissing('jamaah');

                if ($draf->user->jamaah !== null && ! array_key_exists($draf->user_id, $opsi)) {
                    return [$draf->user_id => self::labelJamaah($draf->user)] + $opsi;
                }
            }

            return $opsi;
        };

        return Select::make('user_id')
            ->label('Jamaah')
            ->options($opsiAwal)
            ->searchable()
            ->getSearchResultsUsing(function (string $search) use ($draf): array {
                $hasil = RelawanLayanan::pilihanJamaah($search);

                if ($draf !== null && $draf->user !== null) {
                    $draf->user->loadMissing('jamaah');
                    $cari = trim($search);

                    if (
                        $draf->user->jamaah !== null
                        && ($cari === '' || Str::contains(Str::lower($draf->user->nama_lengkap), Str::lower($cari)))
                        && ! array_key_exists($draf->user_id, $hasil)
                    ) {
                        return [$draf->user_id => self::labelJamaah($draf->user)] + $hasil;
                    }
                }

                return $hasil;
            })
            ->getOptionLabelUsing(function (mixed $value) use ($draf): ?string {
                if (! is_numeric($value)) {
                    return null;
                }

                $userId = (int) $value;
                $query = User::query()->with('jamaah');

                if ($draf !== null && $userId === $draf->user_id) {
                    $pengguna = $query->find($userId);

                    return $pengguna !== null && $pengguna->jamaah !== null
                        ? self::labelJamaah($pengguna)
                        : null;
                }

                $pengguna = $query->whereDoesntHave('relawan')->find($userId);

                return $pengguna !== null && $pengguna->dataDiriLengkap()
                    ? self::labelJamaah($pengguna)
                    : null;
            })
            ->required();
    }

    /**
     * Membuat field angka Nomor relawan tanpa menduplikasi aturan domain layanan.
     */
    public static function inputNomor(?Closure $default = null): TextInput
    {
        $input = TextInput::make('nomor')
            ->label('Nomor')
            ->integer()
            ->required();

        if ($default !== null) {
            $input->default($default);
        }

        return $input;
    }

    /**
     * Menyusun deskripsi modal konfirmasi verifikasi relawan beserta daftar nomor dan nama.
     *
     * @param  Collection<int, Relawan>  $records
     */
    public static function deskripsiVerifikasi(Collection $records): HtmlString
    {
        $records->each(fn (Relawan $record): Relawan => $record->loadMissing('user.jamaah'));

        $daftar = $records
            ->filter(fn (Relawan $record): bool => $record->isDraf())
            ->sortBy('nomor')
            ->map(fn (Relawan $record): string => e("{$record->kode()} \u{2192} ".($record->user?->nama_lengkap ?? '—')))
            ->implode('<br>');

        $header = e('Sesudah diverifikasi, nomor tidak bisa diubah lagi. Periksa daftar ini:');

        return new HtmlString($daftar !== '' ? "{$header}<br>{$daftar}" : $header);
    }

    /**
     * Menjalankan aksi pengelolaan relawan dan menampilkan galat layanan sebagai notifikasi.
     *
     * @param  Closure(User): ?string  $operasi
     */
    public static function jalankan(Action $action, Closure $operasi, ?string $pesanSukses = null): void
    {
        $oleh = auth()->user();

        if (! $oleh instanceof User) {
            $action->halt();

            return;
        }

        try {
            $pesan = $operasi($oleh);
        } catch (RelawanException|AuthorizationException $e) {
            Notification::make()
                ->danger()
                ->title($e->getMessage())
                ->send();

            $action->halt();

            return;
        }

        $judul = is_string($pesan) ? $pesan : $pesanSukses;

        if ($judul !== null && $judul !== '') {
            Notification::make()
                ->success()
                ->title($judul)
                ->send();
        }
    }

    private static function labelJamaah(User $pengguna): string
    {
        return "{$pengguna->nama_lengkap} \u{2014} {$pengguna->jamaah?->alamat}";
    }
}
