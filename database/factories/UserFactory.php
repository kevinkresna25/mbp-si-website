<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\Jamaah;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use WeakMap;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * @var WeakMap<User, true>|null
     */
    private static ?WeakMap $tanpaDataDiri = null;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'remember_token' => Str::random(10),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (User $user): void {
            if (self::$tanpaDataDiri?->offsetExists($user)) {
                self::$tanpaDataDiri->offsetUnset($user);

                return;
            }

            if ($user->jamaah()->exists()) {
                return;
            }

            Jamaah::factory()->create([
                'user_id' => $user->id,
                'nama' => $user->name,
                'email' => $user->email,
            ]);
        });
    }

    public function tanpaDataDiri(): static
    {
        return $this->afterMaking(function (User $user): void {
            self::$tanpaDataDiri ??= new WeakMap;
            self::$tanpaDataDiri[$user] = true;
        });
    }

    public function withRoles(Role ...$roles): static
    {
        return $this->state(fn (array $attributes): array => [
            'roles' => array_values($roles),
        ]);
    }
}
