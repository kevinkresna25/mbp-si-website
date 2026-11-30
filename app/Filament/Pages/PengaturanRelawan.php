<?php

namespace App\Filament\Pages;

use App\Enums\JenisKategori;
use App\Enums\Role;
use App\Models\Kategori;
use App\Models\Setting;
use App\Models\User;
use App\Support\Relawan\RelawanLayanan;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class PengaturanRelawan extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Relawan';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?int $navigationSort = 10;

    protected static ?string $navigationLabel = 'Pengaturan Relawan';

    protected static ?string $title = 'Pengaturan Relawan';

    protected static ?string $slug = 'settings/volunteers';

    protected string $view = 'filament.pages.pengaturan-relawan';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasRole(Role::Bendahara);
    }

    public function mount(): void
    {
        $basisPoin = app(RelawanLayanan::class)->basisPoin();

        $this->form->fill([
            'aktif' => (bool) Setting::get('relawan.aktif', false),
            'persen_hak' => self::formatPersenDariBasisPoin($basisPoin),
            'kategori_id' => Setting::get('relawan.kategori_id'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([
                    Section::make('Program Relawan Pembangunan')
                        ->description('Atur keaktifan program, besaran hak relawan, dan Kategori pengeluaran untuk pencairan.')
                        ->schema([
                            Toggle::make('aktif')
                                ->label('Program relawan aktif')
                                ->default(false),
                            TextInput::make('persen_hak')
                                ->label('Besaran hak (%)')
                                ->numeric()
                                ->inputMode('decimal')
                                ->step(0.01)
                                ->minValue(0)
                                ->maxValue(100)
                                ->suffix('%')
                                ->required()
                                ->rules([
                                    static fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                        if (! is_numeric($value)) {
                                            return;
                                        }

                                        $persen = (float) $value;
                                        if (abs(($persen * 100) - round($persen * 100)) > 1e-6) {
                                            $fail('Besaran hak paling banyak dua angka di belakang koma.');
                                        }
                                    },
                                ]),
                            Select::make('kategori_id')
                                ->label('Kategori pengeluaran hak relawan')
                                ->options(fn (): array => self::kategoriPengeluaranAktifOptions())
                                ->helperText('Buat dulu Kategori, misalnya Hak/fee amil, di menu Kategori.')
                                ->searchable()
                                ->nullable(),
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

        $state = $this->form->getState();

        Setting::put('relawan.aktif', (bool) ($state['aktif'] ?? false));
        Setting::put('relawan.basis_poin', (int) round(((float) $state['persen_hak']) * 100));
        Setting::put(
            'relawan.kategori_id',
            filled($state['kategori_id'] ?? null) ? (int) $state['kategori_id'] : null,
        );

        Notification::make()
            ->success()
            ->title('Pengaturan relawan disimpan.')
            ->send();
    }

    /**
     * @return array<int, string>
     */
    private static function kategoriPengeluaranAktifOptions(): array
    {
        return Kategori::query()
            ->where('aktif', true)
            ->where('jenis', JenisKategori::Pengeluaran)
            ->orderBy('nama')
            ->pluck('nama', 'id')
            ->all();
    }

    private static function formatPersenDariBasisPoin(int $basisPoin): int|float
    {
        return $basisPoin % 100 === 0
            ? intdiv($basisPoin, 100)
            : round($basisPoin / 100, 2);
    }
}
