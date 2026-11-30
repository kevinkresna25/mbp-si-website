<?php

namespace App\Filament\Resources\Relawan\Pages;

use App\Filament\Resources\Relawan\RelawanResource;
use App\Models\Relawan;
use App\Models\User;
use App\Support\Relawan\RelawanLayanan;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Gate;

class ListRelawan extends ListRecords
{
    protected static string $resource = RelawanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('daftar')
                ->label('Daftarkan Relawan')
                ->icon('heroicon-o-plus')
                ->modalHeading('Daftarkan Relawan')
                ->modalSubmitActionLabel('Daftarkan')
                ->visible(fn (): bool => Gate::allows('daftar', Relawan::class))
                ->authorize(fn (): bool => Gate::allows('daftar', Relawan::class))
                ->schema([
                    Repeater::make('baris')
                        ->label('Calon relawan')
                        ->addActionLabel('Tambah baris')
                        ->defaultItems(1)
                        ->minItems(1)
                        ->required()
                        ->columns(2)
                        ->schema([
                            RelawanResource::selectJamaah(),
                            RelawanResource::inputNomor(fn (TextInput $component): ?int => self::saranNomorBerikutnya($component)),
                        ]),
                ])
                ->action(function (array $data, Action $action): void {
                    $baris = [];

                    if (is_array($data['baris'] ?? null)) {
                        foreach ($data['baris'] as $item) {
                            if (! is_array($item)) {
                                continue;
                            }

                            $baris[] = [
                                'user_id' => $item['user_id'] ?? null,
                                'nomor' => $item['nomor'] ?? null,
                            ];
                        }
                    }

                    RelawanResource::jalankan($action, function (User $oleh) use ($baris): string {
                        $hasil = app(RelawanLayanan::class)->simpanDraf($baris, $oleh);

                        if ($hasil->count() === 1) {
                            return "Draf relawan {$hasil->firstOrFail()->kode()} berhasil disimpan.";
                        }

                        return "{$hasil->count()} draf relawan berhasil disimpan.";
                    });
                }),
        ];
    }

    private static function saranNomorBerikutnya(TextInput $component): ?int
    {
        $dikecualikan = [];
        $repeater = $component->getContainer()->getParentComponent();

        if ($repeater instanceof Repeater) {
            $barisIni = $component->getContainer()->getStatePath(isAbsolute: false);

            foreach ($repeater->getRawState() as $key => $item) {
                if ((string) $key === (string) $barisIni || ! is_array($item)) {
                    continue;
                }

                if (isset($item['nomor']) && $item['nomor'] !== '') {
                    $dikecualikan[] = $item['nomor'];
                }
            }
        }

        return RelawanLayanan::saranNomor($dikecualikan);
    }
}
