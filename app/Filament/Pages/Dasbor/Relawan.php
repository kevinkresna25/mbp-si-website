<?php

namespace App\Filament\Pages\Dasbor;

use App\Enums\StatusSumbanganRelawan;
use App\Models\KlaimRelawan;
use App\Models\PengajuanPencairan;
use App\Models\Relawan as RelawanModel;
use App\Models\SumbanganRelawan;
use App\Models\User;
use App\Providers\Filament\PengurusPanelProvider;
use App\Support\Relawan\RelawanLayanan;
use App\Support\Rupiah;
use BackedEnum;
use DomainException;
use Filament\Pages\Page;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Computed;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Throwable;
use UnitEnum;

/**
 * @property-read RelawanModel $relawan
 * @property-read array{hak_diterima: int, dicairkan: int, sisa: int, menunggu_konfirmasi: int, pengajuan_menunggu: int} $ringkasan
 * @property-read int $batasPencairan
 * @property-read Collection<int, SumbanganRelawan> $menungguKonfirmasi
 * @property-read Collection<int, PengajuanPencairan> $daftarPengajuan
 * @property-read Collection<int, KlaimRelawan> $daftarKlaim
 * @property-read LengthAwarePaginator<int, SumbanganRelawan> $riwayatSumbangan
 */
class Relawan extends Page
{
    use WithFileUploads;
    use WithPagination {
        setPage as private baseSetPage;
    }

    protected static ?string $slug = 'volunteer';

    protected static ?string $title = 'Relawan';

    protected static ?string $navigationLabel = 'Relawan';

    protected static string|UnitEnum|null $navigationGroup = PengurusPanelProvider::GRUP_MILIK_SAYA;

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected string $view = 'filament.pages.dasbor.relawan';

    public string $nominal_pencairan = '';

    public string $tanggal_transfer = '';

    public string $nominal_klaim = '';

    public mixed $bukti = null;

    public string $catatan = '';

    public int $buktiKey = 0;

    public string $pesanStatus = '';

