<?php

use App\Exceptions\KontenException;
use App\Filament\Pages\Dasbor\Akun;
use App\Models\Jamaah;
use App\Models\User;
use App\Support\Kontak;
use App\Support\ProfilMasjid;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Kontak')] class extends Component
{
    public string $nama = '';

    public string $kontak = '';

    public string $pesan = '';

    public string $situs = '';

    public bool $terkirim = false;

    /**
     * @return array{
     *     alamat: ?string,
     *     tahun_berdiri: ?int,
     *     luas_tanah_m2: ?int,
     *     luas_bangunan_m2: ?int,
     *     status_tanah: ?string,
     *     sejarah: ?string,
     *     visi: ?string,
     *     misi: ?string,
     *     tautan_peta: ?string,
     *     no_wa: ?string,
     *     email: ?string,
     * }
     */
    #[Computed]
    public function profil(): array
    {
        return ProfilMasjid::ambil();
    }

    #[Computed]
    public function nomorWaMe(): ?string
    {
        return ProfilMasjid::nomorWaMe();
    }

    #[Computed]
    public function nomorWaTampil(): ?string
    {
        return ProfilMasjid::nomorWaTampil();
    }

    #[Computed]
    public function pengirimLengkap(): ?Jamaah
    {
        $pengguna = Auth::user();
        if (! $pengguna instanceof User || $pengguna->getKey() === null) {
            return null;
        }

        $jamaah = $pengguna->jamaah()->first();

        return $jamaah !== null && $jamaah->dataDiriLengkap() ? $jamaah : null;
    }

    public function kirim(): void
    {
        $this->resetValidation();
        $this->terkirim = false;

        // Jebakan bot: bila terisi, tampil seolah berhasil tanpa menyimpan atau mengurangi batas kirim.
        if ($this->situs !== '') {
            $this->reset(['nama', 'kontak', 'pesan', 'situs']);
            $this->terkirim = true;
            $this->fokusElemen('status-kontak');

            return;
        }

        $pengguna = Auth::user();
        $pengirim = $pengguna instanceof User ? $pengguna : null;

        try {
            Kontak::kirim([
                'nama' => $this->nama,
                'kontak' => $this->kontak,
                'pesan' => $this->pesan,
            ], (string) request()->ip(), $pengirim);
        } catch (DomainException $e) {
            if ($e instanceof KontenException && $e->galat !== null) {
                $this->setErrorBag($e->galat);
                $kolomPertama = $e->galat->keys()[0] ?? null;
                if (is_string($kolomPertama) && in_array($kolomPertama, ['nama', 'kontak', 'pesan'], true)) {
                    $this->fokusElemen($kolomPertama);
                }

                return;
            }

            $this->addError('form', $e->getMessage());
            $this->fokusElemen('galat-kontak');

            return;
        }

        $this->reset(['nama', 'kontak', 'pesan', 'situs']);
        $this->terkirim = true;
        $this->fokusElemen('status-kontak');
    }

    public function tulisLagi(): void
    {
        $this->reset(['nama', 'kontak', 'pesan', 'situs']);
        $this->terkirim = false;
        $this->resetValidation();
        $this->fokusElemen($this->pengirimLengkap !== null ? 'pesan' : 'nama');
    }

    private function fokusElemen(string $id): void
    {
        $this->js("document.getElementById('{$id}')?.focus()");
    }
};
?>

@php
    $profil = $this->profil;
    $petaSah = filled($profil['tautan_peta']) && ProfilMasjid::tautanPetaSah($profil['tautan_peta']);
    $adaWa = filled($profil['no_wa']) && $this->nomorWaMe !== null && $this->nomorWaTampil !== null;
    $adaEmail = filled($profil['email']);
    $adaAlamat = filled($profil['alamat']);
    $adaInfo = $adaWa || $adaEmail || $adaAlamat;
@endphp

