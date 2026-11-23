<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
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
            ->assertNotNotified('Anda tidak bisa mencabut Peran Admin dari akun sendiri.')
            ->assertNotified();

        $otherAdmin->refresh();

        $this->assertFalse($otherAdmin->hasRole(Role::Admin));
        $this->assertTrue($otherAdmin->hasRole(Role::Sekretariat));
        $this->assertCount(1, $otherAdmin->roles);
    }
}
