<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

trait PunyaGambar
{
    protected static function bootPunyaGambar(): void
    {
        static::updated(function (Model $model): void {
            if (! $model->wasChanged('gambar')) {
                return;
            }

            $lama = $model->getRawOriginal('gambar');
            $baru = $model->getAttribute('gambar');

            if (is_string($lama) && $lama !== '' && $lama !== $baru) {
                self::hapusBerkasGambarSetelahCommit($lama);
            }
        });

        static::deleted(function (Model $model): void {
            $lama = $model->getRawOriginal('gambar') ?? $model->getAttribute('gambar');

            if (is_string($lama) && $lama !== '') {
                self::hapusBerkasGambarSetelahCommit($lama);
            }
        });
    }

    public function urlGambar(): ?string
    {
        $path = $this->getAttribute('gambar');

        if (! is_string($path) || $path === '' || ! Route::has($this->routeGambar())) {
            return null;
        }

        return route($this->routeGambar(), $this).'?v='.substr(md5($path), 0, 8);
    }

    abstract protected function routeGambar(): string;

    private static function hapusBerkasGambarSetelahCommit(string $path): void
    {
        DB::afterCommit(static function () use ($path): void {
            if (! str_contains($path, '..') && ! str_contains($path, '\\')) {
                Storage::disk('local')->delete($path);
            }
        });
    }
}
