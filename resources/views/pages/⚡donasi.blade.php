<?php

use App\Exceptions\QrisException;
use App\Models\Dana;
use App\Models\Kampanye;
use App\Models\KanalDonasi;
use App\Support\Qris\SedekahQrisLayanan;
use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Infaq dan Donasi')] class extends Component
{
    public string $dana_id = '';

    public string $nominal = '';

    public bool $sembunyikan_nama = false;

    public function mount(): void
    {
        if (Auth::guest()) {
            redirect()->setIntendedUrl(route('donasi'));

            return;
        }

        $this->sembunyikan_nama = (bool) Auth::user()->sembunyikan_nama;
    }

    #[Computed]
    public function qrisSiap(): bool
    {
        return app(SedekahQrisLayanan::class)->siap();
    }

    /**
     * @return Collection<int, Dana>
     */
    #[Computed]
    public function daftarDanaQris(): Collection
    {
        return Dana::query()
            ->where('aktif', true)
            ->orderBy('nama')
            ->orderBy('id')
            ->get()
            ->reject(fn (Dana $dana): bool => $dana->isZakat())
            ->values();
    }

    public function buatQris(): void
    {
        $user = Auth::user();
        if ($user === null) {
            redirect()->setIntendedUrl(route('donasi'));
            $this->redirect(route('login'), navigate: true);

            return;
        }

        $this->resetValidation();

        $nominalTerbaca = null;
        $nominalKosong = preg_replace('/^[\s\x{00A0}]+|[\s\x{00A0}]+$/u', '', $this->nominal) === '';

        if (! $nominalKosong) {
            $nominalTerbaca = Rupiah::parse($this->nominal);
        }

        $validated = Validator::make([
            'dana_id' => $this->dana_id,
            'nominal' => $nominalKosong ? null : ($nominalTerbaca ?? 'invalid'),
        ], [
            'dana_id' => ['required', 'integer'],
            'nominal' => ['required', 'integer'],
        ], [
            'dana_id.required' => 'Tujuan wajib dipilih.',
            'dana_id.integer' => 'Tujuan tidak valid.',
            'nominal.required' => 'Nominal wajib diisi.',
            'nominal.integer' => 'Nominal tidak terbaca. Tulis angka bulat, mis. 50000 atau 50.000.',
        ])->validate();

        try {
            $sedekah = app(SedekahQrisLayanan::class)->buat(
                $user,
                (int) $validated['dana_id'],
                (int) $validated['nominal'],
                $this->sembunyikan_nama,
            );
        } catch (QrisException $e) {
            $this->addError($this->kolomUntukGalatQris($e->getMessage()), $e->getMessage());

            return;
        }

        $this->redirect(route('sedekah.qris', $sedekah), navigate: true);
    }

    /**
     * @return Collection<int, array{model: Kampanye, terkumpul: int, tercapai: bool, persen: int}>
     */
    #[Computed]
    public function daftarKampanye(): Collection
    {
        return Kampanye::tampil()
            ->get()
            ->map(function (Kampanye $kampanye): array {
                $terkumpul = $kampanye->terkumpul();

                return [
                    'model' => $kampanye,
                    'terkumpul' => $terkumpul,
                    'tercapai' => $kampanye->tercapai($terkumpul),
                    'persen' => $kampanye->persen($terkumpul),
                ];
            });
    }

    /**
     * @return Collection<int, KanalDonasi>
     */
    #[Computed]
    public function daftarKanal(): Collection
    {
        return KanalDonasi::aktif()
            ->whereHas('rekening', fn (Builder $query): Builder => $query->where('aktif', true))
            ->with(['dana', 'rekening'])
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();
    }

    private function kolomUntukGalatQris(string $pesan): string
    {
        return match (true) {
            str_starts_with($pesan, 'Nominal') => 'nominal',
            str_starts_with($pesan, 'Tujuan') => 'dana_id',
            default => 'form',
        };
    }
};
?>

@php
    $lengkung = '<svg aria-hidden="true" viewBox="0 0 16 12" class="mr-2 inline size-[0.8em] align-[-0.05em]" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12V8a6 6 0 0 1 12 0v4"/></svg>';
@endphp

