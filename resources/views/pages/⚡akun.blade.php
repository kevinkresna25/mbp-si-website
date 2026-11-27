<?php

use App\Enums\JenisKelamin;
use App\Enums\StatusKonfirmasi;
use App\Enums\StatusSedekahQris;
use App\Enums\TingkatSedekah;
use App\Exceptions\DonasiException;
use App\Models\Jamaah;
use App\Models\KonfirmasiDonasi;
use App\Models\SedekahQris;
use App\Support\DataJamaah;
use App\Support\Donasi;
use App\Support\Qris\PapanSedekah;
use App\Support\Rupiah;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $nama = '';

    public string $no_wa = '';

    public string $jenis_kelamin = '';

    public string $alamat = '';

    public bool $sembunyikan_nama = false;

    public string $pesanStatus = '';

    public string $pesanGalat = '';

    public function mount(): void
    {
        $user = Auth::user();
        $this->sembunyikan_nama = (bool) $user->sembunyikan_nama;
        $jamaah = $this->jamaah;

        if ($jamaah !== null) {
            $this->nama = filled($jamaah->nama) ? $jamaah->nama : '';
            $this->no_wa = $jamaah->no_wa ?? '';
            $this->jenis_kelamin = $jamaah->jenis_kelamin?->value ?? '';
            $this->alamat = $jamaah->alamat ?? '';
        }
    }

    #[Computed]
    public function jamaah(): ?Jamaah
    {
        return Jamaah::query()
            ->where('user_id', Auth::id())
            ->first();
    }

    #[Computed]
    public function dataDiriLengkap(): bool
    {
        return $this->jamaah?->dataDiriLengkap() ?? false;
    }

    #[Computed]
    public function tingkatBulanIni(): ?TingkatSedekah
    {
        return PapanSedekah::tingkat(Auth::user(), now('Asia/Jakarta')->toImmutable());
    }

    /**
     * @return Collection<int, KonfirmasiDonasi>
     */
    #[Computed]
    public function riwayatDonasi(): Collection
    {
        if (! $this->dataDiriLengkap) {
            return collect();
        }

        return KonfirmasiDonasi::query()
            ->with('kanal')
            ->where('user_id', Auth::id())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @return Collection<int, SedekahQris>
     */
    #[Computed]
    public function riwayatSedekahQris(): Collection
    {
        if (! $this->dataDiriLengkap) {
            return collect();
        }

        return SedekahQris::query()
            ->with('dana')
            ->where('user_id', Auth::id())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    public function updatedSembunyikanNama(bool $nilai): void
    {
        $this->pesanStatus = '';
        $this->pesanGalat = '';

        Auth::user()->update([
            'sembunyikan_nama' => $nilai,
        ]);

        $this->pesanStatus = 'Setelan Papan Sedekah disimpan.';
    }

    public function simpan(): void
    {
        $this->resetValidation();
        $this->pesanStatus = '';
        $this->pesanGalat = '';

        $belumLengkap = ! $this->dataDiriLengkap;

        try {
            $jamaah = app(DataJamaah::class)->simpanDataDiri(Auth::user(), [
                'nama' => $this->nama,
                'no_wa' => $this->no_wa,
                'jenis_kelamin' => $this->jenis_kelamin,
                'alamat' => $this->alamat,
            ]);
        } catch (DonasiException $e) {
            $this->addError($this->kolomUntukGalat($e->getMessage()), $e->getMessage());

            return;
        }

        $this->nama = $jamaah->nama;
        $this->no_wa = $jamaah->no_wa ?? '';
        $this->jenis_kelamin = $jamaah->jenis_kelamin?->value ?? '';
        $this->alamat = $jamaah->alamat ?? '';
        unset($this->jamaah, $this->dataDiriLengkap);

        if ($belumLengkap) {
            session()->flash('status', 'Data Diri tersimpan.');
            $this->redirectIntended(route('akun'));

            return;
        }

        $this->pesanStatus = 'Data Diri diperbarui.';
    }

    public function batalkan(int $id): void
    {
        $this->pesanStatus = '';
        $this->pesanGalat = '';

        $konfirmasi = KonfirmasiDonasi::query()->findOrFail($id);

        try {
            app(Donasi::class)->batalkan($konfirmasi, Auth::user());
        } catch (DomainException $e) {
            $this->pesanGalat = $e->getMessage();

            return;
        }

        unset($this->riwayatDonasi);
        $this->pesanStatus = 'Konfirmasi donasi dibatalkan.';
        $this->js("document.getElementById('status-akun')?.focus()");
    }

    public function render(): mixed
    {
        return $this->view()
            ->title($this->dataDiriLengkap ? 'Akun Saya' : 'Lengkapi Data Diri');
    }

    private function kolomUntukGalat(string $pesan): string
    {
        return match (true) {
            str_starts_with($pesan, 'Nama ') => 'nama',
            str_contains($pesan, 'WhatsApp') => 'no_wa',
            str_starts_with($pesan, 'Jenis kelamin') => 'jenis_kelamin',
            str_starts_with($pesan, 'Alamat') => 'alamat',
            default => 'nama',
        };
    }
};
?>

@php
    $lengkung = '<svg aria-hidden="true" viewBox="0 0 16 12" class="mr-2 inline size-[0.8em] align-[-0.05em]" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12V8a6 6 0 0 1 12 0v4"/></svg>';
    $statusTampil = $pesanStatus !== '' ? $pesanStatus : (string) session('status', '');
@endphp

<div class="mx-auto max-w-2xl space-y-10">
    <header class="space-y-2">
        @if (! $this->dataDiriLengkap)
            <h1 class="text-2xl font-bold tracking-tight text-neutral-900 sm:text-3xl">
                Lengkapi Data Diri
            </h1>
            <p class="text-neutral-600">
                @if ($this->jamaah !== null)
                    Lengkapi data yang masih kosong, lalu periksa data yang sudah terisi.
                @else
                    Isi sekali saja. Data ini dipakai pengurus untuk mengenal dan menghubungi jamaah.
                @endif
            </p>
        @else
            <h1 class="text-2xl font-bold tracking-tight text-neutral-900 sm:text-3xl">
                Akun Saya
            </h1>
        @endif
    </header>

    <div id="status-akun" tabindex="-1" role="status" aria-live="polite" aria-atomic="true" class="focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900">
        @if ($statusTampil !== '')
            <p class="border-y border-neutral-200 bg-white px-4 py-3 text-neutral-900">
                {{ $statusTampil }}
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

    <section
        @if ($this->dataDiriLengkap)
            aria-labelledby="data-diri-heading"
        @else
            aria-label="Formulir Data Diri"
        @endif
        class="space-y-5"
    >
        @if ($this->dataDiriLengkap)
            <h2 id="data-diri-heading" class="text-xl font-bold text-neutral-900">
                {!! $lengkung !!}Data Diri
            </h2>
        @endif

        <form wire:submit="simpan" novalidate class="space-y-5 border-y border-neutral-200 py-6">
            <div role="alert" aria-atomic="true">
                @if ($errors->any())
                    @if ($errors->count() === 1)
                        <p class="border-y border-[color:light-dark(#b91c1c,#fca5a5)] bg-white px-4 py-3 text-[color:light-dark(#b91c1c,#fca5a5)]">
                            {{ $errors->first() }}
                        </p>
                    @else
                        <ul class="list-disc space-y-1 border-y border-[color:light-dark(#b91c1c,#fca5a5)] bg-white py-3 pr-4 pl-9 text-[color:light-dark(#b91c1c,#fca5a5)]">
                            @foreach ($errors->all() as $galat)
                                <li>{{ $galat }}</li>
                            @endforeach
                        </ul>
                    @endif
                @endif
            </div>

            <div>
                <label for="nama" class="block font-semibold text-neutral-900">
                    Nama Lengkap
                </label>
                <input
                    id="nama"
                    name="nama"
                    type="text"
                    autocomplete="name"
                    required
                    wire:model="nama"
                    aria-describedby="{{ $errors->has('nama') ? 'nama-petunjuk nama-error' : 'nama-petunjuk' }}"
                    @error('nama') aria-invalid="true" @enderror
                    class="kolom-isian"
                >
                <p id="nama-petunjuk" class="mt-1.5 text-sm text-neutral-600">
                    Sesuai kartu identitas.
                </p>
                @error('nama')
                    <p id="nama-error" class="mt-1.5 text-base font-medium text-[color:light-dark(#b91c1c,#fca5a5)]">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div>
                <label for="no_wa" class="block font-semibold text-neutral-900">
                    Nomor WhatsApp
                </label>
                <input
                    id="no_wa"
                    name="no_wa"
                    type="tel"
                    inputmode="tel"
                    autocomplete="tel"
                    required
                    wire:model="no_wa"
                    aria-describedby="{{ $errors->has('no_wa') ? 'no_wa-help no_wa-error' : 'no_wa-help' }}"
                    @error('no_wa') aria-invalid="true" @enderror
                    class="kolom-isian"
                >
                <p id="no_wa-help" class="mt-1.5 text-sm text-neutral-600">
                    Dipakai pengurus untuk menghubungi Anda. Contoh: 0812xxxxxxxx
                </p>
                @error('no_wa')
                    <p id="no_wa-error" class="mt-1.5 text-base font-medium text-[color:light-dark(#b91c1c,#fca5a5)]">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <fieldset @error('jenis_kelamin') aria-describedby="jenis_kelamin-error" @enderror>
                <legend class="font-semibold text-neutral-900">Jenis kelamin</legend>
                <div class="mt-2 grid gap-2 sm:grid-cols-2">
                    @foreach (JenisKelamin::cases() as $pilihan)
                        <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-lg border border-neutral-300 bg-white px-3.5 py-2.5 text-neutral-900 has-[:checked]:border-neutral-900 has-[:checked]:font-semibold">
                            <input
                                type="radio"
                                name="jenis_kelamin"
                                value="{{ $pilihan->value }}"
                                required
                                wire:model="jenis_kelamin"
                                class="size-4"
                            >
                            <span>{{ $pilihan->label() }}</span>
                        </label>
                    @endforeach
                </div>
                @error('jenis_kelamin')
                    <p id="jenis_kelamin-error" class="mt-1.5 text-base font-medium text-[color:light-dark(#b91c1c,#fca5a5)]">
                        {{ $message }}
                    </p>
                @enderror
            </fieldset>

            <div>
                <label for="alamat" class="block font-semibold text-neutral-900">
                    Alamat
                </label>
                <input
                    id="alamat"
                    name="alamat"
                    type="text"
                    autocomplete="street-address"
                    required
                    wire:model="alamat"
                    aria-describedby="{{ $errors->has('alamat') ? 'alamat-help alamat-error' : 'alamat-help' }}"
                    @error('alamat') aria-invalid="true" @enderror
                    class="kolom-isian"
                >
                <p id="alamat-help" class="mt-1.5 text-sm text-neutral-600">
                    Contoh: Bukit Palma Blok C5 No. 55
                </p>
                @error('alamat')
                    <p id="alamat-error" class="mt-1.5 text-base font-medium text-[color:light-dark(#b91c1c,#fca5a5)]">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div class="pt-2">
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="simpan"
                    class="flex min-h-12 w-full cursor-pointer items-center justify-center rounded-[1.75rem_1.75rem_0.75rem_0.75rem] bg-grafit px-6 text-center text-lg font-bold text-[#f6f3ee] ring-1 ring-grafit-garis hover:bg-[#33363c] focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 disabled:opacity-60 disabled:cursor-wait sm:w-fit"
                >
                    <span wire:loading.remove wire:target="simpan">Simpan</span>
                    <span wire:loading wire:target="simpan">Menyimpan…</span>
                </button>
            </div>
        </form>
    </section>

    @if ($this->dataDiriLengkap)
        <section aria-labelledby="setelan-papan-sedekah-heading" class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="setelan-papan-sedekah-heading" class="text-xl font-bold text-neutral-900">
                    {!! $lengkung !!}Papan Sedekah
                </h2>

                @if (Route::has('papan-sedekah'))
                    <a
                        href="{{ route('papan-sedekah') }}"
                        wire:navigate
                        class="inline-flex min-h-11 items-center font-semibold text-neutral-900 underline decoration-neutral-300 decoration-2 underline-offset-6 hover:decoration-emas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
                    >
                        Lihat Papan Sedekah
                    </a>
                @endif
            </div>

            <div class="border-y border-neutral-200 py-5">
                <label for="sembunyikan_nama" class="flex min-h-11 cursor-pointer items-center gap-3 rounded-lg border border-neutral-300 bg-white px-3.5 py-2.5 text-neutral-900 has-[:checked]:border-neutral-900 has-[:checked]:font-semibold">
                    <input
                        id="sembunyikan_nama"
                        name="sembunyikan_nama"
                        type="checkbox"
                        wire:model.live="sembunyikan_nama"
                        class="size-4 shrink-0"
                    >
                    <span>Selalu sembunyikan nama saya di Papan Sedekah</span>
                </label>
                <p class="mt-2 text-sm text-neutral-600">
                    Menjadi pilihan awal saat Anda bersedekah lewat QRIS. Sedekah tercatat sebagai Hamba Allah.
                </p>

                <p @class([
                    'mt-4 border-t border-neutral-200 pt-4',
                    'font-semibold text-neutral-900' => $this->tingkatBulanIni !== null,
                    'text-neutral-600' => $this->tingkatBulanIni === null,
                ])>
                    @if ($this->tingkatBulanIni !== null)
                        Tingkat Anda bulan ini: {{ $this->tingkatBulanIni->label() }}
                    @else
                        Anda belum punya tingkat bulan ini.
                    @endif
                </p>
            </div>
        </section>

        <section aria-labelledby="riwayat-sedekah-qris-heading" class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="riwayat-sedekah-qris-heading" class="text-xl font-bold text-neutral-900">
                    {!! $lengkung !!}Riwayat Sedekah QRIS
                </h2>

                @if (Route::has('donasi'))
                    <a
                        href="{{ route('donasi') }}"
                        wire:navigate
                        class="inline-flex min-h-11 items-center font-semibold text-neutral-900 underline decoration-neutral-300 decoration-2 underline-offset-6 hover:decoration-emas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
                    >
                        Sedekah lewat QRIS
                    </a>
                @endif
            </div>

            @if ($this->riwayatSedekahQris->isEmpty())
                <p class="border-y border-neutral-200 py-5 text-neutral-600">
                    Belum ada sedekah QRIS.
                </p>
            @else
                <ul class="divide-y divide-neutral-200 border-y border-neutral-200">
                    @foreach ($this->riwayatSedekahQris as $sedekah)
                        @php
                            $statusTampil = $sedekah->statusTampil();
                            $menungguAktif = $sedekah->status === StatusSedekahQris::Menunggu && ! $sedekah->kedaluwarsa();
                        @endphp
                        <li wire:key="sedekah-qris-{{ $sedekah->id }}" class="py-5">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0 space-y-1">
                                    <p class="text-lg font-bold tabular-nums text-neutral-900">
                                        {{ Rupiah::format($sedekah->nominal) }}
                                    </p>
                                    <p class="text-sm text-neutral-700">
                                        {{ $sedekah->dana->nama }} · {{ $sedekah->created_at->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H:i') }} WIB
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center gap-3">
                                    <span @class([
                                        'inline-flex items-center rounded-md border px-2.5 py-1 text-sm font-semibold',
                                        'border-neutral-900 bg-neutral-900 text-white' => $statusTampil === 'Lunas',
                                        'border-neutral-400 bg-white text-neutral-900' => $statusTampil === 'Menunggu pembayaran',
                                        'border-neutral-300 text-neutral-600' => $statusTampil === 'Kedaluwarsa' || $statusTampil === 'Dibatalkan',
                                    ])>
                                        {{ $statusTampil }}
                                    </span>

                                    @if ($menungguAktif)
                                        <a
                                            href="{{ route('sedekah.qris', $sedekah) }}"
                                            wire:navigate
                                            aria-label="Bayar sedekah {{ Rupiah::format($sedekah->nominal) }} untuk {{ $sedekah->dana->nama }}"
                                            class="inline-flex min-h-11 items-center font-semibold text-neutral-900 underline decoration-neutral-300 decoration-2 underline-offset-6 hover:decoration-emas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
                                        >
                                            Bayar sekarang
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section aria-labelledby="riwayat-donasi-heading" class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="riwayat-donasi-heading" class="text-xl font-bold text-neutral-900">
                    {!! $lengkung !!}Riwayat Donasi
                </h2>

                @if (Route::has('donasi.konfirmasi'))
                    <a
                        href="{{ route('donasi.konfirmasi') }}"
                        wire:navigate
                        class="inline-flex min-h-11 items-center font-semibold text-neutral-900 underline decoration-neutral-300 decoration-2 underline-offset-6 hover:decoration-emas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
                    >
                        Kirim Konfirmasi Donasi
                    </a>
                @endif
            </div>

            @if ($this->riwayatDonasi->isEmpty())
                <p class="border-y border-neutral-200 py-5 text-neutral-600">
                    Belum ada konfirmasi donasi.
                </p>
            @else
                <ul class="divide-y divide-neutral-200 border-y border-neutral-200">
                    @foreach ($this->riwayatDonasi as $konfirmasi)
                        <li wire:key="konfirmasi-{{ $konfirmasi->id }}" class="py-5">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0 space-y-1">
                                    <p class="text-lg font-bold tabular-nums text-neutral-900">
                                        {{ Rupiah::format($konfirmasi->nominal) }}
                                    </p>
                                    <p class="text-sm text-neutral-700">
                                        {{ $konfirmasi->kanal->nama }} · {{ $konfirmasi->tanggal_transfer->locale('id')->translatedFormat('j F Y') }}
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center gap-3">
                                    <span @class([
                                        'inline-flex items-center rounded-md border px-2.5 py-1 text-sm font-semibold',
                                        'border-neutral-900 bg-neutral-900 text-white' => $konfirmasi->status === StatusKonfirmasi::Diterima,
                                        'border-[color:light-dark(#b91c1c,#fca5a5)] text-[color:light-dark(#b91c1c,#fca5a5)]' => $konfirmasi->status === StatusKonfirmasi::Ditolak,
                                        'border-neutral-400 bg-white text-neutral-900' => $konfirmasi->status === StatusKonfirmasi::Menunggu,
                                        'border-neutral-300 text-neutral-600' => $konfirmasi->status === StatusKonfirmasi::Dibatalkan,
                                    ])>
                                        {{ $konfirmasi->status->label() }}
                                    </span>

                                    @if (auth()->user()->can('batalkan', $konfirmasi))
                                        <button
                                            type="button"
                                            wire:click="batalkan({{ $konfirmasi->id }})"
                                            wire:confirm="Batalkan konfirmasi donasi ini?"
                                            aria-label="Batalkan konfirmasi donasi {{ Rupiah::format($konfirmasi->nominal) }}, {{ $konfirmasi->tanggal_transfer->locale('id')->translatedFormat('j F Y') }}"
                                            class="inline-flex min-h-11 cursor-pointer items-center rounded-lg border border-neutral-300 bg-white px-4 py-2 text-sm font-semibold text-neutral-900 hover:bg-neutral-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
                                        >
                                            Batalkan
                                        </button>
                                    @endif
                                </div>
                            </div>

                            @if ($konfirmasi->status === StatusKonfirmasi::Ditolak && filled($konfirmasi->alasan_tolak))
                                <p class="mt-2 text-sm text-neutral-700">
                                    Alasan penolakan: {{ $konfirmasi->alasan_tolak }}
                                </p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif
</div>
