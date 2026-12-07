@php
    use App\Enums\Role;
    use App\Models\User;
    use Filament\Support\Icons\Heroicon;

    $user = filament()->auth()->user();
@endphp

@if ($user instanceof User)
    @php
        $nama = trim($user->getFilamentName());
        $inisial = $user->inisial();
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
