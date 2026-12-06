<?php

use App\Support\Struktur;
use Illuminate\Support\Facades\Route;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Struktur Organisasi')] class extends Component
{
    #[Computed]
    public function periode(): ?string
    {
        return Struktur::periode();
    }

    /**
     * Daftar Unit tingkat 1 beserta jumlah anggota (termasuk semua turunan) dan sub-Unit rata pre-order.
     *
     * @return list<array{
     *     id: int,
     *     nama: string,
     *     jumlah: int,
     *     anggota: list<array{id: int, jabatan: string, nama: string}>,
     *     sub: list<array{
     *         id: int,
     *         nama: string,
     *         jalur: list<string>,
     *         anggota: list<array{id: int, jabatan: string, nama: string}>,
     *     }>,
     * }>
     */
    #[Computed]
    public function unitUtama(): array
    {
        $hasil = [];

        foreach (Struktur::pohon() as $unit) {
            $sub = [];
            /** @var list<array{id: int, nama: string, anggota: list<array{id: int, jabatan: string, nama: string}>, turunan: list<mixed>}> $turunan */
            $turunan = $unit['turunan'];
            $jumlahTurunan = self::kumpulkanSub($turunan, [], $sub);

            $hasil[] = [
                'id' => $unit['id'],
                'nama' => $unit['nama'],
                'jumlah' => count($unit['anggota']) + $jumlahTurunan,
                'anggota' => $unit['anggota'],
                'sub' => $sub,
            ];
        }

        return $hasil;
    }

    /**
     * @param  list<array{
     *     id: int,
     *     nama: string,
     *     anggota: list<array{id: int, jabatan: string, nama: string}>,
     *     turunan: list<mixed>,
     * }>  $cabang
     * @param  list<string>  $jalur
     * @param  list<array{
     *     id: int,
     *     nama: string,
     *     jalur: list<string>,
     *     anggota: list<array{id: int, jabatan: string, nama: string}>,
     * }>  $sub
     */
    private static function kumpulkanSub(array $cabang, array $jalur, array &$sub): int
    {
        $jumlah = 0;

        foreach ($cabang as $unit) {
            $sub[] = [
                'id' => $unit['id'],
                'nama' => $unit['nama'],
                'jalur' => $jalur,
                'anggota' => $unit['anggota'],
            ];
            $jumlah += count($unit['anggota']);

            /** @var list<array{id: int, nama: string, anggota: list<array{id: int, jabatan: string, nama: string}>, turunan: list<mixed>}> $turunan */
            $turunan = $unit['turunan'];
            if ($turunan !== []) {
                $jumlah += self::kumpulkanSub($turunan, [...$jalur, $unit['nama']], $sub);
            }
        }

        return $jumlah;
    }
};
?>

@php
    $periode = $this->periode;
    $unitUtama = $this->unitUtama;
@endphp

<div class="struktur-halaman">
    <header class="struktur-judul">
        <div>
            <h1>Struktur Organisasi</h1>
            @if ($periode !== null)
                <p class="struktur-periode">{{ str_starts_with(mb_strtolower($periode), 'periode') ? $periode : 'Periode '.$periode }}</p>
            @endif
        </div>

        @if (Route::has('profil'))
            <a href="{{ route('profil') }}" wire:navigate class="struktur-tautan">
                Profil
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
            </a>
        @endif
    </header>

    @if ($unitUtama === [])
        <p class="struktur-kosong">Susunan pengurus belum diisi.</p>
    @else
        <div class="struktur-daftar">
            @foreach ($unitUtama as $i => $unit)
                <section wire:key="unit-{{ $unit['id'] }}" class="struktur-unit" aria-labelledby="unit-{{ $unit['id'] }}">
                    <div class="struktur-unit-kepala">
                        <span class="struktur-no" aria-hidden="true">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
                        <h2 id="unit-{{ $unit['id'] }}">{{ $unit['nama'] }}</h2>
                        <span class="struktur-jumlah">{{ $unit['jumlah'] }} orang</span>
                    </div>

                    @if ($unit['anggota'] !== [])
                        <dl class="struktur-anggota">
                            @foreach ($unit['anggota'] as $anggota)
                                <div wire:key="anggota-{{ $anggota['id'] }}">
                                    <dt>{{ $anggota['jabatan'] }}</dt>
                                    <dd>{{ $anggota['nama'] }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif

                    @foreach ($unit['sub'] as $sub)
                        <section wire:key="unit-{{ $sub['id'] }}" class="struktur-sub" aria-labelledby="unit-{{ $sub['id'] }}">
                            @if ($sub['jalur'] !== [])
                                <h3 id="unit-{{ $sub['id'] }}"><span class="struktur-jalur">{{ implode(' › ', $sub['jalur']) }} › </span>{{ $sub['nama'] }}</h3>
                            @else
                                <h3 id="unit-{{ $sub['id'] }}">{{ $sub['nama'] }}</h3>
                            @endif

                            @if ($sub['anggota'] !== [])
                                <dl class="struktur-anggota">
                                    @foreach ($sub['anggota'] as $anggota)
                                        <div wire:key="anggota-{{ $anggota['id'] }}">
                                            <dt>{{ $anggota['jabatan'] }}</dt>
                                            <dd>{{ $anggota['nama'] }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            @endif
                        </section>
                    @endforeach
                </section>
            @endforeach
        </div>
    @endif
</div>
