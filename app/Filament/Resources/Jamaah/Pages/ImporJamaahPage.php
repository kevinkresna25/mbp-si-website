<?php

namespace App\Filament\Resources\Jamaah\Pages;

use App\Exceptions\KontenException;
use App\Filament\Resources\Jamaah\JamaahResource;
use App\Models\Jamaah;
use App\Models\User;
use App\Support\BarisImpor;
use App\Support\ImporJamaah;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Facades\FilamentView;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * @property-read Schema $form
 * @property-read array{siap: int, mungkin_sama: int, salah: int} $ringkasanStatus
 * @property-read int $jumlahDipilih
 */
class ImporJamaahPage extends Page
{
    private const int MAKS_KB = 1024;

    protected static string $resource = JamaahResource::class;

    protected static ?string $title = 'Impor Jamaah';

    protected static ?string $breadcrumb = 'Impor CSV';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.impor-jamaah';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * @var list<array{
     *     nomor: int,
     *     nama: string,
     *     alamat: string,
     *     no_wa: ?string,
     *     jenis_kelamin: ?string,
     *     status: string,
     *     alasan: list<string>,
     * }>
     */
    #[Locked]
    public array $pratinjau = [];

    /**
     * @var array<int, int|string>
     */
    public array $barisDipilih = [];

    #[Locked]
    public bool $sudahDiperiksa = false;

    #[Locked]
    public ?string $namaBerkasSementara = null;

    public string $statusPengumuman = '';

    public static function canAccess(array $parameters = []): bool
    {
        return Gate::allows('create', Jamaah::class);
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                FileUpload::make('berkas')
                    ->label('Berkas CSV')
                    ->acceptedFileTypes([
                        'text/csv',
                        'text/plain',
                        'application/csv',
                        'application/vnd.ms-excel',
                    ])
                    ->mimeTypeMap(['csv' => 'text/csv'])
                    ->maxSize(self::MAKS_KB)
                    ->storeFiles(false)
                    ->preventFilePathTampering()
                    ->required()
                    ->validationMessages([
                        'required' => 'Pilih berkas CSV terlebih dahulu.',
                    ])
                    ->rules([
                        static fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                            if (! $value instanceof UploadedFile) {
                                return;
                            }

                            if (strtolower($value->getClientOriginalExtension()) !== 'csv') {
                                $fail('Berkas harus berformat CSV (.csv).');
                            }
                        },
                    ])
                    ->helperText('Di Excel: Simpan Sebagai → CSV.'),
            ])
            ->statePath('data');
    }

    public function updatingData(mixed $value, ?string $key = null): void
    {
        $berkasLama = $this->ekstrakSemuaBerkas($this->data['berkas'] ?? null);
        if ($berkasLama === []) {
            return;
        }

        if ($key !== null && str_starts_with($key, 'berkas.')) {
            $uuid = substr($key, strlen('berkas.'));
            if ($value instanceof TemporaryUploadedFile) {
                $this->hapusDaftarBerkasSelain($berkasLama, $value->getFilename());
            } elseif (is_array($this->data['berkas'] ?? null) && ($this->data['berkas'][$uuid] ?? null) instanceof TemporaryUploadedFile) {
                $this->hapusBerkasJikaAda($this->data['berkas'][$uuid]);
            }

            return;
        }

        if ($key === 'berkas') {
            $namaBaru = $this->ekstrakBerkas($value)?->getFilename();
            $this->hapusDaftarBerkasSelain($berkasLama, $namaBaru);

            return;
        }

        if ($key === null && is_array($value)) {
            $namaBaru = $this->ekstrakBerkas($value['berkas'] ?? null)?->getFilename();
            $this->hapusDaftarBerkasSelain($berkasLama, $namaBaru);
        }
    }

    public function updatedData(mixed $value, ?string $key = null): void
    {
        if ($key !== null && str_starts_with($key, 'berkas.')) {
            $uuid = substr($key, strlen('berkas.'));
            if ($uuid !== '' && $value instanceof TemporaryUploadedFile) {
                $this->hapusDaftarBerkasSelain(
                    $this->ekstrakSemuaBerkas($this->data['berkas'] ?? null),
                    $value->getFilename(),
                );
                $this->data['berkas'] = [$uuid => $value];
            }
        } elseif ($key === 'berkas' && is_array($value) && count($value) > 1) {
            $kunciAkhir = array_key_last($value);
            if ($kunciAkhir !== null) {
                $berkasAkhir = $value[$kunciAkhir] instanceof TemporaryUploadedFile ? $value[$kunciAkhir] : null;
                $this->hapusDaftarBerkasSelain(
                    $this->ekstrakSemuaBerkas($value),
                    $berkasAkhir?->getFilename(),
                );
                $this->data['berkas'] = [$kunciAkhir => $value[$kunciAkhir]];
            }
        }

        if ($key === null || $key === 'berkas' || str_starts_with($key, 'berkas.')) {
            $berkas = $this->ekstrakBerkasDariData();
            if ($berkas?->getFilename() !== $this->namaBerkasSementara) {
                $this->hapusBerkasMenurutNama($this->namaBerkasSementara, kecuali: $berkas?->getFilename());
                $this->resetPratinjau();
            }
        }
    }

    public function unduhContoh(): StreamedResponse
    {
        abort_unless(static::canAccess(), 403);

        return response()->streamDownload(function (): void {
            echo ImporJamaah::contoh();
        }, 'contoh-impor-jamaah.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function periksa(): void
    {
        abort_unless(static::canAccess(), 403);

        $berkasSebelum = $this->ekstrakBerkasDariData();
        $this->resetErrorBag();
        $this->resetPratinjau();

        try {
            $state = $this->form->getState();
        } catch (ValidationException $e) {
            $this->hapusBerkasJikaAda($berkasSebelum);
            $this->data['berkas'] = [];

            throw $e;
        }

        $berkas = $this->ekstrakBerkas($state['berkas'] ?? null) ?? $this->ekstrakBerkasDariData();

        if (! $berkas instanceof TemporaryUploadedFile || ! $berkas->exists()) {
            $this->gagalDenganHapusBerkas($berkasSebelum, 'Pilih berkas CSV terlebih dahulu.');
        }

        $isi = $berkas->get();
        if (! is_string($isi)) {
            $this->gagalDenganHapusBerkas($berkas, 'Berkas CSV tidak dapat dibaca.');
        }

        try {
            $hasil = ImporJamaah::baca($isi);
        } catch (KontenException $e) {
            $this->gagalDenganHapusBerkas($berkas, $e->getMessage());
        }

        $this->namaBerkasSementara = $berkas->getFilename();
        $this->pratinjau = array_map(
            fn (BarisImpor $baris): array => [
                'nomor' => $baris->nomor,
                'nama' => $baris->nama,
                'alamat' => $baris->alamat,
                'no_wa' => $baris->noWa,
                'jenis_kelamin' => $baris->jenisKelamin?->label(),
                'status' => $baris->status,
                'alasan' => $baris->alasan,
            ],
            $hasil,
        );
        $this->barisDipilih = collect($hasil)
            ->filter(fn (BarisImpor $baris): bool => $baris->status === BarisImpor::STATUS_SIAP)
            ->map(fn (BarisImpor $baris): int => $baris->nomor)
            ->values()
            ->all();
        $this->sudahDiperiksa = true;

        unset($this->ringkasanStatus, $this->jumlahDipilih);

        $ringkasan = $this->ringkasanStatus;
        $this->statusPengumuman = "Pemeriksaan selesai: {$ringkasan['siap']} siap, {$ringkasan['mungkin_sama']} mungkin sama, {$ringkasan['salah']} salah.";
    }

    public function impor(): void
    {
        abort_unless(static::canAccess(), 403);

        $user = auth()->user();
        if (! $user instanceof User) {
            abort(403);
        }

        if (! $this->sudahDiperiksa || $this->namaBerkasSementara === null) {
            Notification::make()
                ->danger()
                ->title('Silakan periksa berkas CSV terlebih dahulu.')
                ->send();

            return;
        }

        $berkasAktif = $this->ekstrakBerkasDariData();
        if ($berkasAktif !== null && $berkasAktif->getFilename() !== $this->namaBerkasSementara) {
            $this->resetPratinjau();
            $this->tampilkanGalatBerkas('Berkas telah berubah. Silakan klik Periksa kembali.');
        }

        $berkas = $this->muatBerkasSementara($this->namaBerkasSementara);
        if ($berkas === null || ! $berkas->exists()) {
            $this->resetPratinjau();
            $this->tampilkanGalatBerkas('Berkas sementara tidak ditemukan. Silakan unggah ulang dan periksa kembali.');
        }

        if ($berkas->getSize() > self::MAKS_KB * 1024) {
            $this->gagalDenganHapusBerkas($berkas, 'Ukuran berkas tidak boleh lebih dari 1 MB.');
        }

        $isi = $berkas->get();
        if (! is_string($isi)) {
            $this->gagalDenganHapusBerkas($berkas, 'Berkas CSV tidak dapat dibaca.');
        }

        try {
            $jumlah = ImporJamaah::simpan($isi, $this->barisDipilih, $user);
        } catch (KontenException $e) {
            $this->gagalDenganHapusBerkas($berkas, $e->getMessage());
        }

        if ($jumlah === 0) {
            Notification::make()
                ->danger()
                ->title('Tidak ada baris sah yang dipilih untuk diimpor.')
                ->send();

            return;
        }

        $this->hapusBerkasJikaAda($berkas);

        $this->data['berkas'] = [];
        $this->resetPratinjau();

        Notification::make()
            ->success()
            ->title("{$jumlah} jamaah ditambahkan.")
            ->send();

        $url = JamaahResource::getUrl('index');
        $this->redirect($url, navigate: FilamentView::hasSpaMode($url));
    }

    /**
     * @return array{siap: int, mungkin_sama: int, salah: int}
     */
    #[Computed]
    public function ringkasanStatus(): array
    {
        $hitungan = [
            'siap' => 0,
            'mungkin_sama' => 0,
            'salah' => 0,
        ];

        foreach ($this->pratinjau as $baris) {
            if (isset($hitungan[$baris['status']])) {
                $hitungan[$baris['status']]++;
            }
        }

        return $hitungan;
    }

    #[Computed]
    public function jumlahDipilih(): int
    {
        $nomorSah = [];
        foreach ($this->pratinjau as $baris) {
            if ($baris['status'] !== BarisImpor::STATUS_SALAH) {
                $nomorSah[$baris['nomor']] = true;
            }
        }

        $terpilih = [];
        foreach ($this->barisDipilih as $nomor) {
            if (is_int($nomor) || (is_string($nomor) && ctype_digit($nomor))) {
                $angka = (int) $nomor;
                if (isset($nomorSah[$angka])) {
                    $terpilih[$angka] = true;
                }
            }
        }

        return count($terpilih);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('kembali')
                ->label('Kembali ke daftar')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(fn (): string => JamaahResource::getUrl('index')),
        ];
    }

    private function ekstrakBerkasDariData(): ?TemporaryUploadedFile
    {
        return $this->ekstrakBerkas($this->data['berkas'] ?? null);
    }

    private function ekstrakBerkas(mixed $nilai): ?TemporaryUploadedFile
    {
        if ($nilai instanceof TemporaryUploadedFile) {
            return $nilai;
        }

        if (! is_array($nilai)) {
            return null;
        }

        $terakhir = null;
        foreach ($nilai as $item) {
            if ($item instanceof TemporaryUploadedFile) {
                $terakhir = $item;
            }
        }

        return $terakhir;
    }

    /**
     * @return list<TemporaryUploadedFile>
     */
    private function ekstrakSemuaBerkas(mixed $nilai): array
    {
        if ($nilai instanceof TemporaryUploadedFile) {
            return [$nilai];
        }

        if (! is_array($nilai)) {
            return [];
        }

        $daftar = [];
        foreach ($nilai as $item) {
            if ($item instanceof TemporaryUploadedFile) {
                $daftar[] = $item;
            }
        }

        return $daftar;
    }

    /**
     * @param  list<TemporaryUploadedFile>  $daftarBerkas
     */
    private function hapusDaftarBerkasSelain(array $daftarBerkas, ?string $namaDipertahankan): void
    {
        foreach ($daftarBerkas as $berkas) {
            if ($namaDipertahankan !== null && $berkas->getFilename() === $namaDipertahankan) {
                continue;
            }

            $this->hapusBerkasJikaAda($berkas);
        }
    }

    private function hapusBerkasMenurutNama(?string $namaBerkas, ?string $kecuali = null): void
    {
        if ($namaBerkas === null || $namaBerkas === '' || $namaBerkas === $kecuali) {
            return;
        }

        $this->hapusBerkasJikaAda($this->muatBerkasSementara($namaBerkas));
    }

    private function hapusBerkasJikaAda(?TemporaryUploadedFile $berkas): void
    {
        if ($berkas === null) {
            return;
        }

        $namaBerkas = $berkas->getFilename();
        if ($berkas->exists()) {
            $berkas->delete();
        }

        if ($namaBerkas !== '') {
            $disk = FileUploadConfiguration::storage();
            $pathJson = FileUploadConfiguration::path($namaBerkas.'.json');
            if ($disk->exists($pathJson)) {
                $disk->delete($pathJson);
            }
        }
    }

    private function muatBerkasSementara(string $namaBerkas): ?TemporaryUploadedFile
    {
        if (
            $namaBerkas === ''
            || str_contains($namaBerkas, '/')
            || str_contains($namaBerkas, '\\')
            || str_contains($namaBerkas, '..')
        ) {
            return null;
        }

        return TemporaryUploadedFile::createFromLivewire($namaBerkas);
    }

    private function gagalDenganHapusBerkas(?TemporaryUploadedFile $berkas, string $pesan): never
    {
        $this->hapusBerkasJikaAda($berkas);
        $this->data['berkas'] = [];
        $this->resetPratinjau();
        $this->tampilkanGalatBerkas($pesan);
    }

    private function tampilkanGalatBerkas(string $pesan): never
    {
        Notification::make()
            ->danger()
            ->title($pesan)
            ->send();

        throw ValidationException::withMessages([
            'data.berkas' => $pesan,
        ]);
    }

    private function resetPratinjau(): void
    {
        $this->pratinjau = [];
        $this->barisDipilih = [];
        $this->sudahDiperiksa = false;
        $this->namaBerkasSementara = null;
        $this->statusPengumuman = '';

        unset($this->ringkasanStatus, $this->jumlahDipilih);
    }
}
