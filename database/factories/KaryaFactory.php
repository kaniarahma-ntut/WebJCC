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

    /** Cover (foto_karya) juga dicatat sebagai gambar pertama di galeri. */
    public function configure(): static
    {
        return $this->afterCreating(function (Karya $karya) {
            if ($karya->foto_karya && ! $karya->media()->exists()) {
                $karya->media()->create(['path' => $karya->foto_karya, 'urutan' => 0]);
            }
        });
    }

    /** Tambah gambar galeri sehingga totalnya $jumlah (termasuk cover). */
    public function withImages(int $jumlah): static
    {
        return $this->afterCreating(function (Karya $karya) use ($jumlah) {
            for ($i = $karya->media()->count(); $i < $jumlah; $i++) {
                $karya->media()->create(['path' => "karya/gambar/galeri-{$i}.jpg", 'urutan' => $i]);
            }
        });
    }
}
