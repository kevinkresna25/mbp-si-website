<?php

namespace App\Filament\Pages;

use App\Exceptions\DonasiException;
use App\Models\User;
use App\Support\DataJamaah;
use App\Support\ProfilMasjid;
use BackedEnum;
use Closure;
use DomainException;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class PengaturanProfil extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Konten';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-library';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Profil Masjid';

    protected static ?string $title = 'Profil Masjid';

    protected static ?string $slug = 'settings/mosque-profile';

    protected string $view = 'filament.pages.pengaturan-profil';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && Gate::forUser($user)->allows('ubahProfilMasjid');
    }

    public function mount(): void
    {
        $this->form->fill(ProfilMasjid::ambil());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([
                    Section::make('Identitas dan Data Masjid')
                        ->schema([
                            TextInput::make('alamat')
                                ->label('Alamat')
                                ->trim()
                                ->maxLength(255)
                                ->nullable()
                                ->columnSpanFull(),
                            TextInput::make('tahun_berdiri')
                                ->label('Tahun berdiri')
                                ->integer()
                                ->minValue(1)
                                ->maxValue(9999)
                                ->nullable(),
                            TextInput::make('luas_tanah_m2')
                                ->label('Luas tanah')
                                ->integer()
                                ->minValue(1)
                                ->maxValue(1_000_000)
                                ->suffix('m²')
                                ->nullable(),
                            TextInput::make('luas_bangunan_m2')
                                ->label('Luas bangunan')
                                ->integer()
                                ->minValue(1)
                                ->maxValue(1_000_000)
                                ->suffix('m²')
                                ->nullable(),
                            TextInput::make('status_tanah')
                                ->label('Status tanah')
                                ->trim()
                                ->maxLength(150)
                                ->helperText('Contoh: Wakaf bersertifikat.')
                                ->nullable(),
                        ])
                        ->columns([
                            'default' => 1,
                            'sm' => 2,
                        ]),

                    Section::make('Sejarah, Visi, dan Misi')
                        ->schema([
                            self::richEditor('sejarah', 'Sejarah'),
                            self::richEditor('visi', 'Visi', ['bold', 'italic', 'bulletList', 'orderedList']),
                            self::richEditor('misi', 'Misi', ['bold', 'italic', 'bulletList', 'orderedList']),
                        ]),

                    Section::make('Kontak dan Peta')
                        ->schema([
                            TextInput::make('tautan_peta')
                                ->label('Tautan peta Google Maps')
                                ->type('url')
                                ->trim()
                                ->maxLength(1000)
                                ->nullable()
                                ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? trim($state) : null)
                                ->rules([
                                    static fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                        if (blank($value)) {
                                            return;
                                        }

                                        if (! ProfilMasjid::tautanPetaSah($value)) {
                                            $fail('Tautan peta harus berasal dari Google Maps (https).');
                                        }
                                    },
                                ])
                                ->helperText('Contoh: https://maps.app.goo.gl/... atau https://www.google.com/maps/...')
                                ->columnSpanFull(),
                            TextInput::make('no_wa')
                                ->label('Nomor WhatsApp')
                                ->type('tel')
                                ->inputMode('tel')
                                ->nullable()
                                ->helperText('Nomor resmi masjid, bukan nomor pribadi pengurus.')
                                ->dehydrateStateUsing(function (?string $state): ?string {
                                    try {
                                        return app(DataJamaah::class)->normalisasiWa($state);
                                    } catch (DonasiException) {
                                        return $state;
                                    }
                                })
                                ->rules([
                                    static fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                        try {
                                            app(DataJamaah::class)->normalisasiWa(is_string($value) ? $value : null);
                                        } catch (DonasiException $e) {
                                            $fail($e->getMessage());
                                        }
                                    },
                                ]),
                            TextInput::make('email')
                                ->label('Email')
                                ->email()
                                ->trim()
                                ->maxLength(255)
                                ->nullable()
                                ->extraInputAttributes(['autocapitalize' => 'none'])
                                ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? Str::lower(trim($state)) : null),
                        ])
                        ->columns([
                            'default' => 1,
                            'sm' => 2,
                        ]),
                ])
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label('Simpan')
                                ->submit('save')
                                ->keyBindings(['mod+s']),
                        ]),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        $user = auth()->user();
        if (! $user instanceof User) {
            abort(403);
        }

        $state = $this->form->getState();

        foreach (['sejarah', 'visi', 'misi'] as $kolomHtml) {
            if (is_array($state[$kolomHtml] ?? null)) {
                $state[$kolomHtml] = RichContentRenderer::make($state[$kolomHtml])->toHtml();
            }
        }

        try {
            ProfilMasjid::simpan($state, $user);
        } catch (DomainException $e) {
            Notification::make()
                ->danger()
                ->title($e->getMessage())
                ->send();

            return;
        }

        $this->form->fill(ProfilMasjid::ambil());

        Notification::make()
            ->success()
            ->title('Profil masjid disimpan.')
            ->send();
    }

    /**
     * @param  array<int, string|array<int, string>>|null  $toolbar
     */
    private static function richEditor(string $nama, string $label, ?array $toolbar = null): RichEditor
    {
        return RichEditor::make($nama)
            ->label($label)
            ->fileAttachments(false)
            ->toolbarButtons($toolbar ?? [
                ['bold', 'italic', 'link'],
                ['h2', 'h3'],
                ['blockquote', 'bulletList', 'orderedList'],
                ['undo', 'redo'],
            ])
            ->nullable()
            ->columnSpanFull();
    }
}
