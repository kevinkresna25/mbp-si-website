<?php

namespace App\Filament\Pages;

use App\Enums\Role;
use App\Models\Setting;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * @property-read Schema $form
 */
class PengaturanJadwalSholat extends Page
{
    protected static ?string $title = 'Pengaturan Jadwal Sholat';

    protected static ?string $navigationLabel = 'Pengaturan Jadwal Sholat';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clock';

    protected string $view = 'filament.pages.pengaturan-jadwal-sholat';

    /**
     * @var array<string, int>
     */
    private const array DEFAULT_KOREKSI = [
        'subuh' => 2,
        'terbit' => -2,
        'dzuhur' => 2,
        'ashar' => 2,
        'maghrib' => 2,
        'isya' => 2,
    ];

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasRole(Role::Admin);
    }

    public function mount(): void
    {
        $tersimpan = Setting::get('jadwal_sholat.koreksi');
        $koreksi = is_array($tersimpan)
            ? array_merge(self::DEFAULT_KOREKSI, $tersimpan)
            : self::DEFAULT_KOREKSI;

        $this->form->fill($koreksi);
    }

    public function form(Schema $schema): Schema
    {
        $fields = [];
        foreach (array_keys(self::DEFAULT_KOREKSI) as $waktu) {
            $fields[] = TextInput::make($waktu)
                ->label(ucfirst($waktu))
                ->integer()
                ->minValue(-30)
                ->maxValue(30)
                ->suffix('menit')
                ->required();
        }

        return $schema
            ->components([
                Form::make([
                    Section::make('Koreksi Waktu Sholat')
                        ->description('Atur penyesuaian menit (ihtiyat) dari -30 hingga 30 menit per waktu.')
                        ->schema($fields)
                        ->columns([
                            'default' => 1,
                            'sm' => 2,
                            'lg' => 3,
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
        $state = $this->form->getState();

        $koreksi = [];
        foreach (array_keys(self::DEFAULT_KOREKSI) as $waktu) {
            $koreksi[$waktu] = (int) ($state[$waktu] ?? 0);
        }

        Setting::put('jadwal_sholat.koreksi', $koreksi);

        Notification::make()
            ->success()
            ->title('Pengaturan koreksi jadwal sholat disimpan.')
            ->send();
    }
}
