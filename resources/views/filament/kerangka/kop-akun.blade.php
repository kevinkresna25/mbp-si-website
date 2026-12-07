@php
    use App\Filament\Pages\Dasbor\Akun;
    use App\Models\User;

    $user = filament()->auth()->user();
@endphp

@if ($user instanceof User)
    @php
        $nama = trim($user->getFilamentName());
        $inisial = $user->inisial();
    @endphp

    <a
        {{ \Filament\Support\generate_href_html(Akun::getUrl()) }}
        aria-label="Akun: {{ $nama }}"
        class="dsb-kop-akun"
    >
        <span class="dsb-inisial" aria-hidden="true">{{ $inisial }}</span>
    </a>
@endif
