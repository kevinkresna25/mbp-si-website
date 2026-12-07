@php
    use App\Enums\Role;
    use App\Models\User;
    use Filament\Support\Icons\Heroicon;
    use Illuminate\Support\Str;

    $user = filament()->auth()->user();
@endphp

@if ($user instanceof User)
    @php
        $nama = trim($user->getFilamentName());
        $inisial = collect(preg_split('/\s+/u', $nama, -1, PREG_SPLIT_NO_EMPTY) ?: [])
            ->take(2)
            ->map(fn (string $kata): string => Str::upper(Str::substr($kata, 0, 1)))
            ->implode('');
        $peranPertama = $user->roles?->first();
        $labelPeran = $peranPertama instanceof Role ? $peranPertama->label() : 'Jamaah';
    @endphp

    <div class="dsb-kaki">
        <div class="dsb-kaki-akun">
            <span class="dsb-inisial" aria-hidden="true">{{ $inisial }}</span>
            <div class="dsb-kaki-info">
                <b class="dsb-kaki-nama">{{ $nama }}</b>
                <span class="dsb-kaki-peran">{{ $labelPeran }}</span>
            </div>
        </div>

        <x-dasbor.pengalih-tema />

        <ul class="dsb-kaki-daftar">
            <li>
                <a href="{{ route('beranda') }}" class="dsb-kaki-tautan">
                    <x-filament::icon :icon="Heroicon::OutlinedGlobeAlt" class="dsb-kaki-ikon" />
                    <span>Kunjungi Situs</span>
                </a>
            </li>
            <li>
                <form method="POST" action="{{ filament()->getLogoutUrl() }}" class="dsb-kaki-form">
                    @csrf
                    <button type="submit" class="dsb-kaki-tautan">
                        <x-filament::icon :icon="Heroicon::OutlinedArrowLeftStartOnRectangle" class="dsb-kaki-ikon" />
                        <span>Keluar</span>
                    </button>
                </form>
            </li>
        </ul>
    </div>
@endif
