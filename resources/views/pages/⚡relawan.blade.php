<?php

use App\Enums\StatusPengajuan;
use App\Enums\StatusSumbanganRelawan;
use App\Models\KlaimRelawan;
use App\Models\PengajuanPencairan;
use App\Models\Relawan;
use App\Models\SumbanganRelawan;
use App\Support\Relawan\RelawanLayanan;
use App\Support\Rupiah;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

new class extends Component
{
    use WithFileUploads;
    use WithPagination {
        setPage as private baseSetPage;
    }

    public string $nominal_pencairan = '';

    public string $tanggal_transfer = '';

    public string $nominal_klaim = '';

    public mixed $bukti = null;

    public string $catatan = '';

    public int $buktiKey = 0;

    public string $pesanStatus = '';

    public string $pesanGalat = '';

    public function mount(): void
    {
        $this->relawan;
        $this->tanggal_transfer = now('Asia/Jakarta')->toDateString();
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
    public function relawan(): Relawan
    {
        $relawan = Relawan::query()
            ->where('user_id', Auth::id())
            ->first();

        abort_if($relawan === null, 404);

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
                Auth::user(),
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
                Auth::user(),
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

    public function render(): mixed
    {
        return $this->view()
            ->title("Relawan {$this->relawan->kode()}");
    }

    public function formatTanggalSumbangan(SumbanganRelawan $sumbangan): string
    {
        return $sumbangan->transaksi?->tanggal?->locale('id')->translatedFormat('j F Y')
            ?? $sumbangan->created_at?->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y')
            ?? '';
    }

    private function jawabSumbangan(int $id, bool $terima): void
    {
        $this->resetValidation();
        $this->pesanStatus = '';
        $this->pesanGalat = '';

        $sumbangan = SumbanganRelawan::query()->findOrFail($id);

        try {
            app(RelawanLayanan::class)->jawab($sumbangan, $terima, Auth::user());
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
};
?>

@php
    $lengkung = '<svg aria-hidden="true" viewBox="0 0 16 12" class="mr-2 inline size-[0.8em] align-[-0.05em]" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12V8a6 6 0 0 1 12 0v4"/></svg>';
    $ringkasanKartu = [
        ['label' => 'Hak diterima', 'nilai' => $this->ringkasan['hak_diterima']],
        ['label' => 'Sudah dicairkan', 'nilai' => $this->ringkasan['dicairkan']],
        ['label' => 'Sisa hak', 'nilai' => $this->ringkasan['sisa']],
        ['label' => 'Pengajuan menunggu', 'nilai' => $this->ringkasan['pengajuan_menunggu']],
    ];
    $galatPencairan = $errors->get('nominal_pencairan');
    $galatKlaim = collect(['klaim', 'tanggal_transfer', 'nominal_klaim', 'bukti', 'catatan'])
        ->flatMap(fn (string $kolom): array => $errors->get($kolom))
        ->all();
    $kelasStatusPengajuan = static fn (StatusPengajuan $status): string => match ($status) {
        StatusPengajuan::Disetujui => 'border-neutral-900 bg-neutral-900 text-white',
        StatusPengajuan::Ditolak => 'border-[color:light-dark(#b91c1c,#fca5a5)] text-[color:light-dark(#b91c1c,#fca5a5)]',
        StatusPengajuan::Menunggu => 'border-neutral-400 bg-white text-neutral-900',
    };
    $kelasStatusSumbangan = static fn (StatusSumbanganRelawan $status): string => match ($status) {
        StatusSumbanganRelawan::Diterima => 'border-neutral-900 bg-neutral-900 text-white',
        StatusSumbanganRelawan::Ditolak => 'border-[color:light-dark(#b91c1c,#fca5a5)] text-[color:light-dark(#b91c1c,#fca5a5)]',
        StatusSumbanganRelawan::Menunggu => 'border-neutral-400 bg-white text-neutral-900',
    };
@endphp

<div class="mx-auto max-w-3xl space-y-10">
    <header class="space-y-3">
        <h1 class="text-2xl font-bold tracking-tight text-neutral-900 sm:text-3xl">
            Relawan {{ $this->relawan->kode() }}
        </h1>

        @if (! $this->relawan->aktif)
            <p class="border-y border-neutral-200 bg-white px-4 py-3 text-neutral-700">
                Status Anda nonaktif. Sumbangan baru tidak lagi tercatat, tetapi sisa hak tetap bisa dicairkan.
            </p>
        @endif
    </header>

    <div id="status-relawan" tabindex="-1" role="status" aria-live="polite" aria-atomic="true" class="focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900">
        @if ($pesanStatus !== '')
            <p class="border-y border-neutral-200 bg-white px-4 py-3 text-neutral-900">
                {{ $pesanStatus }}
            </p>
        @endif
    </div>

    <div role="alert" aria-atomic="true">
        @if ($pesanGalat !== '')
            <p class="border-y border-[color:light-dark(#b91c1c,#fca5a5)] bg-white px-4 py-3 text-[color:light-dark(#b91c1c,#fca5a5)]">
                {{ $pesanGalat }}
            </p>
        @endif
    </div>

    <section aria-labelledby="ringkasan-heading" class="space-y-5">
        <h2 id="ringkasan-heading" class="text-xl font-bold text-neutral-900">
            {!! $lengkung !!}Ringkasan
        </h2>

        <dl class="grid grid-cols-1 gap-4 border-y border-neutral-200 py-5 sm:grid-cols-2">
            @foreach ($ringkasanKartu as $kartu)
                <div>
                    <dt class="text-sm font-medium text-neutral-600">{{ $kartu['label'] }}</dt>
                    <dd class="mt-1 text-xl font-bold tabular-nums text-neutral-900 [overflow-wrap:anywhere]">
                        {{ Rupiah::format($kartu['nilai']) }}
                    </dd>
                </div>
            @endforeach
        </dl>
    </section>

    <section aria-labelledby="menunggu-konfirmasi-heading" class="space-y-5">
        <div class="space-y-2">
            <h2 id="menunggu-konfirmasi-heading" class="text-xl font-bold text-neutral-900">
                {!! $lengkung !!}Menunggu konfirmasi Anda
            </h2>
            <p class="text-neutral-600">
                Periksa apakah sumbangan ini memang dari relasi Anda. Tiga digit terakhir nominal bisa saja kebetulan sama.
            </p>
        </div>

        @if ($this->menungguKonfirmasi->isEmpty())
            <p class="border-y border-neutral-200 py-5 text-neutral-600">
                Tidak ada sumbangan yang menunggu.
            </p>
        @else
            <ul class="divide-y divide-neutral-200 border-y border-neutral-200">
                @foreach ($this->menungguKonfirmasi as $sumbangan)
                    @php
                        $tanggalLabel = $this->formatTanggalSumbangan($sumbangan);
                    @endphp
                    <li wire:key="menunggu-{{ $sumbangan->id }}" class="py-5">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div class="min-w-0 space-y-1">
                                <p class="text-lg font-bold tabular-nums text-neutral-900">
                                    {{ Rupiah::format($sumbangan->nominal) }}
                                </p>
                                <p class="text-sm font-semibold tabular-nums text-neutral-700">
                                    Hak: {{ Rupiah::format($sumbangan->hak) }}
                                </p>
                                <p class="text-sm text-neutral-600">
                                    {{ $tanggalLabel }} · {{ $sumbangan->jalur->label() }}
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-3">
                                <button
                                    type="button"
                                    wire:click="terima({{ $sumbangan->id }})"
                                    wire:loading.attr="disabled"
                                    wire:target="terima({{ $sumbangan->id }}),tolak({{ $sumbangan->id }})"
                                    aria-label="Terima sumbangan {{ Rupiah::format($sumbangan->nominal) }}, {{ $tanggalLabel }}"
                                    class="inline-flex min-h-11 cursor-pointer items-center rounded-lg border border-neutral-900 bg-neutral-900 px-4 py-2 text-sm font-semibold text-white hover:bg-neutral-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 disabled:cursor-wait disabled:opacity-60"
                                >
                                    Terima
                                </button>

                                <button
                                    type="button"
                                    wire:click="tolak({{ $sumbangan->id }})"
                                    wire:confirm="Tolak sumbangan ini? Hak untuk sumbangan ini menjadi Rp0."
                                    wire:loading.attr="disabled"
                                    wire:target="terima({{ $sumbangan->id }}),tolak({{ $sumbangan->id }})"
                                    aria-label="Tolak sumbangan {{ Rupiah::format($sumbangan->nominal) }}, {{ $tanggalLabel }}"
                                    class="inline-flex min-h-11 cursor-pointer items-center rounded-lg border border-neutral-300 bg-white px-4 py-2 text-sm font-semibold text-neutral-900 hover:bg-neutral-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 disabled:cursor-wait disabled:opacity-60"
                                >
                                    Tolak
                                </button>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section aria-labelledby="ajukan-pencairan-heading" class="space-y-5">
        <h2 id="ajukan-pencairan-heading" class="text-xl font-bold text-neutral-900">
            {!! $lengkung !!}Ajukan pencairan
        </h2>

        <form wire:submit="ajukanPencairan" novalidate class="space-y-5 border-y border-neutral-200 py-6">
            <div role="alert" aria-atomic="true">
                @if (count($galatPencairan) === 1)
                    <p class="border-y border-[color:light-dark(#b91c1c,#fca5a5)] bg-white px-4 py-3 text-[color:light-dark(#b91c1c,#fca5a5)]">
                        {{ $galatPencairan[0] }}
                    </p>
                @elseif (count($galatPencairan) > 1)
                    <ul class="list-disc space-y-1 border-y border-[color:light-dark(#b91c1c,#fca5a5)] bg-white py-3 pr-4 pl-9 text-[color:light-dark(#b91c1c,#fca5a5)]">
                        @foreach ($galatPencairan as $galat)
                            <li>{{ $galat }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div>
                <label for="nominal_pencairan" class="block font-semibold text-neutral-900">
                    Nominal (Rp)
                </label>
                <div class="kolom-isian flex items-center px-0 py-0 focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-neutral-900">
                    <span class="pl-3.5 font-semibold text-neutral-600 select-none" aria-hidden="true">Rp</span>
                    <input
                        id="nominal_pencairan"
                        name="nominal_pencairan"
                        type="text"
                        inputmode="numeric"
                        autocomplete="off"
                        required
                        wire:model="nominal_pencairan"
                        aria-describedby="{{ $errors->has('nominal_pencairan') ? 'nominal_pencairan-bantuan nominal_pencairan-error' : 'nominal_pencairan-bantuan' }}"
                        @error('nominal_pencairan') aria-invalid="true" @enderror
                        class="min-h-11 w-full bg-transparent px-2.5 py-2.5 text-base tabular-nums text-neutral-900 focus:outline-none"
                    >
                </div>
                <p id="nominal_pencairan-bantuan" class="mt-1.5 text-sm text-neutral-600 tabular-nums">
                    Paling banyak {{ Rupiah::format($this->batasPencairan) }}.
                </p>
                @error('nominal_pencairan')
                    <p id="nominal_pencairan-error" class="mt-1.5 text-base font-medium text-[color:light-dark(#b91c1c,#fca5a5)]">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div class="pt-2">
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="ajukanPencairan"
                    class="flex min-h-12 w-full cursor-pointer items-center justify-center rounded-[1.75rem_1.75rem_0.75rem_0.75rem] bg-grafit px-6 text-center text-lg font-bold text-[#f6f3ee] ring-1 ring-grafit-garis hover:bg-[#33363c] focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 disabled:cursor-wait disabled:opacity-60 sm:w-fit"
                >
                    <span wire:loading.remove wire:target="ajukanPencairan">Ajukan</span>
                    <span wire:loading wire:target="ajukanPencairan">Mengajukan…</span>
                </button>
            </div>
        </form>

        <div class="space-y-3">
            <h3 class="text-lg font-bold text-neutral-900">Daftar pengajuan</h3>

            @if ($this->daftarPengajuan->isEmpty())
                <p class="border-y border-neutral-200 py-5 text-neutral-600">
                    Belum ada pengajuan pencairan.
                </p>
            @else
                <ul class="divide-y divide-neutral-200 border-y border-neutral-200">
                    @foreach ($this->daftarPengajuan as $pengajuan)
                        <li wire:key="pengajuan-{{ $pengajuan->id }}" class="py-5">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0 space-y-1">
                                    <p class="text-lg font-bold tabular-nums text-neutral-900">
                                        {{ Rupiah::format($pengajuan->nominal) }}
                                    </p>
                                    @if ($pengajuan->created_at !== null)
                                        <p class="text-sm text-neutral-700">
                                            {{ $pengajuan->created_at->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H:i') }} WIB
                                        </p>
                                    @endif
                                </div>

                                <span @class([
                                    'inline-flex items-center rounded-md border px-2.5 py-1 text-sm font-semibold',
                                    $kelasStatusPengajuan($pengajuan->status),
                                ])>
                                    {{ $pengajuan->status->label() }}
                                </span>
                            </div>

                            @if ($pengajuan->status === StatusPengajuan::Ditolak && filled($pengajuan->alasan_tolak))
                                <p class="mt-2 text-sm text-neutral-700 [overflow-wrap:anywhere]">
                                    Alasan penolakan: {{ $pengajuan->alasan_tolak }}
                                </p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    <section aria-labelledby="klaim-sumbangan-heading" class="space-y-5">
        <h2 id="klaim-sumbangan-heading" class="text-xl font-bold text-neutral-900">
            {!! $lengkung !!}Klaim sumbangan tanpa ekor
        </h2>

        <form wire:submit="kirimKlaim" novalidate class="space-y-5 border-y border-neutral-200 py-6">
            <div role="alert" aria-atomic="true">
                @if (count($galatKlaim) === 1)
                    <p class="border-y border-[color:light-dark(#b91c1c,#fca5a5)] bg-white px-4 py-3 text-[color:light-dark(#b91c1c,#fca5a5)]">
                        {{ $galatKlaim[0] }}
                    </p>
                @elseif (count($galatKlaim) > 1)
                    <ul class="list-disc space-y-1 border-y border-[color:light-dark(#b91c1c,#fca5a5)] bg-white py-3 pr-4 pl-9 text-[color:light-dark(#b91c1c,#fca5a5)]">
                        @foreach ($galatKlaim as $galat)
                            <li>{{ $galat }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div>
                <label for="tanggal_transfer" class="block font-semibold text-neutral-900">
                    Tanggal transfer
                </label>
                <input
                    id="tanggal_transfer"
                    name="tanggal_transfer"
                    type="date"
                    max="{{ now('Asia/Jakarta')->toDateString() }}"
                    required
                    wire:model="tanggal_transfer"
                    @error('tanggal_transfer') aria-invalid="true" aria-describedby="tanggal_transfer-error" @enderror
                    class="kolom-isian tabular-nums"
                >
                @error('tanggal_transfer')
                    <p id="tanggal_transfer-error" class="mt-1.5 text-base font-medium text-[color:light-dark(#b91c1c,#fca5a5)]">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div>
                <label for="nominal_klaim" class="block font-semibold text-neutral-900">
                    Nominal (Rp)
                </label>
                <div class="kolom-isian flex items-center px-0 py-0 focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-neutral-900">
                    <span class="pl-3.5 font-semibold text-neutral-600 select-none" aria-hidden="true">Rp</span>
                    <input
                        id="nominal_klaim"
                        name="nominal_klaim"
                        type="text"
                        inputmode="numeric"
                        autocomplete="off"
                        required
                        wire:model="nominal_klaim"
                        aria-describedby="{{ $errors->has('nominal_klaim') ? 'nominal_klaim-bantuan nominal_klaim-error' : 'nominal_klaim-bantuan' }}"
                        @error('nominal_klaim') aria-invalid="true" @enderror
                        class="min-h-11 w-full bg-transparent px-2.5 py-2.5 text-base tabular-nums text-neutral-900 focus:outline-none"
                    >
                </div>
                <p id="nominal_klaim-bantuan" class="mt-1.5 text-sm text-neutral-600">
                    Contoh: 50000 atau 50.000
                </p>
                @error('nominal_klaim')
                    <p id="nominal_klaim-error" class="mt-1.5 text-base font-medium text-[color:light-dark(#b91c1c,#fca5a5)]">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div>
                <label for="bukti" class="block font-semibold text-neutral-900">
                    Bukti transfer
                </label>
                <input
                    id="bukti"
                    name="bukti"
                    type="file"
                    wire:key="bukti-{{ $buktiKey }}"
                    accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf"
                    required
                    wire:model="bukti"
                    aria-describedby="{{ $errors->has('bukti') ? 'bukti-help bukti-error' : 'bukti-help' }}"
                    @error('bukti') aria-invalid="true" @enderror
                    class="kolom-isian cursor-pointer py-2 file:mr-3 file:rounded-md file:border-0 file:bg-neutral-100 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-neutral-900"
                >
                <p id="bukti-help" class="mt-1.5 text-sm text-neutral-600">
                    Foto atau tangkapan layar bukti transfer. JPG, PNG, WebP, atau PDF, paling besar 5 MB.
                </p>
                <p role="status" class="mt-1.5 text-sm text-neutral-600">
                    <span wire:loading wire:target="bukti">Mengunggah berkas…</span>
                </p>
                @error('bukti')
                    <p id="bukti-error" class="mt-1.5 text-base font-medium text-[color:light-dark(#b91c1c,#fca5a5)]">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div>
                <label for="catatan" class="block font-semibold text-neutral-900">
                    Catatan <span class="font-normal text-neutral-600">(opsional)</span>
                </label>
                <textarea
                    id="catatan"
                    name="catatan"
                    rows="3"
                    maxlength="500"
                    wire:model="catatan"
                    aria-describedby="{{ $errors->has('catatan') ? 'catatan-help catatan-error' : 'catatan-help' }}"
                    @error('catatan') aria-invalid="true" @enderror
                    class="kolom-isian"
                ></textarea>
                <p id="catatan-help" class="mt-1.5 text-sm text-neutral-600">
                    Hanya dibaca Bendahara untuk membantu pencocokan mutasi.
                </p>
                @error('catatan')
                    <p id="catatan-error" class="mt-1.5 text-base font-medium text-[color:light-dark(#b91c1c,#fca5a5)]">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div class="pt-2">
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="kirimKlaim,bukti"
                    class="flex min-h-12 w-full cursor-pointer items-center justify-center rounded-[1.75rem_1.75rem_0.75rem_0.75rem] bg-grafit px-6 text-center text-lg font-bold text-[#f6f3ee] ring-1 ring-grafit-garis hover:bg-[#33363c] focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 disabled:cursor-wait disabled:opacity-60 sm:w-fit"
                >
                    <span wire:loading.remove wire:target="kirimKlaim">Kirim klaim</span>
                    <span wire:loading wire:target="kirimKlaim">Mengirim…</span>
                </button>
            </div>
        </form>

        <div class="space-y-3">
            <h3 class="text-lg font-bold text-neutral-900">Daftar klaim</h3>

            @if ($this->daftarKlaim->isEmpty())
                <p class="border-y border-neutral-200 py-5 text-neutral-600">
                    Belum ada klaim sumbangan.
                </p>
            @else
                <ul class="divide-y divide-neutral-200 border-y border-neutral-200">
                    @foreach ($this->daftarKlaim as $klaim)
                        @php
                            $tanggalKlaim = $klaim->tanggal->locale('id')->translatedFormat('j F Y');
                        @endphp
                        <li wire:key="klaim-{{ $klaim->id }}" class="py-5">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0 space-y-1">
                                    <p class="text-lg font-bold tabular-nums text-neutral-900">
                                        {{ Rupiah::format($klaim->nominal) }}
                                    </p>
                                    <p class="text-sm text-neutral-700">
                                        {{ $tanggalKlaim }}
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center gap-3">
                                    <span @class([
                                        'inline-flex items-center rounded-md border px-2.5 py-1 text-sm font-semibold',
                                        $kelasStatusPengajuan($klaim->status),
                                    ])>
                                        {{ $klaim->status->label() }}
                                    </span>

                                    <a
                                        href="{{ route('relawan.bukti', $klaim) }}"
                                        target="_blank"
                                        rel="noopener"
                                        aria-label="Lihat bukti klaim {{ Rupiah::format($klaim->nominal) }}, {{ $tanggalKlaim }}"
                                        class="inline-flex min-h-11 items-center font-semibold text-neutral-900 underline decoration-neutral-300 decoration-2 underline-offset-6 hover:decoration-emas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
                                    >
                                        Lihat bukti
                                    </a>
                                </div>
                            </div>

                            @if ($klaim->status === StatusPengajuan::Ditolak && filled($klaim->alasan_tolak))
                                <p class="mt-2 text-sm text-neutral-700 [overflow-wrap:anywhere]">
                                    Alasan penolakan: {{ $klaim->alasan_tolak }}
                                </p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    <section aria-labelledby="riwayat-sumbangan-heading" class="space-y-5">
        <h2 id="riwayat-sumbangan-heading" class="scroll-mt-6 text-xl font-bold text-neutral-900">
            {!! $lengkung !!}Riwayat sumbangan
        </h2>

        @if ($this->riwayatSumbangan->isEmpty())
            <p class="border-y border-neutral-200 py-5 text-neutral-600">
                Belum ada sumbangan.
            </p>
        @else
            <ul class="divide-y divide-neutral-200 border-y border-neutral-200">
                @foreach ($this->riwayatSumbangan as $sumbangan)
                    @php
                        $tanggalLabel = $this->formatTanggalSumbangan($sumbangan);
                    @endphp
                    <li wire:key="riwayat-{{ $sumbangan->id }}" class="py-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0 space-y-1">
                                <p class="text-lg font-bold tabular-nums text-neutral-900">
                                    {{ Rupiah::format($sumbangan->nominal) }}
                                </p>
                                <p class="text-sm font-semibold tabular-nums text-neutral-700">
                                    Hak: {{ Rupiah::format($sumbangan->hak) }}
                                </p>
                                <p class="text-sm text-neutral-600">
                                    {{ $tanggalLabel }} · {{ $sumbangan->jalur->label() }}
                                </p>
                            </div>

                            <span @class([
                                'inline-flex items-center rounded-md border px-2.5 py-1 text-sm font-semibold',
                                $kelasStatusSumbangan($sumbangan->status),
                            ])>
                                {{ $sumbangan->status->label() }}
                            </span>
                        </div>
                    </li>
                @endforeach
            </ul>

            <x-paginasi :paginator="$this->riwayatSumbangan" label="Navigasi halaman riwayat sumbangan" />
        @endif
    </section>
</div>