<div class="mx-auto max-w-3xl space-y-10">
    <header class="space-y-2">
        <h1 class="text-2xl font-bold tracking-tight text-neutral-900 sm:text-3xl">
            Infaq dan Donasi
        </h1>
    </header>

    <section aria-labelledby="sedekah-qris-heading" class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 id="sedekah-qris-heading" class="text-xl font-bold text-neutral-900">
                {!! $lengkung !!}Sedekah lewat QRIS
            </h2>

            <a
                href="{{ route('papan-sedekah') }}"
                wire:navigate
                class="inline-flex min-h-11 items-center font-semibold text-neutral-900 underline decoration-neutral-300 decoration-2 underline-offset-6 hover:decoration-emas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
            >
                Lihat Papan Sedekah
            </a>
        </div>

        @guest
            <div class="space-y-4 border-y border-neutral-200 py-6">
                <p class="text-neutral-700">
                    Masuk dengan Google untuk bersedekah lewat QRIS. Sedekah Anda tercatat atas nama Anda.
                </p>
                <div>
                    <a
                        href="{{ route('login') }}"
                        wire:navigate
                        class="flex min-h-12 w-full items-center justify-center rounded-[1.75rem_1.75rem_0.75rem_0.75rem] bg-grafit px-6 text-center text-lg font-bold text-[#f6f3ee] ring-1 ring-grafit-garis hover:bg-[#33363c] focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 sm:w-fit"
                    >
                        Masuk
                    </a>
                </div>
            </div>
        @else
            @if (! $this->qrisSiap)
                <p class="border-y border-neutral-200 py-5 text-neutral-600">
                    QRIS belum disiapkan pengurus.
                </p>
            @else
                <form wire:submit="buatQris" novalidate class="space-y-5 border-y border-neutral-200 py-6">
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
                        <label for="dana_id" class="block font-semibold text-neutral-900">
                            Tujuan
                        </label>
                        <select
                            id="dana_id"
                            name="dana_id"
                            required
                            wire:model="dana_id"
                            @error('dana_id') aria-invalid="true" aria-describedby="dana_id-error" @enderror
                            class="kolom-isian"
                        >
                            <option value="">Pilih tujuan sedekah</option>
                            @foreach ($this->daftarDanaQris as $dana)
                                <option value="{{ $dana->id }}" @selected((string) $dana->id === $dana_id)>
                                    {{ $dana->nama }}
                                </option>
                            @endforeach
                        </select>
                        @error('dana_id')
                            <p id="dana_id-error" class="mt-1.5 text-base font-medium text-[color:light-dark(#b91c1c,#fca5a5)]">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <div>
                        <label for="nominal" class="block font-semibold text-neutral-900">
                            Nominal
                        </label>
                        <div class="kolom-isian flex items-center px-0 py-0 focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-neutral-900">
                            <span class="pl-3.5 font-semibold text-neutral-600 select-none" aria-hidden="true">Rp</span>
                            <input
                                id="nominal"
                                name="nominal"
                                type="text"
                                inputmode="numeric"
                                autocomplete="off"
                                required
                                wire:model="nominal"
                                aria-describedby="{{ $errors->has('nominal') ? 'nominal-bantuan nominal-error' : 'nominal-bantuan' }}"
                                @error('nominal') aria-invalid="true" @enderror
                                class="min-h-11 w-full bg-transparent px-2.5 py-2.5 text-base tabular-nums text-neutral-900 focus:outline-none"
                            >
                        </div>
                        <p id="nominal-bantuan" class="mt-1.5 text-sm text-neutral-600">
                            Rp1.000 sampai Rp10.000.000. Untuk nominal lebih besar, silakan transfer ke rekening di bawah.
                        </p>
                        @error('nominal')
                            <p id="nominal-error" class="mt-1.5 text-base font-medium text-[color:light-dark(#b91c1c,#fca5a5)]">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <div>
                        <label for="sembunyikan_nama" class="flex min-h-11 cursor-pointer items-center gap-3 rounded-lg border border-neutral-300 bg-white px-3.5 py-2.5 text-neutral-900 has-[:checked]:border-neutral-900 has-[:checked]:font-semibold">
                            <input
                                id="sembunyikan_nama"
                                name="sembunyikan_nama"
                                type="checkbox"
                                wire:model="sembunyikan_nama"
                                class="size-4 shrink-0"
                            >
                            <span>Sembunyikan nama saya di Papan Sedekah</span>
                        </label>
                    </div>

                    <div class="pt-2">
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="buatQris"
                            class="flex min-h-12 w-full cursor-pointer items-center justify-center rounded-[1.75rem_1.75rem_0.75rem_0.75rem] bg-grafit px-6 text-center text-lg font-bold text-[#f6f3ee] ring-1 ring-grafit-garis hover:bg-[#33363c] focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 disabled:cursor-wait disabled:opacity-60 sm:w-fit"
                        >
                            <span wire:loading.remove wire:target="buatQris">Buat QRIS</span>
                            <span wire:loading wire:target="buatQris">Membuat QRIS…</span>
                        </button>
                    </div>
                </form>
            @endif
        @endguest
    </section>

    @if ($this->daftarKampanye->isNotEmpty())
        <section aria-labelledby="kampanye-heading" class="space-y-5">
            <h2 id="kampanye-heading" class="text-xl font-bold text-neutral-900">
                {!! $lengkung !!}Kampanye
            </h2>

            <div class="divide-y divide-neutral-200 border-y border-neutral-200">
                @foreach ($this->daftarKampanye as $item)
                    @php
                        $kampanye = $item['model'];
                    @endphp
                    <article wire:key="kampanye-{{ $kampanye->id }}" aria-labelledby="kampanye-{{ $kampanye->id }}-judul" class="space-y-4 py-6">
                        @if (filled($kampanye->gambar))
                            <img
                                src="{{ route('donasi.kampanye.gambar', $kampanye) }}"
                                alt="{{ $kampanye->judul }}"
                                loading="lazy"
                                class="w-full rounded-lg border border-neutral-200 object-cover"
                            >
                        @endif

                        <div class="space-y-2">
                            <h3 id="kampanye-{{ $kampanye->id }}-judul" class="text-xl font-bold text-neutral-900">
                                {{ $kampanye->judul }}
                            </h3>

                            @if (filled($kampanye->keterangan))
                                <p class="whitespace-pre-line text-neutral-700">
                                    {{ $kampanye->keterangan }}
                                </p>
                            @endif
                        </div>

                        <div class="space-y-2">
                            <div
                                role="progressbar"
                                aria-valuemin="0"
                                aria-valuemax="100"
                                aria-valuenow="{{ $item['persen'] }}"
                                aria-valuetext="{{ Rupiah::format($item['terkumpul']) }} terkumpul dari target {{ Rupiah::format($kampanye->target) }}"
                                aria-labelledby="kampanye-{{ $kampanye->id }}-judul"
                                class="h-2 w-full overflow-hidden rounded-full bg-neutral-200"
                            >
                                <div class="h-full rounded-full bg-emas" style="width: {{ $item['persen'] }}%"></div>
                            </div>

                            <p class="font-semibold tabular-nums text-neutral-900">
                                {{ Rupiah::format($item['terkumpul']) }} terkumpul dari target {{ Rupiah::format($kampanye->target) }}
                            </p>

                            @if ($item['tercapai'])
                                <p class="font-semibold text-neutral-900">
                                    Target tercapai, alhamdulillah.
                                </p>
                            @endif

                            <p class="text-sm text-neutral-600">
                                Angka diperbarui setiap ada donasi tercatat, sebelum Tutup Buku.
                            </p>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <section aria-labelledby="kanal-heading" class="space-y-5">
        <h2 id="kanal-heading" class="text-xl font-bold text-neutral-900">
            {!! $lengkung !!}Kanal Donasi
        </h2>

        @if ($this->daftarKanal->isEmpty())
            <p class="border-y border-neutral-200 py-5 text-neutral-600">
                Kanal donasi belum tersedia.
            </p>
        @else
            <ul class="divide-y divide-neutral-200 border-y border-neutral-200">
                @foreach ($this->daftarKanal as $kanal)
                    @php
                        $rekening = $kanal->rekening;
                    @endphp
                    <li wire:key="kanal-{{ $kanal->id }}" class="space-y-3 py-6">
                        <div class="space-y-1">
                            <h3 class="text-lg font-bold text-neutral-900">{{ $kanal->nama }}</h3>
                            <p class="text-base text-neutral-600">Untuk Dana {{ $kanal->dana->nama }}</p>
                        </div>

                        @if (filled($rekening?->nomor))
                            <div
                                class="flex flex-wrap items-center justify-between gap-3"
                                x-data="{
                                    nomor: @js($rekening->nomor),
                                    bisaSalin: false,
                                    tersalin: false,
                                    timer: null,
                                    init() {
                                        this.bisaSalin = typeof navigator !== 'undefined' && Boolean(navigator.clipboard?.writeText);
                                    },
                                    destroy() {
                                        clearTimeout(this.timer);
                                    },
                                    async salin() {
                                        if (!navigator.clipboard?.writeText) return;
                                        try {
                                            await navigator.clipboard.writeText(this.nomor);
                                            this.tersalin = true;
                                            clearTimeout(this.timer);
                                            this.timer = setTimeout(() => { this.tersalin = false; }, 3000);
                                        } catch {
                                            // Clipboard ditolak peramban: biarkan teks tombol pada keadaan awal.
                                        }
                                    },
                                }"
                            >
                                <div class="space-y-0.5">
                                    <p class="text-lg font-bold text-neutral-900">
                                        @if (filled($rekening->bank))
                                            <span>{{ $rekening->bank }}</span>
                                        @endif
                                        <span class="tabular-nums">{{ $rekening->nomor }}</span>
                                    </p>
                                    @if (filled($rekening->atas_nama))
                                        <p class="text-base text-neutral-600">a.n. {{ $rekening->atas_nama }}</p>
                                    @endif
                                </div>

                                <div class="flex items-center">
                                    <button
                                        type="button"
                                        hidden
                                        x-bind:hidden="!bisaSalin"
                                        x-on:click="salin()"
                                        aria-label="Salin nomor {{ filled($rekening->bank) ? $rekening->bank.' '.$rekening->nomor : $rekening->nomor }}"
                                        class="inline-flex min-h-11 min-w-40 cursor-pointer items-center justify-center rounded-lg border border-neutral-300 bg-white px-4 py-2 text-sm font-semibold text-neutral-900 hover:bg-neutral-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
                                    >
                                        <span x-text="tersalin ? 'Nomor tersalin' : 'Salin nomor'">Salin nomor</span>
                                    </button>
                                    <span role="status" aria-live="polite" class="sr-only" x-text="tersalin ? 'Nomor tersalin' : ''"></span>
                                </div>
                            </div>
                        @elseif (filled($rekening?->bank) || filled($rekening?->atas_nama))
                            <div class="space-y-0.5">
                                @if (filled($rekening->bank))
                                    <p class="font-semibold text-neutral-900">{{ $rekening->bank }}</p>
                                @endif
                                @if (filled($rekening->atas_nama))
                                    <p class="text-base text-neutral-600">a.n. {{ $rekening->atas_nama }}</p>
                                @endif
                            </div>
                        @endif

                        @if (filled($kanal->qris))
                            <div class="pt-1">
                                <img
                                    src="{{ route('donasi.qris', $kanal) }}"
                                    alt="QRIS {{ $kanal->nama }}"
                                    loading="lazy"
                                    class="w-full max-w-[18rem] rounded-lg border border-neutral-200 bg-[#ffffff] p-2"
                                >
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section aria-labelledby="sudah-transfer-heading" class="space-y-4">
        <h2 id="sudah-transfer-heading" class="text-xl font-bold text-neutral-900">
            {!! $lengkung !!}Sudah transfer?
        </h2>
        <p class="text-neutral-700">
            Konfirmasi membantu Bendahara mencocokkan donasi Anda. Tidak wajib.
        </p>
        <div>
            <a
                href="{{ route('donasi.konfirmasi') }}"
                wire:navigate
                class="flex min-h-12 w-full items-center justify-center rounded-[1.75rem_1.75rem_0.75rem_0.75rem] bg-grafit px-6 text-center text-lg font-bold text-[#f6f3ee] ring-1 ring-grafit-garis hover:bg-[#33363c] focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 sm:w-fit"
            >
                Konfirmasi Donasi
            </a>
        </div>
    </section>
</div>
