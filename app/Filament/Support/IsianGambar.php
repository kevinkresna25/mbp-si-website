<?php

namespace App\Filament\Support;

use App\Exceptions\KontenException;
use App\Support\Gambar;
use Filament\Forms\Components\BaseFileUpload;
use Filament\Forms\Components\FileUpload;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class IsianGambar
{
    private const int MAKS_KB = 10240;

    private const int SISI_MAKS_PX = 1600;

    /**
     * Membuat komponen unggah gambar bersama untuk Kegiatan dan Kabar.
     */
    public static function buat(string $direktori): FileUpload
    {
        return FileUpload::make('gambar')
            ->label('Gambar (poster atau foto)')
            ->image()
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->maxSize(self::MAKS_KB)
            ->disk('local')
            ->directory($direktori)
            ->visibility('private')
            ->preventFilePathTampering()
            ->automaticallyResizeImagesMode('contain')
            ->automaticallyResizeImagesToWidth((string) self::SISI_MAKS_PX)
            ->automaticallyResizeImagesToHeight((string) self::SISI_MAKS_PX)
            ->saveUploadedFileUsing(function (BaseFileUpload $component, TemporaryUploadedFile $file) use ($direktori): string {
                try {
                    return Gambar::simpan($file, $direktori);
                } catch (KontenException $e) {
                    throw ValidationException::withMessages([
                        $component->getStatePath() => $e->getMessage(),
                    ]);
                }
            })
            ->nullable();
    }
}
