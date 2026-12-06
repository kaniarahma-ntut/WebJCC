<?php

namespace Database\Factories;

use App\Models\PeminjamanRuang;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PeminjamanRuang>
 */
class PeminjamanRuangFactory extends Factory
{
    protected $model = PeminjamanRuang::class;

    public function definition(): array
    {
        $date = now()->addDays(fake()->numberBetween(7, 60))->startOfDay();

        return [
            'nama_event' => fake()->sentence(3),
            'status_event' => 'public',
            'link' => null,
            'kapasitas' => 20,
            'noHP_CP' => '081234567890',
            'start_time' => $date->copy()->setTime(9, 0),
            'end_time' => $date->copy()->setTime(22, 0),
            'status_peminjaman' => 'pending',
            'status_pembayaran' => 'pending',
            'total_harga' => 150000,
            'user_id_user' => User::factory(),
            'ruangan_id_ruangan' => Ruangan::factory(),
        ];
    }

    /**
     * Sudah disetujui admin, menunggu pembayaran (mode berbayar).
     */
    public function approvedAwaitingPayment(): static
    {
        return $this->state(fn (array $attributes) => [
            'status_peminjaman' => 'approved',
            'status_pembayaran' => 'pending',
            'batas_pembayaran' => now()->addHours(6),
        ]);
    }
}
