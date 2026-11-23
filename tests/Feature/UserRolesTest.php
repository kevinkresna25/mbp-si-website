<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class UserRolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_user_has_no_roles(): void
    {
        $user = User::factory()->create();
        $user->refresh();

        $this->assertInstanceOf(Collection::class, $user->roles);
        $this->assertCount(0, $user->roles);
    }

    public function test_has_role(): void
    {
        $user = User::factory()->withRoles(Role::Bendahara, Role::Sekretariat)->create();
        $user->refresh();

        $this->assertTrue($user->hasRole(Role::Bendahara));
        $this->assertTrue($user->hasRole(Role::Sekretariat));
        $this->assertFalse($user->hasRole(Role::Admin));
    }

    public function test_is_pengurus_needs_a_role(): void
    {
        $jamaah = User::factory()->create();
        $pengurus = User::factory()->withRoles(Role::Publikasi)->create();

        $this->assertFalse($jamaah->isPengurus());
        $this->assertTrue($pengurus->isPengurus());
    }

    public function test_email_is_stored_lowercase(): void
    {
        $user = User::factory()->create(['email' => 'Ali@Gmail.com']);

        $this->assertSame('ali@gmail.com', $user->email);
        $this->assertSame('ali@gmail.com', $user->fresh()->email);
    }
}
