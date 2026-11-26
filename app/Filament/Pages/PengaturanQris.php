<?php

namespace App\Filament\Pages;

use App\Enums\JenisKategori;
use App\Enums\JenisRekening;
use App\Enums\Role;
use App\Models\Dana;
use App\Models\Kategori;
use App\Models\Rekening;
use App\Models\Setting;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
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
class PengaturanQris extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Donasi';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'Pengaturan QRIS';

    protected static ?string $title = 'Pengaturan QRIS';

    protected static ?string $slug = 'pengaturan-qris';

    protected string $view = 'filament.pages.pengaturan-qris';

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
        $this->form->fill([
            'rekening_id' => Setting::get('qris.rekening_id'),
            'kategori_id' => Setting::get('qris.kategori_id'),
            'dana_rekap_id' => Setting::get('qris.dana_rekap_id'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([
                    Section::make('Tujuan Pencatatan QRIS')
                        ->description('Sedekah QRIS dicatat ke Rekening dan Kategori ini. Rekap QRIS poster/kotak masuk ke Dana yang dipilih.')
                        ->schema([
                            Select::make('rekening_id')
                                ->label('Rekening penerima QRIS')
                                ->options(fn (): array => self::rekeningBankAktifOptions())
                                ->searchable()
                                ->required(),
                            Select::make('kategori_id')
                                ->label('Kategori pemasukan')
                                ->options(fn (): array => self::kategoriPemasukanAktifOptions())
                                ->searchable()
                                ->required(),
                            Select::make('dana_rekap_id')
                                ->label('Dana untuk Rekap QRIS')
                                ->options(fn (): array => self::danaRekapAktifOptions())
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

        Setting::put('qris.rekening_id', (int) $state['rekening_id']);
        Setting::put('qris.kategori_id', (int) $state['kategori_id']);
        Setting::put(
            'qris.dana_rekap_id',
            $state['dana_rekap_id'] !== null ? (int) $state['dana_rekap_id'] : null,
        );

        Notification::make()
            ->success()
            ->title('Pengaturan QRIS disimpan.')
            ->send();
    }

    /**
     * @return array<int, string>
     */
    private static function rekeningBankAktifOptions(): array
    {
        return Rekening::query()
            ->where('aktif', true)
            ->where('jenis', JenisRekening::Bank)
            ->orderBy('nama')
            ->get()
            ->mapWithKeys(function (Rekening $rekening): array {
                $detail = collect([$rekening->bank, $rekening->nomor])
                    ->map(fn (?string $bagian): ?string => filled($bagian) ? trim($bagian) : null)
                    ->filter()
                    ->implode(' ');

                $label = $detail !== '' ? "{$rekening->nama} — {$detail}" : $rekening->nama;

                return [$rekening->id => $label];
            })
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private static function kategoriPemasukanAktifOptions(): array
    {
        return Kategori::query()
            ->where('aktif', true)
            ->where('jenis', JenisKategori::Pemasukan)
            ->orderBy('nama')
            ->pluck('nama', 'id')
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private static function danaRekapAktifOptions(): array
    {
        return Dana::query()
            ->where('aktif', true)
            ->orderBy('nama')
            ->get()
            ->reject(fn (Dana $dana): bool => $dana->isZakat())
            ->pluck('nama', 'id')
            ->all();
    }
}
