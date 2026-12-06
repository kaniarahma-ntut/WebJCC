<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state (sesuai kolom tabel `user`).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama_user' => fake()->name(),
            'username' => Str::lower(Str::random(12)),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'admin_role' => 'none',
            'user_role' => 'user',
            'verification_status' => 'not_requested',
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Email belum diverifikasi.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => ['email_verified_at' => null]);
    }

    /**
     * Admin JCC (menyetujui/menolak pemesanan).
     */
    public function adminJcc(): static
    {
        return $this->state(fn (array $attributes) => ['admin_role' => 'admin_JCC']);
    }

    /**
     * Admin Disporabudpar (mengunggah surat peminjaman).
     */
    public function adminDispora(): static
    {
        return $this->state(fn (array $attributes) => ['admin_role' => 'admin_Disporabudpar']);
    }
}
