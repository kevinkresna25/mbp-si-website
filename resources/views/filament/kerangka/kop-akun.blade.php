@php
    use App\Filament\Pages\Dasbor\Akun;
    use App\Models\User;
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
    @endphp

    <a
        {{ \Filament\Support\generate_href_html(Akun::getUrl()) }}
        aria-label="Akun: {{ $nama }}"
        class="dsb-kop-akun"
    >
        <span class="dsb-inisial" aria-hidden="true">{{ $inisial }}</span>
    </a>
@endif
