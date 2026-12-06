<?php

namespace Tests\Feature;

use App\Models\PeminjamanRuang;
use App\Models\Ruangan;
use App\Models\User;
use App\Notifications\JccNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NotifikasiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
        Mail::fake();
    }

    private function notifTitles(User $user): array
    {
        return $user->fresh()->notifications->pluck('data.title')->all();
    }

    // ------------------------------------------------------------ BOOKING

    public function test_new_booking_notifies_both_admin_roles_but_not_regular_users(): void
    {
        $jcc = User::factory()->adminJcc()->create();
        $dispora = User::factory()->adminDispora()->create();
        $other = User::factory()->create();
        $ruang = Ruangan::factory()->create(['nama_ruangan' => 'Studio Musik']);

        $this->actingAs(User::factory()->create(['nama_user' => 'Sari']))->post(route('peminjaman.store'), [
            'ruangan_id_ruangan' => $ruang->id_ruangan,
            'tanggal' => now()->addDays(10)->format('Y-m-d'),
            'nama_event' => 'Latihan Band',
            'status_event' => 'private',
            'kapasitas' => 10,
            'noHP_CP' => '081234567890',
            'file_pendukung' => UploadedFile::fake()->create('proposal.pdf', 50, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $booking = PeminjamanRuang::sole();

        foreach ([$jcc, $dispora] as $admin) {
            $notif = $admin->fresh()->notifications->sole();
            $this->assertSame('Booking baru masuk', $notif->data['title']);
            $this->assertStringContainsString('Studio Musik', $notif->data['body']);
            $this->assertStringContainsString('Sari', $notif->data['body']);
            $this->assertSame(route('admin.peminjaman.show', $booking->id_peminjaman_ruangan), $notif->data['url']);
        }
        $this->assertCount(0, $other->fresh()->notifications);
    }

    public function test_approve_notifies_borrower_once(): void
    {
        config(['payment.enabled' => false]);
        $booking = PeminjamanRuang::factory()->create();
        $admin = User::factory()->adminJcc()->create();

        $this->actingAs($admin)->post(route('admin.peminjaman.approve', $booking->id_peminjaman_ruangan), ['status_peminjaman' => 'approved']);
        $this->actingAs($admin)->post(route('admin.peminjaman.approve', $booking->id_peminjaman_ruangan), ['status_peminjaman' => 'approved']);

        $this->assertSame(['Booking disetujui'], $this->notifTitles($booking->user));
    }

    public function test_approve_in_paid_mode_mentions_payment(): void
    {
        config(['payment.enabled' => true]);
        $booking = PeminjamanRuang::factory()->create();

        $this->actingAs(User::factory()->adminJcc()->create())
            ->post(route('admin.peminjaman.approve', $booking->id_peminjaman_ruangan), ['status_peminjaman' => 'approved']);

        $notif = $booking->user->fresh()->notifications->sole();
        $this->assertSame('Booking disetujui, menunggu pembayaran', $notif->data['title']);
        $this->assertStringContainsString('Selesaikan pembayaran sebelum', $notif->data['body']);
    }

    public function test_decline_notifies_borrower_with_note(): void
    {
        $booking = PeminjamanRuang::factory()->create();

        $this->actingAs(User::factory()->adminDispora()->create())
            ->post(route('admin.peminjaman.decline', $booking->id_peminjaman_ruangan), ['catatan_admin' => 'Jadwal bentrok']);

        $notif = $booking->user->fresh()->notifications->sole();
        $this->assertSame('Booking ditolak', $notif->data['title']);
        $this->assertStringContainsString('Jadwal bentrok', $notif->data['body']);
    }

    public function test_surat_upload_notifies_borrower(): void
    {
        $booking = PeminjamanRuang::factory()->create(['status_peminjaman' => 'approved', 'status_pembayaran' => 'waived']);

        $this->actingAs(User::factory()->adminJcc()->create())
            ->post(route('admin.peminjaman.uploadSurat', $booking->id_peminjaman_ruangan), [
                'surat_peminjaman' => UploadedFile::fake()->create('surat.pdf', 50, 'application/pdf'),
            ]);

        $this->assertSame(['Surat peminjaman tersedia'], $this->notifTitles($booking->user));
    }

    public function test_midtrans_settlement_notifies_borrower_and_admins_only_once(): void
    {
        config(['payment.enabled' => true, 'services.midtrans.server_key' => 'kunci-uji']);
        $admin = User::factory()->adminJcc()->create();
        $booking = PeminjamanRuang::factory()->approvedAwaitingPayment()->create();

        $payload = [
            'order_id' => 'JCC-' . $booking->id_peminjaman_ruangan . '-123',
            'status_code' => '200',
            'gross_amount' => '150000.00',
            'transaction_status' => 'settlement',
        ];
        $payload['signature_key'] = hash('sha512', $payload['order_id'] . $payload['status_code'] . $payload['gross_amount'] . 'kunci-uji');

        $this->postJson(route('midtrans.callback'), $payload)->assertOk();
        $this->postJson(route('midtrans.callback'), $payload)->assertOk(); // callback ulang

        $this->assertSame(['Pembayaran berhasil'], $this->notifTitles($booking->user));
        $this->assertSame(['Pembayaran diterima'], $this->notifTitles($admin));
    }

    // --------------------------------------------------------- VERIFIKASI

    public function test_verification_request_notifies_admin_jcc_only(): void
    {
        $jcc = User::factory()->adminJcc()->create();
        $dispora = User::factory()->adminDispora()->create();
        $kreator = User::factory()->create(['user_role' => 'tenant', 'verification_status' => 'not_requested', 'website' => 'https://contoh.id']);

        $this->actingAs($kreator)->post(route('verification.request'));

        $this->assertSame(['Pengajuan verifikasi kreator'], $this->notifTitles($jcc));
        $this->assertSame([], $this->notifTitles($dispora));
    }

    public function test_verification_decision_notifies_creator(): void
    {
        $kreator = User::factory()->create(['user_role' => 'talent', 'verification_status' => 'pending']);

        $this->actingAs(User::factory()->adminJcc()->create())
            ->put(route('verifikasi-akun.update', $kreator->id_user), ['verification_status' => 'verified']);

        $this->assertSame(['Akun kamu terverifikasi'], $this->notifTitles($kreator));
    }

    // ------------------------------------------------------------ UI / BACA

    public function test_bell_shows_unread_count_and_items(): void
    {
        $user = User::factory()->create();
        $user->notify(new JccNotification('Booking disetujui', 'Aula · 10 Des 2026.', url: '/dashboard'));

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="notif-count"', false)
            ->assertSee('Booking disetujui')
            ->assertDontSee('Poin reward bertambah'); // teks dummy lama
    }

    public function test_bell_without_notifications_shows_empty_state(): void
    {
        $this->actingAs(User::factory()->create())->get(route('dashboard'))
            ->assertSee('Belum ada notifikasi.')
            ->assertDontSee('id="notif-count"', false);
    }

    public function test_opening_notification_marks_it_read_and_redirects(): void
    {
        $user = User::factory()->create();
        $user->notify(new JccNotification('Tes', 'Isi', url: route('riwayat-booking.index')));
        $notif = $user->notifications->sole();

        $this->actingAs($user)->get(route('notifikasi.open', $notif->id))->assertRedirect(route('riwayat-booking.index'));
        $this->assertNotNull($notif->fresh()->read_at);
    }

    public function test_cannot_open_someone_elses_notification(): void
    {
        $owner = User::factory()->create();
        $owner->notify(new JccNotification('Rahasia', 'Isi'));

        $this->actingAs(User::factory()->create())
            ->get(route('notifikasi.open', $owner->notifications->sole()->id))
            ->assertNotFound();
    }

    public function test_external_url_is_not_followed(): void
    {
        $user = User::factory()->create();
        $user->notify(new JccNotification('Tes', 'Isi', url: 'https://situs-jahat.example/phish'));

        $this->actingAs($user)->get(route('notifikasi.open', $user->notifications->sole()->id))
            ->assertRedirect(route('notifikasi.index'));
    }

    public function test_mark_all_as_read_and_index_page(): void
    {
        $user = User::factory()->create();
        $user->notify(new JccNotification('Satu', 'A'));
        $user->notify(new JccNotification('Dua', 'B'));

        $this->actingAs($user)->get(route('notifikasi.index'))->assertOk()->assertSee('Satu')->assertSee('2 notifikasi belum dibaca');
        $this->actingAs($user)->post(route('notifikasi.read-all'))->assertRedirect();

        $this->assertSame(0, $user->fresh()->unreadNotifications()->count());
    }
}
