<?php

namespace Database\Factories;

use App\Models\Karya;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Karya>
 */
class KaryaFactory extends Factory
{
    protected $model = Karya::class;

    public function definition(): array
    {
        return [
            'user_id_user' => User::factory()->state([
                'user_role' => 'komunitas',
                'verification_status' => 'verified',
            ]),
            'judul_karya' => fake()->sentence(3),
            'deskripsi_karya' => fake()->paragraph(),
            'foto_karya' => 'karya/gambar/contoh.jpg',
            'link_video' => null,
            'views_count' => 0,
        ];
    }
}
