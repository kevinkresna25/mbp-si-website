<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GrantAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_user_with_admin_role(): void
    {
        $this->artisan('mbp:admin', ['email' => 'Ali@Gmail.com'])
            ->expectsOutput('Admin diberikan ke ali@gmail.com.')
            ->assertExitCode(0);

        $user = User::query()->where('email', 'ali@gmail.com')->first();

        $this->assertNotNull($user);
        $this->assertSame('ali@gmail.com', $user->email);
        $this->assertSame('ali', $user->name);
        $this->assertTrue($user->hasRole(Role::Admin));
        $this->assertCount(1, $user->roles);
    }

    public function test_keeps_existing_roles(): void
    {
        $user = User::factory()->withRoles(Role::Bendahara)->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@gmail.com',
        ]);

        $this->artisan('mbp:admin', ['email' => 'Budi@Gmail.com'])
            ->expectsOutput('Admin diberikan ke budi@gmail.com.')
            ->assertExitCode(0);

        $this->assertSame(1, User::query()->count());

        $user->refresh();

        $this->assertSame('Budi Santoso', $user->name);
        $this->assertTrue($user->hasRole(Role::Admin));
        $this->assertTrue($user->hasRole(Role::Bendahara));
        $this->assertCount(2, $user->roles);
    }

    public function test_invalid_email_fails(): void
    {
        $this->artisan('mbp:admin', ['email' => 'bukan-email'])
            ->expectsOutputToContain('tidak valid')
            ->doesntExpectOutputToContain('Admin diberikan ke')
            ->assertExitCode(1);

        $this->artisan('mbp:admin', ['email' => 'a@b'])
            ->expectsOutputToContain('tidak valid')
            ->doesntExpectOutputToContain('Admin diberikan ke')
            ->assertExitCode(1);

        $this->assertSame(0, User::query()->count());
    }

    public function test_running_twice_is_idempotent(): void
    {
        $this->artisan('mbp:admin', ['email' => 'admin@masjid.or.id'])
            ->expectsOutput('Admin diberikan ke admin@masjid.or.id.')
            ->assertExitCode(0);

        $this->artisan('mbp:admin', ['email' => 'ADMIN@MASJID.OR.ID'])
            ->expectsOutput('Admin diberikan ke admin@masjid.or.id.')
            ->assertExitCode(0);

        $this->assertSame(1, User::query()->count());

        $user = User::query()->where('email', 'admin@masjid.or.id')->firstOrFail();

        $this->assertTrue($user->hasRole(Role::Admin));
        $this->assertCount(1, $user->roles);
    }
}
