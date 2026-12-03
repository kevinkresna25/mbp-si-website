<?php

namespace App\Filament\Pages;

use App\Enums\Role;
use App\Models\Setting;
use App\Models\User;
use App\Support\JadwalSholat;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;

/**
 * @property-read Schema $form
 */
class PengaturanJadwalSholat extends Page
{
    /**
     * @var array<string, string>
     */
    private const array LABEL_WAKTU = [
        'imsak' => 'Imsak',
        'subuh' => 'Subuh',
        'terbit' => 'Terbit',
        'dzuhur' => 'Zuhur',
        'ashar' => 'Asar',
        'maghrib' => 'Maghrib',
        'isya' => 'Isya',
    ];

    protected static ?string $title = 'Pengaturan Jadwal Sholat';

    protected static ?string $navigationLabel = 'Pengaturan Jadwal Sholat';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clock';

    protected static ?string $slug = 'settings/prayer-times';

    protected string $view = 'filament.pages.pengaturan-jadwal-sholat';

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
            ? array_merge(JadwalSholat::DEFAULT_KOREKSI, $tersimpan)
            : JadwalSholat::DEFAULT_KOREKSI;

        $this->form->fill($koreksi);
    }

    public function form(Schema $schema): Schema
    {
        $fields = [];
        foreach (array_keys(JadwalSholat::DEFAULT_KOREKSI) as $waktu) {
            $field = TextInput::make($waktu)
                ->label(self::LABEL_WAKTU[$waktu])
                ->integer()
                ->minValue(-30)
                ->maxValue(30)
                ->suffix('menit')
                ->required();

            if ($waktu === 'terbit') {
                $field->helperText('Dibuat lebih awal agar batas akhir waktu Subuh aman.');
            }

            $fields[] = $field;
        }

        return $schema
            ->components([
                Section::make('Jadwal hari ini')
                    ->schema([
                        Text::make(function (): string {
                            $jadwal = JadwalSholat::hari(CarbonImmutable::now('Asia/Jakarta'));

                            return "Imsak {$jadwal['imsak']} · Subuh {$jadwal['subuh']} · Terbit {$jadwal['terbit']} · Zuhur {$jadwal['dzuhur']} · Asar {$jadwal['ashar']} · Maghrib {$jadwal['maghrib']} · Isya {$jadwal['isya']}";
                        }),
                    ]),
                Form::make([
                    Section::make('Koreksi Waktu Sholat')
                        ->description('Tambah menit agar waktu yang tampil lebih lambat, atau tulis angka minus agar lebih awal. Batasnya -30 sampai 30 menit.')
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
        foreach (array_keys(JadwalSholat::DEFAULT_KOREKSI) as $waktu) {
            $koreksi[$waktu] = (int) ($state[$waktu] ?? 0);
        }

        Setting::put('jadwal_sholat.koreksi', $koreksi);

        Notification::make()
            ->success()
            ->title('Pengaturan koreksi jadwal sholat disimpan.')
            ->send();
    }
}
