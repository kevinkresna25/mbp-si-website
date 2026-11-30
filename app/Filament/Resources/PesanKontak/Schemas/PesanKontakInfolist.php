<?php

namespace App\Filament\Resources\PesanKontak\Schemas;

use App\Models\PesanKontak;
use Carbon\CarbonInterface;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PesanKontakInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Pesan Masuk')
                    ->schema([
                        TextEntry::make('nama')
                            ->label('Nama'),
                        TextEntry::make('kontak')
                            ->label('WhatsApp atau email')
                            ->url(fn (PesanKontak $record): ?string => $record->tautanBalas())
                            ->openUrlInNewTab(),
                        TextEntry::make('created_at')
                            ->label('Dikirim pada')
                            ->formatStateUsing(fn (mixed $state): ?string => $state instanceof CarbonInterface
                                ? $state->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y H:i')
                                : null)
                            ->placeholder('—'),
                        TextEntry::make('dibaca_pada')
                            ->label('Dibaca pada')
                            ->formatStateUsing(fn (mixed $state): string => $state instanceof CarbonInterface
                                ? $state->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y H:i')
                                : 'Belum dibaca'),
                        TextEntry::make('user_id')
                            ->label('Pengirim')
                            ->badge()
                            ->color('success')
                            ->state('Dikirim dari akun terdaftar')
                            ->visible(fn (PesanKontak $record): bool => $record->user_id !== null)
                            ->columnSpanFull(),
                        TextEntry::make('pesan')
                            ->label('Pesan')
                            ->extraAttributes(['class' => 'whitespace-pre-line break-words'])
                            ->columnSpanFull(),
                    ])
                    ->columns([
                        'default' => 1,
                        'sm' => 2,
                    ]),
            ]);
    }
}
