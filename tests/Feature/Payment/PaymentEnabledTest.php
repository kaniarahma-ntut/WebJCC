<?php

namespace Tests\Feature\Payment;

use App\Models\PeminjamanRuang;
use App\Models\Ruangan;
use App\Models\User;
use App\Services\Midtrans\SnapClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PaymentEnabledTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER_KEY = 'test-server-key';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config([
            'payment.enabled' => true,
            'services.midtrans.server_key' => self::SERVER_KEY,
        ]);
        Mail::fake();
    }

    private function callbackPayload(PeminjamanRuang $booking, string $status, ?string $signature = null): array
    {
        $orderId = 'JCC-' . $booking->id_peminjaman_ruangan . '-1700000000';
        $statusCode = '200';
        $grossAmount = $booking->total_harga . '.00';

        return [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'transaction_status' => $status,
            'fraud_status' => 'accept',
            'signature_key' => $signature ?? hash('sha512', $orderId . $statusCode . $grossAmount . self::SERVER_KEY),
        ];
    }

    public function test_pay_returns_snap_token(): void
    {
        $booking = PeminjamanRuang::factory()->approvedAwaitingPayment()->create(['total_harga' => 175000]);

        $this->mock(SnapClient::class)
            ->shouldReceive('getSnapToken')
            ->once()
            ->withArgs(fn (array $params) => $params['transaction_details']['gross_amount'] === 175000
                && str_starts_with($params['transaction_details']['order_id'], 'JCC-' . $booking->id_peminjaman_ruangan . '-'))
            ->andReturn('snap-token-123');

        $this->actingAs($booking->user)
            ->postJson(route('peminjaman.pay', $booking->id_peminjaman_ruangan))
            ->assertOk()
            ->assertJson(['snap_token' => 'snap-token-123']);

        $this->assertSame('snap-token-123', $booking->fresh()->snap_token);
    }

    public function test_pay_after_deadline_is_rejected_and_marked_failed(): void
    {
        $this->mock(SnapClient::class)->shouldNotReceive('getSnapToken');
        $booking = PeminjamanRuang::factory()->approvedAwaitingPayment()->create([
            'batas_pembayaran' => now()->subMinute(),
        ]);

        $this->actingAs($booking->user)
            ->postJson(route('peminjaman.pay', $booking->id_peminjaman_ruangan))
            ->assertStatus(403);

        $this->assertSame('failed', $booking->fresh()->status_pembayaran);
    }

    public function test_user_cannot_pay_someone_elses_booking(): void
    {
        $this->mock(SnapClient::class)->shouldNotReceive('getSnapToken');
        $booking = PeminjamanRuang::factory()->approvedAwaitingPayment()->create();

        $this->actingAs(User::factory()->create())
            ->postJson(route('peminjaman.pay', $booking->id_peminjaman_ruangan))
            ->assertNotFound();
    }

    public function test_callback_with_valid_signature_marks_completed(): void
    {
        $booking = PeminjamanRuang::factory()->approvedAwaitingPayment()->create();

        $this->postJson(route('midtrans.callback'), $this->callbackPayload($booking, 'settlement'))
            ->assertOk();

        $this->assertSame('completed', $booking->fresh()->status_pembayaran);
    }

    public function test_callback_expire_marks_failed(): void
    {
        $booking = PeminjamanRuang::factory()->approvedAwaitingPayment()->create();

        $this->postJson(route('midtrans.callback'), $this->callbackPayload($booking, 'expire'))
            ->assertOk();

        $this->assertSame('failed', $booking->fresh()->status_pembayaran);
    }

    public function test_callback_with_invalid_signature_is_rejected(): void
    {
        $booking = PeminjamanRuang::factory()->approvedAwaitingPayment()->create();

        $this->postJson(route('midtrans.callback'), $this->callbackPayload($booking, 'settlement', 'bad-signature'))
            ->assertStatus(403);

        $this->assertSame('pending', $booking->fresh()->status_pembayaran);
    }

    public function test_approve_sets_payment_deadline_and_sends_no_email(): void
    {
        $booking = PeminjamanRuang::factory()->create();

        $this->actingAs(User::factory()->adminJcc()->create())
            ->post(route('admin.peminjaman.approve', $booking->id_peminjaman_ruangan), [
                'status_peminjaman' => 'approved',
            ])
            ->assertRedirect();

        $booking->refresh();
        $this->assertSame('approved', $booking->status_peminjaman);
        $this->assertSame('pending', $booking->status_pembayaran);
        $this->assertNotNull($booking->batas_pembayaran);
        $this->assertTrue($booking->batas_pembayaran->between(now()->addHours(6)->subMinute(), now()->addHours(6)->addMinute()));
        Mail::assertNothingSent();
    }

    public function test_booking_detail_shows_pay_button_and_normal_price(): void
    {
        $booking = PeminjamanRuang::factory()->approvedAwaitingPayment()->create();

        $this->actingAs($booking->user)
            ->get(route('riwayat-booking.detail', $booking->id_peminjaman_ruangan))
            ->assertOk()
            ->assertSee('id="pay-button"', false)
            ->assertSee('snap.js', false)
            ->assertDontSee('data-harga-gratis', false);
    }

    public function test_room_listing_shows_normal_price(): void
    {
        Ruangan::factory()->create(['tarif_sewa_ruangan' => 250000]);

        $this->actingAs(User::factory()->create())
            ->get(route('jelajahi'))
            ->assertOk()
            ->assertSee('Rp 250.000')
            ->assertDontSee('data-harga-gratis', false);
    }

    public function test_dashboard_shows_awaiting_payment_card(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('account_balance_wallet');
    }
}
