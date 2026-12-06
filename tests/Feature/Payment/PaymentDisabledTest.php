<?php

namespace Tests\Feature\Payment;

use App\Mail\ReservasiDisetujuiMail;
use App\Models\PeminjamanRuang;
use App\Models\Ruangan;
use App\Models\User;
use App\Services\Midtrans\SnapClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PaymentDisabledTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config([
            'payment.enabled' => false,
            'payment.free_label' => 'Gratis s.d. Desember 2027',
        ]);
        Mail::fake();
    }

    public function test_pay_endpoint_is_rejected_with_403(): void
    {
        $this->mock(SnapClient::class)->shouldNotReceive('getSnapToken');
        $booking = PeminjamanRuang::factory()->approvedAwaitingPayment()->create();

        $this->actingAs($booking->user)
            ->postJson(route('peminjaman.pay', $booking->id_peminjaman_ruangan))
            ->assertStatus(403)
            ->assertJsonStructure(['error']);
    }

    public function test_midtrans_callback_is_rejected_with_503(): void
    {
        $booking = PeminjamanRuang::factory()->approvedAwaitingPayment()->create();

        $this->postJson(route('midtrans.callback'), [
            'order_id' => 'JCC-' . $booking->id_peminjaman_ruangan . '-1',
            'transaction_status' => 'settlement',
        ])->assertStatus(503);

        $this->assertSame('pending', $booking->fresh()->status_pembayaran);
    }

    public function test_approve_confirms_immediately_without_payment_deadline(): void
    {
        $booking = PeminjamanRuang::factory()->create();

        $this->actingAs(User::factory()->adminJcc()->create())
            ->post(route('admin.peminjaman.approve', $booking->id_peminjaman_ruangan), [
                'status_peminjaman' => 'approved',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $booking->refresh();
        $this->assertSame('approved', $booking->status_peminjaman);
        $this->assertSame('waived', $booking->status_pembayaran);
        $this->assertNull($booking->batas_pembayaran);
    }

    public function test_approve_sends_confirmation_email_once(): void
    {
        $booking = PeminjamanRuang::factory()->create();
        $admin = User::factory()->adminJcc()->create();
        $url = route('admin.peminjaman.approve', $booking->id_peminjaman_ruangan);

        $this->actingAs($admin)->post($url, ['status_peminjaman' => 'approved']);
        $this->actingAs($admin)->post($url, ['status_peminjaman' => 'approved', 'catatan_admin' => 'Diperbarui']);

        Mail::assertSent(ReservasiDisetujuiMail::class, 1);
        Mail::assertSent(ReservasiDisetujuiMail::class, fn ($mail) => $mail->hasTo($booking->user->email)
            && $mail->booking->is($booking));
    }

    public function test_approve_still_succeeds_when_email_fails(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('Resend down'));
        $booking = PeminjamanRuang::factory()->create();

        $this->actingAs(User::factory()->adminJcc()->create())
            ->post(route('admin.peminjaman.approve', $booking->id_peminjaman_ruangan), [
                'status_peminjaman' => 'approved',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', fn ($msg) => str_contains($msg, 'gagal dikirim'));

        $this->assertSame('waived', $booking->fresh()->status_pembayaran);
    }

    public function test_declining_does_not_waive_or_send_email(): void
    {
        $booking = PeminjamanRuang::factory()->create();

        $this->actingAs(User::factory()->adminJcc()->create())
            ->post(route('admin.peminjaman.approve', $booking->id_peminjaman_ruangan), [
                'status_peminjaman' => 'declined',
            ]);

        $this->assertSame('pending', $booking->fresh()->status_pembayaran);
        Mail::assertNothingSent();
    }

    public function test_already_paid_booking_stays_completed_on_approve(): void
    {
        $booking = PeminjamanRuang::factory()->create([
            'status_peminjaman' => 'approved',
            'status_pembayaran' => 'completed',
        ]);

        $this->actingAs(User::factory()->adminJcc()->create())
            ->post(route('admin.peminjaman.approve', $booking->id_peminjaman_ruangan), [
                'status_peminjaman' => 'approved',
            ]);

        $this->assertSame('completed', $booking->fresh()->status_pembayaran);
        Mail::assertNothingSent();
    }

    public function test_booking_detail_shows_struck_price_with_label_and_no_pay_button(): void
    {
        $booking = PeminjamanRuang::factory()->create([
            'status_peminjaman' => 'approved',
            'status_pembayaran' => 'waived',
        ]);

        $this->actingAs($booking->user)
            ->get(route('riwayat-booking.detail', $booking->id_peminjaman_ruangan))
            ->assertOk()
            ->assertSee('data-harga-gratis', false)
            ->assertSee('line-through', false)
            ->assertSee('Gratis s.d. Desember 2027')
            ->assertDontSee('id="pay-button"', false)
            ->assertDontSee('snap.js', false);
    }

    public function test_room_listing_shows_free_label(): void
    {
        Ruangan::factory()->create(['tarif_sewa_ruangan' => 250000]);

        $this->actingAs(User::factory()->create())
            ->get(route('jelajahi'))
            ->assertOk()
            ->assertSee('Rp 250.000')
            ->assertSee('data-harga-gratis', false)
            ->assertSee('Gratis s.d. Desember 2027');
    }

    public function test_dashboard_hides_awaiting_payment_card(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('account_balance_wallet');
    }
}