    public string $pesanGalat = '';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && RelawanModel::query()->terverifikasi()->where('user_id', $user->id)->exists();
    }

    public static function getNavigationBadge(): ?string
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            return null;
        }

        $relawan = RelawanModel::query()->terverifikasi()->where('user_id', $user->id)->first();
        if ($relawan === null) {
            return null;
        }

        $jumlah = $relawan->sumbangan()
            ->where('status', StatusSumbanganRelawan::Menunggu)
            ->count();

        return $jumlah > 0 ? (string) $jumlah : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public function mount(): void
    {
        $this->relawan;
        $this->tanggal_transfer = now('Asia/Jakarta')->toDateString();
    }

    public function getTitle(): string|Htmlable
    {
        return "Relawan {$this->relawan->kode()}";
    }

    public function setPage(mixed $page, string $pageName = 'page'): void
    {
        $sebelum = $this->getPage($pageName);
        $this->baseSetPage($page, $pageName);

        if ($this->getPage($pageName) !== $sebelum) {
            $this->js("document.getElementById('riwayat-sumbangan-heading')?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' })");
        }
    }

    #[Computed]
    public function relawan(): RelawanModel
    {
        $relawan = RelawanModel::query()
            ->terverifikasi()
            ->where('user_id', Auth::id())
            ->first();

        abort_if($relawan === null, 403);

        return $relawan;
    }

    /**
     * @return array{hak_diterima: int, dicairkan: int, sisa: int, menunggu_konfirmasi: int, pengajuan_menunggu: int}
     */
    #[Computed]
    public function ringkasan(): array
    {
        return app(RelawanLayanan::class)->ringkasan($this->relawan);
    }

    #[Computed]
    public function batasPencairan(): int
    {
        $ringkasan = $this->ringkasan;

        return max(0, $ringkasan['sisa'] - $ringkasan['pengajuan_menunggu']);
    }

    /**
     * @return Collection<int, SumbanganRelawan>
     */
    #[Computed]
    public function menungguKonfirmasi(): Collection
    {
        return SumbanganRelawan::query()
            ->with('transaksi:id,tanggal')
            ->where('relawan_id', $this->relawan->id)
            ->where('status', StatusSumbanganRelawan::Menunggu)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @return Collection<int, PengajuanPencairan>
     */
    #[Computed]
    public function daftarPengajuan(): Collection
    {
        return PengajuanPencairan::query()
            ->where('relawan_id', $this->relawan->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @return Collection<int, KlaimRelawan>
     */
    #[Computed]
    public function daftarKlaim(): Collection
    {
        return KlaimRelawan::query()
            ->where('relawan_id', $this->relawan->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @return LengthAwarePaginator<int, SumbanganRelawan>
     */
    #[Computed]
    public function riwayatSumbangan(): LengthAwarePaginator
    {
        $query = SumbanganRelawan::query()
            ->with('transaksi:id,tanggal')
            ->where('relawan_id', $this->relawan->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $hasil = $query->paginate(20);
        if ($hasil->currentPage() > $hasil->lastPage()) {
            $this->baseSetPage($hasil->lastPage());
            $hasil = $query->paginate(20, page: $hasil->lastPage());
        }

        return $hasil;
    }

    public function terima(int $id): void
    {
        $this->jawabSumbangan($id, true);
    }

    public function tolak(int $id): void
    {
        $this->jawabSumbangan($id, false);
    }

    public function ajukanPencairan(): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            abort(403);
        }

        $this->resetValidation();
        $this->pesanStatus = '';
        $this->pesanGalat = '';

        $validated = Validator::make([
            'nominal_pencairan' => $this->bacaInputNominal($this->nominal_pencairan),
        ], [
            'nominal_pencairan' => ['required', 'integer', 'min:1'],
        ], [
            'nominal_pencairan.required' => 'Nominal wajib diisi.',
            'nominal_pencairan.integer' => 'Nominal tidak terbaca. Tulis angka bulat, mis. 50000 atau 50.000.',
            'nominal_pencairan.min' => 'Nominal harus lebih dari 0.',
        ])->validate();

        try {
            app(RelawanLayanan::class)->ajukanPencairan(
                $this->relawan,
                (int) $validated['nominal_pencairan'],
                $user,
            );
        } catch (DomainException $e) {
            $this->addError('nominal_pencairan', $e->getMessage());

            return;
        }

        $this->nominal_pencairan = '';
        unset($this->ringkasan, $this->batasPencairan, $this->daftarPengajuan);
        $this->pesanStatus = 'Pengajuan pencairan dikirim.';
        $this->js("document.getElementById('status-relawan')?.focus()");
    }

    public function kirimKlaim(): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            abort(403);
        }

        $this->resetValidation();
        $this->pesanStatus = '';
        $this->pesanGalat = '';

        $hariIni = now('Asia/Jakarta')->toDateString();

        $validated = Validator::make([
            'tanggal_transfer' => $this->tanggal_transfer,
            'nominal_klaim' => $this->bacaInputNominal($this->nominal_klaim),
            'bukti' => $this->bukti,
            'catatan' => $this->catatan,
        ], [
            'tanggal_transfer' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$hariIni],
            'nominal_klaim' => ['required', 'integer', 'min:1', 'max:1000000000000'],
            'bukti' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'tanggal_transfer.required' => 'Tanggal transfer wajib diisi.',
            'tanggal_transfer.date_format' => 'Tanggal tidak valid.',
            'tanggal_transfer.before_or_equal' => 'Tanggal tidak boleh setelah hari ini.',
            'nominal_klaim.required' => 'Nominal wajib diisi.',
            'nominal_klaim.integer' => 'Nominal tidak terbaca. Tulis angka bulat, mis. 50000 atau 50.000.',
            'nominal_klaim.min' => 'Nominal harus lebih dari 0.',
            'nominal_klaim.max' => 'Nominal terlalu besar.',
            'bukti.required' => 'Bukti transfer wajib diunggah.',
            'bukti.file' => 'Berkas bukti tidak valid.',
            'bukti.mimes' => 'Bukti transfer harus berformat JPG, PNG, WebP, atau PDF.',
            'bukti.max' => 'Ukuran bukti transfer paling besar 5 MB.',
            'catatan.max' => 'Catatan paling banyak 500 karakter.',
        ])->validate();

        $path = $this->bukti->store('bukti-relawan', 'local');

        if (! is_string($path) || $path === '') {
            $this->addError('bukti', 'Berkas bukti gagal disimpan.');

            return;
        }

        try {
            app(RelawanLayanan::class)->ajukanKlaim(
                $this->relawan,
                $this->tanggal_transfer,
                (int) $validated['nominal_klaim'],
                $path,
                $this->catatan,
                $user,
            );
        } catch (Throwable $e) {
            Storage::disk('local')->delete($path);

            if ($e instanceof DomainException) {
                $this->addError($this->kolomUntukGalatKlaim($e->getMessage()), $e->getMessage());

                return;
            }

            throw $e;
        }

        $this->tanggal_transfer = $hariIni;
        $this->nominal_klaim = '';
        $this->bukti = null;
        $this->catatan = '';
        $this->buktiKey++;
        unset($this->daftarKlaim);
        $this->pesanStatus = 'Klaim terkirim. Bendahara akan memeriksanya.';
        $this->js("document.getElementById('status-relawan')?.focus()");
    }

    public function formatTanggalSumbangan(SumbanganRelawan $sumbangan): string
    {
        return $sumbangan->transaksi?->tanggal?->locale('id')->translatedFormat('j F Y')
            ?? $sumbangan->created_at?->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y')
            ?? '';
    }

    private function jawabSumbangan(int $id, bool $terima): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            abort(403);
        }

        $this->resetValidation();
        $this->pesanStatus = '';
        $this->pesanGalat = '';

        $sumbangan = SumbanganRelawan::query()->findOrFail($id);

        try {
            app(RelawanLayanan::class)->jawab($sumbangan, $terima, $user);
        } catch (DomainException $e) {
            $this->pesanGalat = $e->getMessage();

            return;
        }

        unset($this->ringkasan, $this->batasPencairan, $this->menungguKonfirmasi, $this->riwayatSumbangan);
        $this->pesanStatus = $terima ? 'Sumbangan diterima.' : 'Sumbangan ditolak.';
        $this->js("document.getElementById('status-relawan')?.focus()");
    }

    private function bacaInputNominal(string $input): int|string|null
    {
        $kosong = preg_replace('/^[\s\x{00A0}]+|[\s\x{00A0}]+$/u', '', $input) === '';

        if ($kosong) {
            return null;
        }

        return Rupiah::parse($input) ?? 'invalid';
    }

    private function kolomUntukGalatKlaim(string $pesan): string
    {
        return match (true) {
            str_starts_with($pesan, 'Tanggal') => 'tanggal_transfer',
            str_starts_with($pesan, 'Nominal') => 'nominal_klaim',
            str_contains($pesan, 'bukti') => 'bukti',
            str_starts_with($pesan, 'Catatan') => 'catatan',
            default => 'klaim',
        };
    }
}
