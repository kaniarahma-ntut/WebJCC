<?php

namespace Tests\Feature;

use App\Models\PeminjamanRuang;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RiwayatBookingTimelineTest extends TestCase
{
    use RefreshDatabase;

    public static function statuses(): array
    {
        return [
            'pending' => ['pending', 'Sedang Diproses'],
            'approved' => ['approved', 'Selesai'],
            'declined' => ['declined', 'Ditolak'],
        ];
    }

    #[DataProvider('statuses')]
    public function test_timeline_has_three_steps_without_dispora(string $status, string $label): void
    {
        $this->withoutVite();
        $booking = PeminjamanRuang::factory()->create(['status_peminjaman' => $status]);

        $html = $this->actingAs($booking->user)
            ->get(route('riwayat-booking.detail', $booking->id_peminjaman_ruangan))
            ->assertOk()
            ->assertSeeInOrder(['Permintaan Dikirim', 'Validasi Admin JCC', $label, 'Dikonfirmasi'])
            ->assertDontSee('Validasi Dispora')
            ->getContent();

        $timeline = substr($html, strpos($html, '<!-- TIMELINE -->'), strpos($html, '<!-- DETAIL GRID -->') - strpos($html, '<!-- TIMELINE -->'));
        $this->assertSame(3, substr_count($timeline, '<!-- Step '));
    }
}
