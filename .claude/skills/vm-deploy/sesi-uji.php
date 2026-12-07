<?php
// Hanya untuk deploy uji di VM (container web), jangan dijalankan di produksi. Pakai: docker compose exec -T web sh -c "cat > /tmp/s.php && php /tmp/s.php; rm /tmp/s.php" < sesi-uji.php
// Akun contoh sementara untuk cek tampilan Dasbor di deploy uji (dihapus sesudah cek).
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Enums\Role;
use App\Models\User;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

$akun = [
    'bendahara' => ['(Contoh) Ahmad Fauzi', 'contoh-bendahara@uji.invalid', [Role::Bendahara]],
    'jamaah' => ['(Contoh) Siti Aminah', 'contoh-jamaah@uji.invalid', []],
];
$nama = config('session.cookie');
$hasil = [];
foreach ($akun as $kunci => [$n, $email, $peran]) {
    $u = User::query()->where('google_id', 'uji-'.$kunci)->first() ?? new User;
    $u->forceFill(['name' => $n, 'email' => $email, 'google_id' => 'uji-'.$kunci, 'roles' => $peran])->save();
    $u->jamaah()->updateOrCreate(['user_id' => $u->id], [
        'nama' => $n, 'no_wa' => $kunci === 'jamaah' ? '6281200000091' : '6281200000092',
        'jenis_kelamin' => $kunci === 'jamaah' ? 'perempuan' : 'laki_laki', 'alamat' => 'Blok Contoh No. 1',
    ]);
    $s = new Illuminate\Session\Store($nama, app('session')->driver()->getHandler(), null, config('session.serialization', 'php'));
    $s->setId(Str::random(40));
    $s->start();
    $s->put(Auth::guard('web')->getName(), $u->getAuthIdentifier());
    $s->save();
    $hasil[$kunci] = Crypt::encryptString(CookieValuePrefix::create($nama, app('encrypter')->getKey()).$s->getId());
}
echo json_encode(['cookie' => $nama, 'nilai' => $hasil]), "\n";
