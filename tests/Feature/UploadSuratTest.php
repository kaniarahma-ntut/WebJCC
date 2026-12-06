<?php

namespace Tests\Feature;

use App\Models\PeminjamanRuang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UploadSuratTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
    }

    private function upload(PeminjamanRuang $booking)
    {
        return $this->actingAs(User::factory()->adminDispora()->create())
            ->from(route('admin.peminjaman.show', $booking->id_peminjaman_ruangan))
            ->post(route('admin.peminjaman.uploadSurat', $booking->id_peminjaman_ruangan), [
                'surat_peminjaman' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
            ]);
    }

    public static function allowedPaymentStatuses(): array
    {
        return [
            'lunas' => ['completed'],
            'dibebaskan (gratis)' => ['waived'],
        ];
    }

    #[DataProvider('allowedPaymentStatuses')]
    public function test_upload_allowed_when_approved_and_settled(string $statusPembayaran): void
    {
        $booking = PeminjamanRuang::factory()->create([
            'status_peminjaman' => 'approved',
            'status_pembayaran' => $statusPembayaran,
        ]);

        $this->upload($booking)->assertRedirect()->assertSessionHasNoErrors();

        $path = $booking->fresh()->surat_peminjaman;
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
    }

    public static function blockedStates(): array
    {
        return [
            'approved, belum bayar' => ['approved', 'pending'],
            'approved, bayar gagal' => ['approved', 'failed'],
            'masih pending' => ['pending', 'pending'],
            'ditolak' => ['declined', 'pending'],
        ];
    }

    #[DataProvider('blockedStates')]
    public function test_upload_rejected_on_server_when_not_settled(string $statusPeminjaman, string $statusPembayaran): void
    {
        $booking = PeminjamanRuang::factory()->create([
            'status_peminjaman' => $statusPeminjaman,
            'status_pembayaran' => $statusPembayaran,
        ]);

        $this->upload($booking)
            ->assertRedirect(route('admin.peminjaman.show', $booking->id_peminjaman_ruangan))
            ->assertSessionHasErrors('surat_peminjaman');

        $this->assertNull($booking->fresh()->surat_peminjaman);
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }
}
