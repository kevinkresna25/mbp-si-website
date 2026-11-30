<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class UserResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_user_list(): void
    {
        $admin = User::factory()->withRoles(Role::Admin)->create([
            'name' => 'Admin Masjid',
            'email' => 'admin@masjid.or.id',
        ]);
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create([
            'name' => 'Bendahara Masjid',
            'email' => 'bendahara@masjid.or.id',
        ]);
        $jamaah = User::factory()->create([
            'name' => 'Jamaah Biasa',
            'email' => 'jamaah@masjid.or.id',
        ]);

        $this->actingAs($admin)
            ->get(UserResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Pengguna');

        Livewire::actingAs($admin)
            ->test(ListUsers::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$admin, $bendahara, $jamaah])
            ->assertSee('Admin Masjid')
            ->assertSee('bendahara@masjid.or.id')
            ->assertSee('Bendahara');
    }

    public function test_admin_can_search_and_filter_users(): void
    {
        $admin = User::factory()->withRoles(Role::Admin)->create([
            'name' => 'Admin Utama',
            'email' => 'admin@masjid.or.id',
        ]);
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create([
            'name' => 'Budi Bendahara',
            'email' => 'budi@masjid.or.id',
        ]);
        $jamaah = User::factory()->create([
            'name' => 'Citra Jamaah',
            'email' => 'citra@gmail.com',
        ]);

        Livewire::actingAs($admin)
            ->test(ListUsers::class)
            ->searchTable('Budi')
            ->assertCanSeeTableRecords([$bendahara])
            ->assertCanNotSeeTableRecords([$admin, $jamaah])
            ->searchTable('citra@gmail.com')
            ->assertCanSeeTableRecords([$jamaah])
            ->assertCanNotSeeTableRecords([$admin, $bendahara])
            ->searchTable('')
            ->filterTable('roles', Role::Bendahara->value)
            ->assertCanSeeTableRecords([$bendahara])
            ->assertCanNotSeeTableRecords([$admin, $jamaah]);
    }

    public function test_non_admin_pengurus_cannot_open_user_resource(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $target = User::factory()->create();

        $this->actingAs($bendahara)
            ->get(UserResource::getUrl('index'))
            ->assertForbidden();

        $this->actingAs($bendahara)
            ->get(UserResource::getUrl('edit', ['record' => $target]))
            ->assertForbidden();

        Livewire::actingAs($bendahara)
            ->test(ListUsers::class)
            ->assertForbidden();

        Livewire::actingAs($bendahara)
            ->test(EditUser::class, ['record' => $target->getRouteKey()])
            ->assertForbidden();
    }

    public function test_admin_cannot_create_or_delete_users(): void
    {
        $admin = User::factory()->withRoles(Role::Admin)->create();
        $target = User::factory()->create();

        $this->actingAs($admin);

        $this->assertFalse(UserResource::canCreate());
        $this->assertFalse(UserResource::canDelete($target));
        $this->assertFalse(UserResource::canDeleteAny());
    }

    public function test_admin_can_grant_roles(): void
    {
        $admin = User::factory()->withRoles(Role::Admin)->create();
        $jamaah = User::factory()->create([
            'name' => 'Ahmad',
            'email' => 'ahmad@gmail.com',
        ]);

        Livewire::actingAs($admin)
            ->test(EditUser::class, ['record' => $jamaah->getRouteKey()])
            ->assertOk()
            ->assertFormFieldDisabled('name')
            ->assertFormFieldDisabled('email')
            ->fillForm([
                'roles' => [Role::Bendahara->value, Role::StafKeuangan->value],
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $jamaah->refresh();

        $this->assertSame('Ahmad', $jamaah->name);
        $this->assertSame('ahmad@gmail.com', $jamaah->email);
        $this->assertTrue($jamaah->hasRole(Role::Bendahara));
        $this->assertTrue($jamaah->hasRole(Role::StafKeuangan));
        $this->assertCount(2, $jamaah->roles);
    }

    public function test_admin_cannot_remove_own_admin_role(): void
    {
        $admin = User::factory()->withRoles(Role::Admin, Role::Pimpinan)->create();

        Livewire::actingAs($admin)
            ->test(EditUser::class, ['record' => $admin->getRouteKey()])
            ->fillForm([
                'roles' => [Role::Pimpinan->value],
            ])
            ->call('save')
            ->assertNotified('Anda tidak bisa mencabut Peran Admin dari akun sendiri.');

        $admin->refresh();

        $this->assertTrue($admin->hasRole(Role::Admin));
        $this->assertTrue($admin->hasRole(Role::Pimpinan));
        $this->assertCount(2, $admin->roles);

        Livewire::actingAs($admin)
            ->test(EditUser::class, ['record' => $admin->getRouteKey()])
            ->fillForm([
                'roles' => [],
            ])
            ->call('save')
            ->assertNotified('Anda tidak bisa mencabut Peran Admin dari akun sendiri.');

        $admin->refresh();

        $this->assertTrue($admin->hasRole(Role::Admin));
        $this->assertTrue($admin->hasRole(Role::Pimpinan));
        $this->assertCount(2, $admin->roles);
    }

    public function test_admin_can_remove_admin_role_from_other_admin(): void
    {
        $admin = User::factory()->withRoles(Role::Admin)->create();
        $otherAdmin = User::factory()->withRoles(Role::Admin, Role::Sekretariat)->create();

        Livewire::actingAs($admin)
            ->test(EditUser::class, ['record' => $otherAdmin->getRouteKey()])
            ->fillForm([
                'roles' => [Role::Sekretariat->value],
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $otherAdmin->refresh();

        $this->assertFalse($otherAdmin->hasRole(Role::Admin));
        $this->assertTrue($otherAdmin->hasRole(Role::Sekretariat));
        $this->assertCount(1, $otherAdmin->roles);
    }

    public function test_setiap_peran_punya_penjelasan(): void
    {
        $diharapkan = [
            Role::Admin->value => 'Mengatur Peran pengguna dan koreksi Jadwal Sholat.',
            Role::Pimpinan->value => 'Melihat Keuangan, Donasi, Kegiatan, Kabar, Struktur, Pesan Kontak, dan Jamaah tanpa mengubah.',
            Role::Bendahara->value => 'Mengurus Keuangan dan Donasi: Transaksi, Dana, Rekening, Kategori, Kanal Donasi, Kampanye, Konfirmasi Donasi, Tutup Buku.',
            Role::StafKeuangan->value => 'Mencatat Transaksi dan Transfer, serta mengoreksi atau membatalkan catatannya sendiri.',
            Role::PanitiaZakat->value => 'Belum dipakai: modul Zakat belum ada.',
            Role::Sekretariat->value => 'Mengurus Kegiatan, Kabar, Profil Masjid, Struktur, Pesan Kontak, dan pendaftaran Relawan.',
            Role::Publikasi->value => 'Menulis Kabar dan Kegiatan.',
            Role::DataJamaah->value => 'Mengurus data Jamaah dan impor.',
            Role::Inventaris->value => 'Belum dipakai: modul Inventaris belum ada.',
        ];

        $deskripsi = Role::descriptions();

        $this->assertSame(array_keys($diharapkan), array_keys($deskripsi));
        $this->assertCount(count(Role::cases()), $deskripsi);

        foreach (Role::cases() as $role) {
            $this->assertArrayHasKey($role->value, $deskripsi);
            $this->assertSame($diharapkan[$role->value], $deskripsi[$role->value]);
            $this->assertSame($diharapkan[$role->value], $role->description());
        }
    }

    public function test_form_pengguna_menampilkan_penjelasan_peran(): void
    {
        $admin = User::factory()->withRoles(Role::Admin)->create();
        $target = User::factory()->create([
            'name' => 'Ahmad Contoh',
            'email' => 'ahmad@contoh.test',
        ]);

        Livewire::actingAs($admin)
            ->test(EditUser::class, ['record' => $target->getRouteKey()])
            ->assertOk()
            ->assertSee('Mengatur Peran pengguna dan koreksi Jadwal Sholat.')
            ->assertSee('Melihat Keuangan, Donasi, Kegiatan, Kabar, Struktur, Pesan Kontak, dan Jamaah tanpa mengubah.')
            ->assertSee('Mengurus Keuangan dan Donasi: Transaksi, Dana, Rekening, Kategori, Kanal Donasi, Kampanye, Konfirmasi Donasi, Tutup Buku.')
            ->assertSee('Mencatat Transaksi dan Transfer, serta mengoreksi atau membatalkan catatannya sendiri.')
            ->assertSee('Belum dipakai: modul Zakat belum ada.')
            ->assertSee('Mengurus Kegiatan, Kabar, Profil Masjid, Struktur, Pesan Kontak, dan pendaftaran Relawan.')
            ->assertSee('Menulis Kabar dan Kegiatan.')
            ->assertSee('Mengurus data Jamaah dan impor.')
            ->assertSee('Belum dipakai: modul Inventaris belum ada.');
    }

    public function test_tabel_pengguna_menyembunyikan_avatar_dan_email_di_hp(): void
    {
        $admin = User::factory()->withRoles(Role::Admin)->create([
            'name' => 'Admin Contoh',
            'email' => 'admin@contoh.test',
        ]);

        Livewire::actingAs($admin)
            ->test(ListUsers::class)
            ->assertOk()
            ->assertTableColumnExists('avatar', fn (ImageColumn $column): bool => $column->getVisibleFrom() === 'md', $admin)
            ->assertTableColumnExists('name', fn (TextColumn $column): bool => $column->getVisibleFrom() === null, $admin)
            ->assertTableColumnExists('email', fn (TextColumn $column): bool => $column->getVisibleFrom() === 'md', $admin)
            ->assertTableColumnExists('roles', fn (TextColumn $column): bool => $column->getVisibleFrom() === null, $admin);
    }
}
