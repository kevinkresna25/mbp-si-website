@php
    $cspNonce = \Illuminate\Support\Facades\Vite::cspNonce();
@endphp
<script @if (filled($cspNonce)) nonce="{{ $cspNonce }}" @endif>
    (() => {
        const KUNCI_SITUS = 'color-scheme';
        const KUNCI_FILAMENT = 'filament:theme:mode';
        const mediaGelap = window.matchMedia('(prefers-color-scheme: dark)');

        const baca = () => {
            try {
                const nilai = localStorage.getItem(KUNCI_SITUS);

                return nilai === 'light' || nilai === 'dark' ? nilai : null;
            } catch {
                return null;
            }
        };

        const simpanFilament = (mode) => {
            try {
                localStorage.setItem(KUNCI_FILAMENT, mode);
            } catch {}
        };

        const perbaruiTombol = (tersimpan) => {
            const aktif = tersimpan ?? 'perangkat';

            document.querySelectorAll('[data-dsb-tema]').forEach((tombol) => {
                tombol.setAttribute(
                    'aria-pressed',
                    tombol.getAttribute('data-dsb-tema') === aktif ? 'true' : 'false',
                );
            });
        };

        const terapkan = (tersimpan) => {
            const modeFilament = tersimpan ?? 'system';
            const gelap = tersimpan === 'dark' || (tersimpan === null && mediaGelap.matches);

            simpanFilament(modeFilament);
            document.documentElement.classList.toggle('dark', gelap);

            if (window.Alpine?.store && window.Alpine.store('theme') !== undefined) {
                window.Alpine.store('theme', gelap ? 'dark' : 'light');
            }

            perbaruiTombol(tersimpan);
        };

        terapkan(baca());

        try {
            localStorage.setItem('filament:sidebar:collapsed_groups', '[]');
        } catch {}

        window.dsbTema = (pilihan) => {
            const nilai = pilihan === 'light' || pilihan === 'dark' ? pilihan : null;

            try {
                if (nilai === null) {
                    localStorage.removeItem(KUNCI_SITUS);
                } else {
                    localStorage.setItem(KUNCI_SITUS, nilai);
                }
            } catch {}

            terapkan(nilai);
        };

        if (! window.__dsbTemaTerpasang) {
            window.__dsbTemaTerpasang = true;

            mediaGelap.addEventListener('change', () => {
                if (baca() === null) {
                    terapkan(null);
                }
            });

            window.addEventListener('storage', (event) => {
                if (event.key === KUNCI_SITUS || event.key === null) {
                    terapkan(baca());
                }
            });

            const sinkron = () => terapkan(baca());

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', sinkron);
            } else {
                sinkron();
            }

            document.addEventListener('livewire:navigated', sinkron);
        }
    })();
</script>
