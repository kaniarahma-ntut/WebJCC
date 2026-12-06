<?php

namespace Database\Factories;

use App\Models\Ruangan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ruangan>
 */
class RuanganFactory extends Factory
{
    protected $model = Ruangan::class;

    public function definition(): array
    {
        return [
            'nama_ruangan' => 'Ruang ' . fake()->unique()->word(),
            'kapasitas_ruangan' => fake()->numberBetween(10, 200),
            'luas_ruangan' => fake()->numberBetween(20, 300),
            'tarif_sewa_ruangan' => 150000,
            'deskripsi_ruangan' => fake()->sentence(),
            'gambar_ruangan' => null,
            'lokasi_ruangan' => 'Lantai ' . fake()->numberBetween(1, 3),
            'is_active' => true,
        ];
    }
}
