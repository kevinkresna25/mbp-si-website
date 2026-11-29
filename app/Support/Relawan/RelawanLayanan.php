<?php

namespace App\Support\Relawan;

use App\Enums\Role;
use App\Exceptions\RelawanException;
use App\Models\Relawan;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class RelawanLayanan
{
    private const int MAX_NOMOR = 999;

    private const int DEFAULT_BASIS_POIN = 500;

    public function daftar(User $user, User $oleh): Relawan
    {
        $this->pastikanBendahara($oleh);

        return DB::transaction(function () use ($user): Relawan {
            // Mengunci baris User dan baris nomor terakhir agar pendaftaran bersamaan tidak bentrok.
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            if (Relawan::query()->where('user_id', $user->id)->lockForUpdate()->exists()) {
                throw new RelawanException('Pengguna ini sudah terdaftar sebagai relawan.');
            }

            $terakhir = Relawan::query()
                ->orderByDesc('nomor')
                ->lockForUpdate()
                ->first();

            $nomorBaru = ($terakhir?->nomor ?? 0) + 1;
            if ($nomorBaru > self::MAX_NOMOR) {
                throw new RelawanException('Nomor relawan sudah habis (999).');
            }

            return Relawan::create([
                'nomor' => $nomorBaru,
                'user_id' => $user->id,
                'aktif' => true,
            ]);
        });
    }

    public function aturAktif(Relawan $r, bool $aktif, User $oleh): void
    {
        $this->pastikanBendahara($oleh);

        DB::transaction(function () use ($r, $aktif): void {
            $relawan = Relawan::query()
                ->lockForUpdate()
                ->findOrFail($r->id);

            $relawan->update([
                'aktif' => $aktif,
            ]);
        });

        $r->refresh();
    }

    public function programAktif(): bool
    {
        return (bool) Setting::get('relawan.aktif', false);
    }

    public function basisPoin(): int
    {
        $nilai = Setting::get('relawan.basis_poin');

        if ($nilai === null || ! is_numeric($nilai)) {
            return self::DEFAULT_BASIS_POIN;
        }

        return max(0, (int) $nilai);
    }

    public function hitungHak(int $nominal): int
    {
        if ($nominal <= 0) {
            return 0;
        }

        return intdiv($nominal * $this->basisPoin(), 10000);
    }

    public function cocokkanEkor(int $nominal): ?Relawan
    {
        if (! $this->programAktif() || $nominal < 1) {
            return null;
        }

        $ekor = $nominal % 1000;
        if ($ekor === 0) {
            return null;
        }

        return Relawan::query()
            ->where('nomor', $ekor)
            ->where('aktif', true)
            ->first();
    }

    private function pastikanBendahara(User $oleh): void
    {
        if (! $oleh->hasRole(Role::Bendahara)) {
            throw new AuthorizationException('Hanya Bendahara yang berhak mengelola relawan.');
        }
    }
}
