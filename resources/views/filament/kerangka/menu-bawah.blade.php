@php
    use App\Filament\Pages\Dasbor\Akun;
    use App\Filament\Pages\Dasbor\Relawan;
    use App\Filament\Pages\Dasbor\Ringkasan;
    use App\Filament\Pages\Dasbor\Riwayat;
    use App\Filament\Pages\Dasbor\Sedekah;
    use App\Filament\Pages\Dasbor\TransferManual;
    use App\Models\User;
    use App\Providers\Filament\PengurusPanelProvider;
    use Filament\Navigation\NavigationItem;
    use Filament\Support\Icons\Heroicon;
    use Illuminate\Contracts\Support\Arrayable;
    use Illuminate\Contracts\Support\Htmlable;
    use Illuminate\Support\Facades\Vite;

    $user = filament()->auth()->user();
    $tampil = $user instanceof User && filament()->hasNavigation();
@endphp

@if ($tampil)
    @php
        $navigasi = filament()->getNavigation();

        $normalisasiTeks = static function (string|Htmlable|null $teks): ?string {
            if ($teks instanceof Htmlable) {
                $hasil = trim(html_entity_decode(strip_tags($teks->toHtml()), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

                return $hasil !== '' ? $hasil : null;
            }

            if (is_string($teks)) {
                $hasil = trim($teks);

                return $hasil !== '' ? $hasil : null;
            }

            return null;
        };

        $butirMilikSaya = [];
        $grupKerja = [];
        $kelolaAktif = false;

        foreach ($navigasi as $grup) {
            $labelGrup = $normalisasiTeks($grup->getLabel());
            $butirMentah = $grup->getItems();
            $butirGrup = $butirMentah instanceof Arrayable ? $butirMentah->toArray() : $butirMentah;

            if ($butirGrup === []) {
                continue;
            }

            if ($labelGrup === PengurusPanelProvider::GRUP_MILIK_SAYA) {
                foreach ($butirGrup as $butir) {
                    $url = $butir->getUrl();

                    if (filled($url)) {
                        $butirMilikSaya[$url] = $butir;
                    }
                }

                continue;
            }

            if ($grup->isActive()) {
                $kelolaAktif = true;
            } else {
                foreach ($butirGrup as $butir) {
                    if ($butir->hasActiveChildItems()) {
                        $kelolaAktif = true;
                        break;
                    }
                }
            }

            $grupKerja[] = [
                'label' => $labelGrup,
                'items' => $butirGrup,
            ];
        }

        $urlRingkasan = Ringkasan::getUrl();
        $urlSedekah = Sedekah::getUrl();
        $urlRiwayat = Riwayat::getUrl();
        $urlTransferManual = TransferManual::getUrl();
        $urlRelawan = Relawan::getUrl();
        $urlAkun = Akun::getUrl();

        $butirAktif = static fn (?NavigationItem $butir): bool => $butir instanceof NavigationItem
            && ($butir->isActive() || $butir->hasActiveChildItems());

        $transferAktif = $butirAktif($butirMilikSaya[$urlTransferManual] ?? null)
            || request()->routeIs(TransferManual::getRouteName());
        $relawanAktif = $butirAktif($butirMilikSaya[$urlRelawan] ?? null)
            || request()->routeIs(Relawan::getRouteName());

        $tabBilah = [
            [
                'url' => $urlRingkasan,
                'item' => $butirMilikSaya[$urlRingkasan] ?? null,
                'labelFallback' => 'Ringkasan',
                'ikonFallback' => Heroicon::OutlinedHome,
                'aktif' => $butirAktif($butirMilikSaya[$urlRingkasan] ?? null)
                    || request()->routeIs(Ringkasan::getRouteName()),
            ],
            [
                'url' => $urlSedekah,
                'item' => $butirMilikSaya[$urlSedekah] ?? null,
                'labelFallback' => 'Sedekah',
                'ikonFallback' => Heroicon::OutlinedQrCode,
                'aktif' => $butirAktif($butirMilikSaya[$urlSedekah] ?? null)
                    || request()->routeIs(Sedekah::getRouteName())
                    || $transferAktif,
            ],
            [
                'url' => $urlRiwayat,
                'item' => $butirMilikSaya[$urlRiwayat] ?? null,
                'labelFallback' => 'Riwayat',
                'ikonFallback' => Heroicon::OutlinedClock,
                'aktif' => $butirAktif($butirMilikSaya[$urlRiwayat] ?? null)
                    || request()->routeIs(Riwayat::getRouteName()),
            ],
            [
                'url' => $urlAkun,
                'item' => $butirMilikSaya[$urlAkun] ?? null,
                'labelFallback' => 'Akun',
                'ikonFallback' => Heroicon::OutlinedUser,
                'aktif' => $butirAktif($butirMilikSaya[$urlAkun] ?? null)
                    || request()->routeIs(Akun::getRouteName())
                    || $relawanAktif,
            ],
        ];

        $punyaKelola = $grupKerja !== [];
        $cspNonce = Vite::cspNonce();
    @endphp

    <nav class="dsb-bilah" aria-label="Menu Dasbor HP">
        @foreach ($tabBilah as $tab)
            @php
                $butirTab = $tab['item'];
                $labelTab = $butirTab instanceof NavigationItem
                    ? ($normalisasiTeks($butirTab->getLabel()) ?? $tab['labelFallback'])
                    : $tab['labelFallback'];
                $ikonTab = $butirTab instanceof NavigationItem
                    ? (($tab['aktif'] ? ($butirTab->getActiveIcon() ?? $butirTab->getIcon()) : $butirTab->getIcon()) ?? $tab['ikonFallback'])
                    : $tab['ikonFallback'];
                $bukaTabBaru = $butirTab instanceof NavigationItem && $butirTab->shouldOpenUrlInNewTab();
            @endphp

            <a
                {{ \Filament\Support\generate_href_html($tab['url'], $bukaTabBaru) }}
                @if ($tab['aktif']) aria-current="page" @endif
                class="dsb-bilah-butir"
            >
                <x-filament::icon :icon="$ikonTab" class="dsb-bilah-ikon" aria-hidden="true" />
                <span class="dsb-bilah-label">{{ $labelTab }}</span>
            </a>
        @endforeach

        @if ($punyaKelola)
            <button
                type="button"
                id="dsb-tombol-kelola"
                aria-haspopup="dialog"
                aria-controls="dsb-lembar-kelola"
                aria-expanded="false"
                @if ($kelolaAktif) aria-current="true" @endif
                @class(['dsb-bilah-butir', 'dsb-aktif' => $kelolaAktif])
                data-dsb-kelola-buka
            >
                <x-filament::icon :icon="Heroicon::OutlinedSquares2x2" class="dsb-bilah-ikon" aria-hidden="true" />
                <span class="dsb-bilah-label">Kelola</span>
            </button>
        @endif
    </nav>

    @if ($punyaKelola)
        <dialog
            id="dsb-lembar-kelola"
            class="dsb-lembar"
            aria-labelledby="dsb-lembar-judul"
        >
            <div class="dsb-lembar-isi">
                <div class="dsb-lembar-atas">
                    <div class="dsb-lembar-pegangan" aria-hidden="true"></div>
                    <div class="dsb-lembar-kepala">
                        <h2 id="dsb-lembar-judul" class="dsb-lembar-judul">Kelola</h2>
                        <button
                            type="button"
                            class="dsb-lembar-tutup"
                            aria-label="Tutup"
                            data-dsb-kelola-tutup
                        >
                            <x-filament::icon :icon="Heroicon::OutlinedXMark" class="dsb-lembar-tutup-ikon" aria-hidden="true" />
                        </button>
                    </div>
                </div>

                <div class="dsb-lembar-daftar">
                    @foreach ($grupKerja as $grup)
                        <section
                            class="dsb-lembar-grup"
                            @if (filled($grup['label'])) aria-labelledby="dsb-lembar-grup-{{ $loop->index }}" @endif
                        >
                            @if (filled($grup['label']))
                                <h3 id="dsb-lembar-grup-{{ $loop->index }}" class="dsb-lembar-grup-judul">
                                    {{ $grup['label'] }}
                                </h3>
                            @endif

                            <ul class="dsb-lembar-kisi">
                                @foreach ($grup['items'] as $item)
                                    @php
                                        $itemAktif = $item->isActive() || $item->hasActiveChildItems();
                                        $itemIkon = $itemAktif
                                            ? ($item->getActiveIcon() ?? $item->getIcon())
                                            : $item->getIcon();
                                        $itemUrl = $item->getUrl();
                                        $itemLabel = $normalisasiTeks($item->getLabel()) ?? '';
                                        $itemBadge = $normalisasiTeks($item->getBadge());
                                        $itemTabBaru = $item->shouldOpenUrlInNewTab();
                                    @endphp

                                    @if (filled($itemUrl))
                                        <li>
                                            <a
                                                {{ \Filament\Support\generate_href_html($itemUrl, $itemTabBaru) }}
                                                @if ($itemAktif) aria-current="page" @endif
                                                class="dsb-lembar-butir"
                                                data-dsb-kelola-tautan
                                            >
                                                @if (filled($itemIkon))
                                                    <x-filament::icon :icon="$itemIkon" class="dsb-lembar-ikon" aria-hidden="true" />
                                                @endif
                                                <span class="dsb-lembar-butir-label">{{ $itemLabel }}</span>
                                                @if (filled($itemBadge))
                                                    <span class="dsb-lembar-hitung">{{ $itemBadge }}</span>
                                                @endif
                                            </a>
                                        </li>
                                    @endif
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>
            </div>
        </dialog>

        <script @if (filled($cspNonce)) nonce="{{ $cspNonce }}" @endif>
            (() => {
                if (window.__dsbKelolaTerpasang) {
                    return;
                }

                window.__dsbKelolaTerpasang = true;

                const ambil = () => ({
                    tombol: document.querySelector('[data-dsb-kelola-buka]'),
                    lembar: document.getElementById('dsb-lembar-kelola'),
                });

                const sinkronExpanded = (terbuka) => {
                    const { tombol } = ambil();

                    if (tombol) {
                        tombol.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
                    }
                };

                const tutup = () => {
                    const { lembar } = ambil();

                    if (lembar && lembar.open) {
                        lembar.close();
                    }

                    sinkronExpanded(false);
                };

                document.addEventListener('click', (event) => {
                    const target = event.target;

                    if (! (target instanceof Element)) {
                        return;
                    }

                    const tombolBuka = target.closest('[data-dsb-kelola-buka]');

                    if (tombolBuka) {
                        const { lembar } = ambil();

                        if (! lembar) {
                            return;
                        }

                        if (lembar.open) {
                            lembar.close();
                        } else if (typeof lembar.showModal === 'function') {
                            lembar.showModal();
                            sinkronExpanded(true);
                        }

                        return;
                    }

                    const { lembar } = ambil();

                    if (! lembar || ! lembar.open) {
                        return;
                    }

                    if (target === lembar || target.closest('[data-dsb-kelola-tutup]')) {
                        lembar.close();

                        return;
                    }

                    const tautan = target.closest('[data-dsb-kelola-tautan]');

                    if (tautan && ! (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey)) {
                        lembar.close();
                    }
                });

                document.addEventListener('close', (event) => {
                    if (event.target instanceof HTMLDialogElement && event.target.id === 'dsb-lembar-kelola') {
                        sinkronExpanded(false);
                    }
                }, true);

                document.addEventListener('livewire:navigating', tutup);

                const mediaPc = window.matchMedia('(min-width: 1024px)');

                mediaPc.addEventListener('change', (event) => {
                    if (event.matches) {
                        tutup();
                    }
                });
            })();
        </script>
    @endif
@endif
