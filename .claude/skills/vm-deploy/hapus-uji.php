<?php
// Menghapus akun contoh dari sesi-uji.php beserta Jamaah dan sesinya. Hanya deploy uji.
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$ids = App\Models\User::query()->whereIn('google_id', ['uji-bendahara', 'uji-jamaah'])->pluck('id');
Illuminate\Support\Facades\DB::table('sessions')->whereIn('user_id', $ids)->delete();
App\Models\Jamaah::query()->whereIn('user_id', $ids)->delete();
$n = App\Models\User::query()->whereIn('id', $ids)->delete();
echo "dihapus user={$n}\n";
