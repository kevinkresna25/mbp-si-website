<?php

namespace App\Filament\Resources\Kegiatan\Schemas;

use App\Enums\JenisKegiatan;
use App\Filament\Support\IsianGambar;
use App\Models\Kegiatan;
use App\Rules\TautanAlbum;
use App\Support\JadwalKegiatan;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rule;

class KegiatanForm
{
    /**
     * @var array<int, string>
     */
    private const array HARI_OPTIONS = [
        1 => 'Sen',
        2 => 'Sel',
        3 => 'Rab',
        4 => 'Kam',
        5 => 'Jum',
        6 => 'Sab',
        7 => 'Ahad',
    ];

    /**
     * @var array<int, string>
     */
    private const array PEKAN_OPTIONS = [
        1 => '1',
        2 => '2',
        3 => '3',
        4 => '4',
        5 => '5',
    ];

    /**
     * @var array<string, string>
     */
    private const array BADAL_OPTIONS = [
        'subuh' => 'Subuh',
        'dzuhur' => 'Dzuhur',
        'ashar' => 'Ashar',
        'maghrib' => 'Maghrib',
        'isya' => 'Isya',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Kegiatan')
                    ->schema([
                        TextInput::make('judul')
                            ->label('Judul')
                            ->required()
                            ->trim()
                            ->maxLength(120),
                        Select::make('jenis')
                            ->label('Jenis')
                            ->options(collect(JenisKegiatan::cases())
                                ->mapWithKeys(fn (JenisKegiatan $jenis): array => [$jenis->value => $jenis->label()])
                                ->all())
                            ->default(JenisKegiatan::Lainnya->value)
                            ->selectablePlaceholder(false)
                            ->formatStateUsing(fn (JenisKegiatan|string|null $state): ?string => $state instanceof JenisKegiatan ? $state->value : $state)
                            ->dehydrateStateUsing(fn (JenisKegiatan|string|null $state): ?string => $state instanceof JenisKegiatan ? $state->value : $state)
                            ->live()
                            ->afterStateUpdated(function (Set $set, JenisKegiatan|string|null $state): void {
                                if (! self::adalahKajian($state)) {
                                    $set('pemateri', null);
                                    $set('tema', null);
                                }
                            })
                            ->required(),
                        TextInput::make('pemateri')
                            ->label('Pemateri')
                            ->trim()
                            ->maxLength(100)
                            ->nullable()
                            ->visible(fn (Get $get): bool => self::adalahKajian($get('jenis')))
                            ->dehydratedWhenHidden()
                            ->dehydrateStateUsing(fn (Get $get, ?string $state): ?string => self::adalahKajian($get('jenis')) && filled($state)
                                ? trim($state)
                                : null),
                        TextInput::make('tema')
                            ->label('Tema')
                            ->trim()
                            ->maxLength(150)
                            ->nullable()
                            ->visible(fn (Get $get): bool => self::adalahKajian($get('jenis')))
                            ->dehydratedWhenHidden()
                            ->dehydrateStateUsing(fn (Get $get, ?string $state): ?string => self::adalahKajian($get('jenis')) && filled($state)
                                ? trim($state)
                                : null),
                        TextInput::make('tempat')
                            ->label('Tempat')
                            ->placeholder('Contoh: Aula lantai 2')
                            ->helperText('Kosongkan bila di masjid.')
                            ->trim()
                            ->maxLength(120)
                            ->nullable(),
                        Textarea::make('keterangan')
                            ->label('Keterangan')
                            ->rows(4)
                            ->trim()
                            ->maxLength(2000)
                            ->nullable()
                            ->columnSpanFull(),
                    ])
                    ->columns(['default' => 1, 'md' => 2]),

                Section::make('Jadwal')
                    ->schema([
                        ToggleButtons::make('mode_waktu')
                            ->label('Waktu')
                            ->options([
                                'jam' => 'Jam',
                                'badal' => "Ba'da sholat",
                            ])
                            ->inline()
                            ->default('jam')
                            ->dehydrated(false)
                            ->live()
                            ->afterStateHydrated(function (ToggleButtons $component, ?Kegiatan $record): void {
                                if ($record !== null) {
                                    $component->state(filled($record->badal) ? 'badal' : 'jam');
                                }
                            })
                            ->afterStateUpdated(function (Set $set, ?string $state): void {
                                if ($state === 'jam') {
                                    $set('badal', null);
                                } elseif ($state === 'badal') {
                                    $set('jam', null);
                                }
                            })
                            ->rules(['required', Rule::in(['jam', 'badal'])])
                            ->required(),
                        TimePicker::make('jam')
                            ->label('Jam')
                            ->seconds(false)
                            ->visible(fn (Get $get): bool => self::adalahModeJam($get('mode_waktu')))
                            ->required(fn (Get $get): bool => self::adalahModeJam($get('mode_waktu')))
                            ->rules([
                                'nullable',
                                'regex:/^([01]?[0-9]|2[0-3]):[0-5][0-9](:[0-5][0-9])?$/',
                            ])
                            ->dehydratedWhenHidden()
                            ->dehydrateStateUsing(fn (Get $get, ?string $state): ?string => self::adalahModeJam($get('mode_waktu'))
                                ? self::normalisasiJam($state)
                                : null)
                            ->live(onBlur: true),
                        Select::make('badal')
                            ->label("Ba'da sholat")
                            ->options(self::BADAL_OPTIONS)
                            ->visible(fn (Get $get): bool => $get('mode_waktu') === 'badal')
                            ->required(fn (Get $get): bool => $get('mode_waktu') === 'badal')
                            ->rules(['nullable', Rule::in(array_keys(self::BADAL_OPTIONS))])
                            ->dehydratedWhenHidden()
                            ->dehydrateStateUsing(fn (Get $get, ?string $state): ?string => $get('mode_waktu') === 'badal' && filled($state)
                                ? $state
                                : null)
                            ->live(),

                        ToggleButtons::make('rutin')
                            ->label('Ulangi')
                            ->boolean(trueLabel: 'Rutin', falseLabel: 'Sekali')
                            ->icons([])
                            ->colors([0 => 'primary', 1 => 'primary'])
                            ->grouped()
                            ->default(false)
                            ->live()
                            ->afterStateHydrated(function (ToggleButtons $component, mixed $state): void {
                                $component->state(self::adalahRutin($state) ? 1 : 0);
                            })
                            ->afterStateUpdated(function (Set $set, Get $get, mixed $state): void {
                                if (is_bool($state)) {
                                    $set('rutin', $state ? 1 : 0);
                                }

                                if (self::adalahRutin($state)) {
                                    if (blank($get('mulai'))) {
                                        $set('mulai', now('Asia/Jakarta')->format('Y-m-d'));
                                    }

                                    if (blank($get('mode_pekan'))) {
                                        $set('mode_pekan', 'semua');
                                    }

                                    return;
                                }

                                $set('hari', null);
                                $set('mode_pekan', 'semua');
                                $set('pekan', null);
                                $set('sampai', null);
                            })
                            ->dehydrateStateUsing(fn (mixed $state): bool => self::adalahRutin($state))
                            ->required(),
                        DatePicker::make('mulai')
                            ->label(fn (Get $get): string => self::adalahRutin($get('rutin')) ? 'Mulai berlaku' : 'Tanggal')
                            ->default(fn (Get $get): ?string => self::adalahRutin($get('rutin')) ? now('Asia/Jakarta')->format('Y-m-d') : null)
                            ->required()
                            ->live(),

                        ToggleButtons::make('hari')
                            ->label('Hari')
                            ->options(self::HARI_OPTIONS)
                            ->multiple()
                            ->inline()
                            ->visible(fn (Get $get): bool => self::adalahRutin($get('rutin')))
                            ->required(fn (Get $get): bool => self::adalahRutin($get('rutin')))
                            ->rules([
                                fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                    if (! self::adalahRutin($get('rutin'))) {
                                        return;
                                    }

                                    if (! is_array($value) || self::normalisasiIntArray($value, 1, 7) === []) {
                                        $fail('Pilih minimal satu hari.');
                                    }
                                },
                            ])
                            ->nestedRecursiveRules(['integer', 'between:1,7'])
                            ->dehydratedWhenHidden()
                            ->dehydrateStateUsing(fn (Get $get, mixed $state): ?array => self::adalahRutin($get('rutin'))
                                ? self::normalisasiIntArray($state, 1, 7)
                                : null)
                            ->live()
                            ->columnSpanFull(),
                        ToggleButtons::make('mode_pekan')
                            ->label('Pekan')
                            ->options([
                                'semua' => 'Setiap pekan',
                                'pilihan' => 'Pekan ke',
                            ])
                            ->inline()
                            ->default('semua')
                            ->dehydrated(false)
                            ->visible(fn (Get $get): bool => self::adalahRutin($get('rutin')))
                            ->required(fn (Get $get): bool => self::adalahRutin($get('rutin')))
                            ->rules(['nullable', Rule::in(['semua', 'pilihan'])])
                            ->live()
                            ->afterStateHydrated(function (ToggleButtons $component, ?Kegiatan $record): void {
                                if ($record !== null) {
                                    $component->state($record->pekan !== null && $record->pekan !== [] ? 'pilihan' : 'semua');
                                }
                            })
                            ->afterStateUpdated(function (Set $set, ?string $state): void {
                                if ($state === 'semua') {
                                    $set('pekan', null);
                                }
                            }),
                        ToggleButtons::make('pekan')
                            ->label('Pilih pekan')
                            ->options(self::PEKAN_OPTIONS)
                            ->multiple()
                            ->inline()
                            ->visible(fn (Get $get): bool => self::adalahRutin($get('rutin')) && $get('mode_pekan') === 'pilihan')
                            ->required(fn (Get $get): bool => self::adalahRutin($get('rutin')) && $get('mode_pekan') === 'pilihan')
                            ->rules([
                                fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                    if (! self::adalahRutin($get('rutin')) || $get('mode_pekan') !== 'pilihan') {
                                        return;
                                    }

                                    if (! is_array($value) || self::normalisasiIntArray($value, 1, 5) === []) {
                                        $fail('Pilih minimal satu pekan.');
                                    }
                                },
                            ])
                            ->nestedRecursiveRules(['integer', 'between:1,5'])
                            ->dehydratedWhenHidden()
                            ->dehydrateStateUsing(fn (Get $get, mixed $state): ?array => self::adalahRutin($get('rutin')) && $get('mode_pekan') === 'pilihan'
                                ? self::normalisasiIntArray($state, 1, 5)
                                : null)
                            ->live(),
                        DatePicker::make('sampai')
                            ->label('Sampai tanggal')
                            ->nullable()
                            ->afterOrEqual('mulai')
                            ->visible(fn (Get $get): bool => self::adalahRutin($get('rutin')))
                            ->dehydratedWhenHidden()
                            ->dehydrateStateUsing(fn (Get $get, mixed $state): ?string => self::adalahRutin($get('rutin')) && filled($state)
                                ? (string) $state
                                : null)
                            ->live(),

                        TextEntry::make('pratinjau_jadwal')
                            ->label('Pratinjau jadwal')
                            ->state(fn (Get $get, ?Kegiatan $record): HtmlString => self::renderPratinjau($get, $record))
                            ->columnSpanFull(),
                    ])
                    ->columns(['default' => 1, 'md' => 2]),

                Section::make('Media dan Tampilan')
                    ->schema([
                        IsianGambar::buat('kegiatan')
                            ->columnSpanFull(),
                        TextInput::make('tautan_album')
                            ->label('Tautan album')
                            ->type('url')
                            ->trim()
                            ->maxLength(255)
                            ->nullable()
                            ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? trim($state) : null)
                            ->rules([new TautanAlbum])
                            ->helperText('Pakai akun Google masjid. Siapa pun yang punya tautan bisa melihat semua foto di album.')
                            ->columnSpanFull(),
                        Toggle::make('tampil')
                            ->label('Tampil')
                            ->helperText('Bila dimatikan, Kegiatan tidak tampil di halaman publik.')
                            ->default(true),
                    ]),
            ]);
    }

    /**
     * Memastikan kolom yang tidak berlaku untuk jenis, waktu, atau pola ulangi tersimpan null.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalisasiData(array $data): array
    {
        unset($data['mode_waktu'], $data['mode_pekan']);

        if (! self::adalahKajian($data['jenis'] ?? null)) {
            $data['pemateri'] = null;
            $data['tema'] = null;
        }

        if (filled($data['badal'] ?? null) && blank($data['jam'] ?? null)) {
            $data['jam'] = null;
        } elseif (filled($data['jam'] ?? null)) {
            $data['jam'] = self::normalisasiJam(is_string($data['jam']) ? $data['jam'] : null);
            $data['badal'] = null;
        } else {
            $data['jam'] = null;
        }

        $rutin = self::adalahRutin($data['rutin'] ?? false);
        $data['rutin'] = $rutin;

        if (! $rutin) {
            $data['hari'] = null;
            $data['pekan'] = null;
            $data['sampai'] = null;
        } else {
            $hari = self::normalisasiIntArray($data['hari'] ?? null, 1, 7);
            $data['hari'] = $hari !== [] ? $hari : null;

            $pekan = self::normalisasiIntArray($data['pekan'] ?? null, 1, 5);
            $data['pekan'] = $pekan !== [] ? $pekan : null;

            $data['sampai'] = filled($data['sampai'] ?? null) ? (string) $data['sampai'] : null;
        }

        return $data;
    }

    private static function renderPratinjau(Get $get, ?Kegiatan $record): HtmlString
    {
        $sementara = self::buatSementaraDariForm($get, $record);
        $kalimat = JadwalKegiatan::kalimat($sementara);

        if ($kalimat === '') {
            return new HtmlString('<span class="text-sm text-gray-500 dark:text-gray-400">Lengkapi waktu dan tanggal atau hari untuk melihat pratinjau jadwal.</span>');
        }

        $berikutnya = JadwalKegiatan::berikutnya($sementara);
        $teksBerikutnya = $berikutnya !== null
            ? JadwalKegiatan::formatTanggalJam($berikutnya->mulai)
            : 'Tidak ada jadwal lagi';

        return new HtmlString(
            '<div class="space-y-1">'
            .'<div class="font-medium">'.e($kalimat).'</div>'
            .'<div class="text-sm text-gray-600 dark:text-gray-400">Berikutnya: '.e($teksBerikutnya).'</div>'
            .'</div>',
        );
    }

    private static function buatSementaraDariForm(Get $get, ?Kegiatan $record): Kegiatan
    {
        $rutin = self::adalahRutin($get('rutin'));
        $modeJam = self::adalahModeJam($get('mode_waktu'));

        $kegiatan = new Kegiatan([
            'rutin' => $rutin,
            'mulai' => filled($get('mulai')) ? (string) $get('mulai') : null,
            'sampai' => $rutin && filled($get('sampai')) ? (string) $get('sampai') : null,
            'hari' => $rutin ? self::normalisasiIntArray($get('hari'), 1, 7) : null,
            'pekan' => $rutin && $get('mode_pekan') === 'pilihan'
                ? self::normalisasiIntArray($get('pekan'), 1, 5)
                : null,
            'jam' => $modeJam ? self::normalisasiJam(is_string($get('jam')) ? $get('jam') : null) : null,
            'badal' => ! $modeJam && is_string($get('badal')) ? $get('badal') : null,
        ]);

        if ($record !== null) {
            $kegiatan->id = $record->id;
            $kegiatan->exists = true;
        }

        return $kegiatan;
    }

    private static function adalahKajian(mixed $jenis): bool
    {
        $nilai = $jenis instanceof JenisKegiatan ? $jenis->value : $jenis;

        return $nilai === JenisKegiatan::Kajian->value;
    }

    private static function adalahRutin(mixed $rutin): bool
    {
        return filter_var($rutin, FILTER_VALIDATE_BOOLEAN);
    }

    private static function adalahModeJam(mixed $modeWaktu): bool
    {
        return ($modeWaktu ?? 'jam') === 'jam';
    }

    private static function normalisasiJam(?string $jam): ?string
    {
        if (! is_string($jam) || trim($jam) === '') {
            return null;
        }

        if (preg_match('/^([01]?[0-9]|2[0-3]):([0-5][0-9])(?::[0-5][0-9])?$/', trim($jam), $cocok) !== 1) {
            return null;
        }

        return sprintf('%02d:%02d', (int) $cocok[1], (int) $cocok[2]);
    }

    /**
     * @return list<int>
     */
    private static function normalisasiIntArray(mixed $nilai, int $min, int $max): array
    {
        if (! is_array($nilai)) {
            return [];
        }

        $hasil = [];
        foreach ($nilai as $item) {
            if (! is_numeric($item)) {
                continue;
            }

            $angka = (int) $item;
            if ($angka >= $min && $angka <= $max) {
                $hasil[$angka] = $angka;
            }
        }

        ksort($hasil);

        return array_values($hasil);
    }
}