<div class="kontak{{ $adaInfo ? '' : ' kontak-tanpa-saluran' }}">
    <header class="kontak-judul">
        <h1>Kontak</h1>
        @if (Route::has('profil'))
            <a href="{{ route('profil') }}" wire:navigate class="kontak-tautan">
                Profil
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
            </a>
        @endif
    </header>

    @if ($adaInfo)
        <div class="kontak-saluran">
            @if ($adaWa)
                <section class="kontak-wa" aria-labelledby="kontak-wa-heading">
                    <h2 id="kontak-wa-heading">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20l1.3-4A8 8 0 1 1 8 18.7z"/><path d="M9 9.5c.3 2.2 2.3 4.2 4.5 4.5l1-1.2 2 .8-.5 1.8c-3.6.4-7.3-3.3-6.9-6.9l1.8-.5.8 2z"/></svg>
                        WhatsApp Masjid
                    </h2>
                    <p class="kontak-wa-nomor angka">{{ $this->nomorWaTampil }}</p>
                    <p class="kontak-kapan">Paling cepat untuk pertanyaan singkat.</p>
                    <a
                        href="https://wa.me/{{ $this->nomorWaMe }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="tombol"
                    >
                        Chat di WhatsApp<span class="sr-only"> (buka di tab baru)</span>
                    </a>
                </section>
            @endif

            @if ($adaEmail || $adaAlamat)
                <ul class="kontak-daftar" aria-label="Email dan alamat">
                    @if ($adaEmail)
                        <li>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg>
                            <div>
                                <span class="kontak-label">Email</span>
                                <a href="mailto:{{ $profil['email'] }}" class="kontak-isi">{{ Str::before($profil['email'], '@') }}@<wbr>{{ Str::after($profil['email'], '@') }}</a>
                            </div>
                        </li>
                    @endif

                    @if ($adaAlamat)
                        <li>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
                            <div>
                                <span class="kontak-label">Alamat</span>
                                <address class="kontak-isi">{{ $profil['alamat'] }}</address>
                                @if ($petaSah)
                                    <a
                                        href="{{ $profil['tautan_peta'] }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="kontak-arah"
                                    >
                                        Petunjuk arah<span class="sr-only"> (Google Maps, buka di tab baru)</span>
                                        <svg class="kontak-keluar" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 3h6v6M10 10 17 3M17 13v4a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h4"/></svg>
                                    </a>
                                @endif
                            </div>
                        </li>
                    @endif
                </ul>
            @endif
        </div>
    @endif

    <section class="kontak-form" aria-labelledby="kirim-pesan-heading">
        <h2 id="kirim-pesan-heading">{{ $adaInfo ? 'Atau kirim pesan lewat situs' : 'Kirim pesan' }}</h2>
        <p class="kontak-kapan">{{ $adaInfo ? 'Untuk pesan panjang atau bila tidak memakai WhatsApp.' : 'Pengurus akan membalas ke WhatsApp atau email yang Anda tulis.' }}</p>

        @if ($terkirim)
            <div id="status-kontak" tabindex="-1" role="status" class="kontak-terkirim">
                <h3>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12.5 2.8 2.8L16.5 9.5"/></svg>
                    Pesan terkirim
                </h3>
                <p>Pengurus akan membalas ke WhatsApp atau email yang Anda tulis.</p>
                <button type="button" wire:click="tulisLagi" class="pil">Tulis pesan lain</button>
            </div>
        @else
            <form wire:submit="kirim" novalidate>
                <div id="galat-kontak" tabindex="-1" role="alert" aria-atomic="true">
                    @if ($errors->count() >= 2)
                        <ul class="kontak-ringkas">
                            @foreach ($errors->all() as $galat)
                                <li>{{ $galat }}</li>
                            @endforeach
                        </ul>
                    @elseif ($errors->has('form'))
                        <p class="kontak-ringkas-pesan">
                            {{ $errors->first('form') }}
                        </p>
                    @endif
                </div>

                @if ($this->pengirimLengkap !== null)
                    <div class="kontak-atas-nama">
                        <p><span class="kontak-atas-nama-label">Dikirim atas nama</span> {{ $this->pengirimLengkap->nama }} · <span class="kontak-nowrap">{{ $this->pengirimLengkap->no_wa }}</span></p>
                        <a href="{{ Akun::getUrl() }}" class="kontak-tautan">Ubah di Akun</a>
                    </div>
                @else
                    <div class="kontak-bidang">
                        <label for="nama">Nama</label>
                        <input
                            id="nama"
                            name="nama"
                            type="text"
                            maxlength="100"
                            autocomplete="name"
                            required
                            wire:model="nama"
                            @error('nama') aria-invalid="true" aria-describedby="nama-error" @enderror
                            class="kontak-isian"
                        >
                        @error('nama')
                            <p id="nama-error" class="kontak-salah">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <div class="kontak-bidang">
                        <label for="kontak">WhatsApp atau email</label>
                        <input
                            id="kontak"
                            name="kontak"
                            type="text"
                            maxlength="100"
                            required
                            autocorrect="off"
                            autocapitalize="none"
                            spellcheck="false"
                            wire:model="kontak"
                            aria-describedby="{{ $errors->has('kontak') ? 'kontak-help kontak-error' : 'kontak-help' }}"
                            @error('kontak') aria-invalid="true" @enderror
                            class="kontak-isian"
                        >
                        <p id="kontak-help" class="kontak-bantu">Pengurus membalas ke nomor atau email ini.</p>
                        @error('kontak')
                            <p id="kontak-error" class="kontak-salah">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>
                @endif

                <div
                    class="kontak-bidang"
                    x-data="{ n: 0 }"
                    x-init="n = $refs.pesan.value.length"
                >
                    <label for="pesan">Pesan</label>
                    <textarea
                        id="pesan"
                        name="pesan"
                        rows="5"
                        maxlength="2000"
                        required
                        wire:model="pesan"
                        x-ref="pesan"
                        x-on:input="n = $event.target.value.length"
                        aria-describedby="{{ $errors->has('pesan') ? 'pesan-sisa pesan-error' : 'pesan-sisa' }}"
                        @error('pesan') aria-invalid="true" @enderror
                        class="kontak-isian"
                    ></textarea>
                    <p
                        id="pesan-sisa"
                        class="kontak-bantu"
                        x-text="(2000 - n).toLocaleString('id-ID') + ' karakter tersisa'"
                        x-bind:class="{ 'kontak-sisa-habis': 2000 - n <= 100 }"
                    >2.000 karakter tersisa</p>
                    @error('pesan')
                        <p id="pesan-error" class="kontak-salah">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <div hidden aria-hidden="true" class="hidden">
                    <label for="situs">Situs</label>
                    <input
                        id="situs"
                        name="situs"
                        type="text"
                        tabindex="-1"
                        autocomplete="off"
                        wire:model="situs"
                    >
                </div>

                @if (Route::has('privasi'))
                    <p class="kontak-privasi">Pesan disimpan 1 tahun lalu dihapus otomatis. <a href="{{ route('privasi') }}" wire:navigate>Kebijakan Privasi</a></p>
                @else
                    <p class="kontak-privasi">Pesan disimpan 1 tahun lalu dihapus otomatis.</p>
                @endif

                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="kirim"
                    class="tombol"
                >
                    <span wire:loading.remove wire:target="kirim">Kirim Pesan</span>
                    <span wire:loading wire:target="kirim">Mengirim…</span>
                </button>
            </form>
        @endif
    </section>
</div>
