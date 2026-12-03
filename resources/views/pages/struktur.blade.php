<?php

use App\Support\Struktur;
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
     * Daftar Unit terurut secara pre-order dengan tingkat kedalaman untuk heading h2/h3/h4.
     *
     * @return list<array{
     *     id: int,
     *     nama: string,
     *     tingkat: int,
     *     induk: ?string,
     *     anggota: list<array{id: int, jabatan: string, nama: string}>,
     * }>
     */
    #[Computed]
    public function daftarUnit(): array
    {
        $hasil = [];
        self::ratakan(Struktur::pohon(), 1, $hasil);

        return $hasil;
    }

    /**
     * @param  list<array{
     *     id: int,
     *     nama: string,
     *     anggota: list<array{id: int, jabatan: string, nama: string}>,
     *     turunan: list<mixed>,
     * }>  $cabang
     * @param  list<array{
     *     id: int,
     *     nama: string,
     *     tingkat: int,
     *     induk: ?string,
     *     anggota: list<array{id: int, jabatan: string, nama: string}>,
     * }>  $hasil
     */
    private static function ratakan(array $cabang, int $tingkat, array &$hasil, ?string $induk = null): void
    {
        foreach ($cabang as $unit) {
            $hasil[] = [
                'id' => $unit['id'],
                'nama' => $unit['nama'],
                'tingkat' => $tingkat,
                'induk' => $induk,
                'anggota' => $unit['anggota'],
            ];

            /** @var list<array{id: int, nama: string, anggota: list<array{id: int, jabatan: string, nama: string}>, turunan: list<mixed>}> $turunan */
            $turunan = $unit['turunan'];
            if ($turunan !== []) {
                self::ratakan($turunan, $tingkat + 1, $hasil, $unit['nama']);
            }
        }
    }
};
?>

@php
    $lengkung = '<svg aria-hidden="true" viewBox="0 0 16 12" class="mr-2 inline size-[0.8em] align-[-0.05em]" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12V8a6 6 0 0 1 12 0v4"/></svg>';
    $periode = $this->periode;
@endphp

<div class="mx-auto max-w-3xl space-y-10">
    <header class="space-y-2">
        <h1 class="text-2xl font-bold tracking-tight text-neutral-900 sm:text-3xl">
            Struktur Organisasi
        </h1>

        @if ($periode !== null)
            <p class="text-neutral-600 [overflow-wrap:anywhere]">
                {{ str_starts_with(mb_strtolower($periode), 'periode') ? $periode : 'Periode '.$periode }}
            </p>
        @endif
    </header>

    @if ($this->daftarUnit === [])
        <p class="border-y border-neutral-200 py-5 text-neutral-600">
            Susunan pengurus belum diisi.
        </p>
    @else
        <div class="space-y-8">
            @foreach ($this->daftarUnit as $unit)
                @php
                    $kelasSection = match (true) {
                        $unit['tingkat'] === 1 => 'space-y-4 border-t border-neutral-200 pt-8 first:border-t-0 first:pt-0',
                        $unit['tingkat'] === 2 => 'space-y-3 border-l-2 border-neutral-200 pl-3 sm:pl-4',
                        $unit['tingkat'] === 3 => 'ml-3 space-y-3 border-l-2 border-neutral-200 pl-3 sm:ml-4 sm:pl-4',
                        $unit['tingkat'] === 4 => 'ml-6 space-y-3 border-l-2 border-neutral-200 pl-3 sm:ml-8 sm:pl-4',
                        default => 'ml-9 space-y-3 border-l-2 border-neutral-200 pl-3 sm:ml-12 sm:pl-4',
                    };
                @endphp

                <section wire:key="unit-{{ $unit['id'] }}" aria-labelledby="unit-{{ $unit['id'] }}" class="{{ $kelasSection }}">
                    @if ($unit['tingkat'] === 1)
                        <h2 id="unit-{{ $unit['id'] }}" class="text-xl font-bold text-neutral-900 [overflow-wrap:anywhere]">
                            {!! $lengkung !!}{{ $unit['nama'] }}
                        </h2>
                    @elseif ($unit['tingkat'] === 2)
                        <h3 id="unit-{{ $unit['id'] }}" class="text-lg font-bold text-neutral-900 [overflow-wrap:anywhere]">
                            {{ $unit['nama'] }}
                        </h3>
                    @else
                        <h4 id="unit-{{ $unit['id'] }}" class="text-base font-bold text-neutral-900 [overflow-wrap:anywhere]">
                            @if ($unit['tingkat'] >= 4 && $unit['induk'] !== null)
                                <span class="block text-sm font-normal text-neutral-600">{{ $unit['induk'] }}<span class="sr-only"> — </span></span>
                            @endif
                            {{ $unit['nama'] }}
                        </h4>
                    @endif

                    @if ($unit['anggota'] !== [])
                        <ul class="divide-y divide-neutral-200 border-y border-neutral-200">
                            @foreach ($unit['anggota'] as $anggota)
                                <li wire:key="anggota-{{ $anggota['id'] }}" class="py-2.5 text-neutral-900 [overflow-wrap:anywhere]">
                                    {{ $anggota['jabatan'] }} — {{ $anggota['nama'] }}
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endforeach
        </div>
    @endif
</div>
