<?php

namespace App\Filament\Resources\Kabar\Schemas;

use App\Filament\Support\IsianGambar;
use App\Models\Kabar;
use App\Rules\TautanAlbum;
use App\Support\HtmlBersih;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Throwable;

class KabarForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Isi Kabar')
                    ->schema([
                        TextInput::make('judul')
                            ->label('Judul')
                            ->required()
                            ->trim()
                            ->maxLength(150)
                            ->columnSpanFull(),
                        RichEditor::make('isi')
                            ->label('Isi')
                            ->fileAttachments(false)
                            ->toolbarButtons([
                                ['bold', 'italic', 'link'],
                                ['h2', 'h3'],
                                ['blockquote', 'bulletList', 'orderedList'],
                                ['undo', 'redo'],
                            ])
                            ->required()
                            ->rules([
                                static fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                    if (HtmlBersih::kosong(self::renderHtmlIsi($value))) {
                                        $fail('Isi kabar wajib diisi.');
                                    }
                                },
                            ])
                            ->columnSpanFull(),
                    ]),

                Section::make('Media dan Tampilan')
                    ->schema([
                        IsianGambar::buat('kabar')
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
                        DatePicker::make('sematkan_sampai')
                            ->label('Sematkan di urutan teratas beranda sampai')
                            ->helperText('Kosongkan bila tidak perlu. Kabar terbaru tetap tampil di beranda.')
                            ->nullable()
                            ->minDate(function (?Kabar $record): ?string {
                                $hariIni = now('Asia/Jakarta')->format('Y-m-d');

                                if ($record?->sematkan_sampai !== null && $record->sematkan_sampai->format('Y-m-d') < $hariIni) {
                                    return null;
                                }

                                return $hariIni;
                            })
                            ->validationMessages([
                                'after_or_equal' => 'Tanggal sematan tidak boleh sebelum hari ini.',
                            ])
                            ->rules([
                                static fn (?Kabar $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                                    if (blank($value)) {
                                        return;
                                    }

                                    $tanggal = self::parseTanggal($value);
                                    if ($tanggal === null) {
                                        return;
                                    }

                                    $nilaiTanggal = $tanggal->format('Y-m-d');
                                    $nilaiAwal = $record?->sematkan_sampai?->format('Y-m-d');

                                    if ($record !== null && $nilaiAwal === $nilaiTanggal) {
                                        return;
                                    }

                                    $hariIni = now('Asia/Jakarta')->format('Y-m-d');
                                    if ($nilaiTanggal < $hariIni) {
                                        $fail('Tanggal sematan tidak boleh sebelum hari ini.');
                                    }
                                },
                            ])
                            ->dehydrateStateUsing(fn (mixed $state): ?string => filled($state)
                                ? self::parseTanggal($state)?->format('Y-m-d')
                                : null),
                        Toggle::make('tampil')
                            ->label('Tampil')
                            ->helperText('Bila dimatikan, Kabar tidak tampil di halaman publik.')
                            ->default(true),
                    ]),
            ]);
    }

    /**
     * Memastikan isi Kabar disanitasi dan kolom opsional kosong tersimpan null.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalisasiData(array $data): array
    {
        $data['isi'] = HtmlBersih::dari(self::renderHtmlIsi($data['isi'] ?? null));
        $data['tautan_album'] = filled($data['tautan_album'] ?? null)
            ? trim((string) $data['tautan_album'])
            : null;
        $data['sematkan_sampai'] = filled($data['sematkan_sampai'] ?? null)
            ? self::parseTanggal($data['sematkan_sampai'])?->format('Y-m-d')
            : null;
        $data['tampil'] = filter_var($data['tampil'] ?? true, FILTER_VALIDATE_BOOLEAN);

        return $data;
    }

    private static function renderHtmlIsi(mixed $nilai): string
    {
        if (is_string($nilai)) {
            return $nilai;
        }

        if (is_array($nilai)) {
            return RichContentRenderer::make($nilai)->toHtml();
        }

        return '';
    }

    private static function parseTanggal(mixed $nilai): ?CarbonImmutable
    {
        if ($nilai instanceof CarbonInterface) {
            return CarbonImmutable::instance($nilai)->setTimezone('Asia/Jakarta');
        }

        if (! is_string($nilai) || trim($nilai) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse(trim($nilai), 'Asia/Jakarta');
        } catch (Throwable) {
            return null;
        }
    }
}
