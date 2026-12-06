<?php

namespace Tests\Feature;

use App\Models\Karya;
use App\Models\PeminjamanRuang;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['payment.enabled' => true]);
    }

    public static function roles(): array
    {
        return [
            'admin JCC' => [['admin_role' => 'admin_JCC']],
            'admin Disporabudpar' => [['admin_role' => 'admin_Disporabudpar']],
            'user biasa' => [['user_role' => 'user']],
            'kreator terverifikasi' => [['user_role' => 'komunitas', 'verification_status' => 'verified']],
            'kreator belum terverifikasi' => [['user_role' => 'talent', 'verification_status' => 'pending']],
        ];
    }

    #[DataProvider('roles')]
    public function test_dashboard_renders_without_data_and_without_dummy_content(array $attributes): void
    {
        $this->actingAs(User::factory()->create($attributes))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Rafi Ahmad')
            ->assertDontSee('JCC-2026-0047')
            ->assertDontSee('48 anggota')
            ->assertDontSee('INV-0982');
    }

    public function test_admin_sees_oldest_pending_booking_and_real_counts(): void
    {
        $peminjam = User::factory()->create(['nama_user' => 'Budi Peminjam']);
        $ruang = Ruangan::factory()->create(['nama_ruangan' => 'Studio Podcast']);

        $oldest = PeminjamanRuang::factory()->create([
            'user_id_user' => $peminjam->id_user,
            'ruangan_id_ruangan' => $ruang->id_ruangan,
            'nama_event' => 'Rekaman Podcast',
            'created_at' => now()->subDays(2),
        ]);
        PeminjamanRuang::factory()->create(['nama_event' => 'Booking Baru', 'created_at' => now()]);
        PeminjamanRuang::factory()->create(['status_peminjaman' => 'approved', 'nama_event' => 'Acara Disetujui']);

        $response = $this->actingAs(User::factory()->adminJcc()->create())->get(route('dashboard'))->assertOk();

        $response->assertSee('2 booking', false)
            ->assertSee('Studio Podcast')
            ->assertSee('Budi Peminjam')
            ->assertSee(route('admin.peminjaman.show', $oldest->id_peminjaman_ruangan), false)
            ->assertSee('Jadwal 7 Hari ke Depan')
            ->assertSee('Acara Disetujui'); // muncul di Pemesanan Terbaru
    }

    public function test_admin_without_pending_bookings_sees_empty_state(): void
    {
        $this->actingAs(User::factory()->adminJcc()->create())
            ->get(route('dashboard'))
            ->assertSee('Tidak ada booking yang menunggu konfirmasi');
    }

    public function test_admin_jcc_sees_pending_verifications_but_dispora_does_not(): void
    {
        User::factory()->create(['user_role' => 'tenant', 'verification_status' => 'pending', 'nama_user' => 'Tenant Kopi']);

        $this->actingAs(User::factory()->adminJcc()->create())->get(route('dashboard'))
            ->assertSee('Menunggu Verifikasi')
            ->assertSee('Tenant Kopi');

        $this->actingAs(User::factory()->adminDispora()->create())->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Tenant Kopi')
            ->assertSee('Acara Hari Ini');
    }

    public function test_admin_sees_today_schedule(): void
    {
        $ruang = Ruangan::factory()->create(['nama_ruangan' => 'Aula Utama']);
        PeminjamanRuang::factory()->create([
            'ruangan_id_ruangan' => $ruang->id_ruangan,
            'status_peminjaman' => 'approved',
            'status_pembayaran' => 'completed',
            'nama_event' => 'Workshop Hari Ini',
            'start_time' => now()->startOfDay()->setTime(0, 1),
            'end_time' => now()->endOfDay(),
        ]);

        $this->actingAs(User::factory()->adminDispora()->create())->get(route('dashboard'))
            ->assertSee('Pemakaian Ruang Hari Ini')
            ->assertSee('Workshop Hari Ini');
    }

    public function test_member_sees_only_own_bookings_and_next_agenda(): void
    {
        $user = User::factory()->create();
        $ruang = Ruangan::factory()->create(['nama_ruangan' => 'Ruang Kolaborasi A']);

        $next = PeminjamanRuang::factory()->create([
            'user_id_user' => $user->id_user,
            'ruangan_id_ruangan' => $ruang->id_ruangan,
            'status_peminjaman' => 'approved',
            'status_pembayaran' => 'completed',
            'nama_event' => 'Kelas Desain',
            'start_time' => now()->addDays(3)->setTime(9, 0),
            'end_time' => now()->addDays(3)->setTime(12, 0),
        ]);
        PeminjamanRuang::factory()->create(['user_id_user' => $user->id_user, 'nama_event' => 'Masih Pending']);
        PeminjamanRuang::factory()->create(['nama_event' => 'Booking Orang Lain']);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Agenda Terdekat')
            ->assertSee('Ruang Kolaborasi A')
            ->assertSee('Dalam 3 hari')
            ->assertSee(route('riwayat-booking.detail', $next->id_peminjaman_ruangan), false)
            ->assertSee('Masih Pending')
            ->assertSee('Menunggu Konfirmasi')
            ->assertDontSee('Booking Orang Lain');
    }

    public function test_member_without_bookings_gets_call_to_action(): void
    {
        $this->actingAs(User::factory()->create())->get(route('dashboard'))
            ->assertSee('Belum ada agenda mendatang')
            ->assertSee('Kamu belum pernah booking ruangan')
            ->assertSee(route('jelajahi'), false);
    }

    public function test_past_approved_booking_counts_as_completed_not_upcoming(): void
    {
        $user = User::factory()->create();
        PeminjamanRuang::factory()->create([
            'user_id_user' => $user->id_user,
            'status_peminjaman' => 'approved',
            'status_pembayaran' => 'completed',
            'nama_event' => 'Acara Kemarin',
            'start_time' => now()->subDay()->setTime(9, 0),
            'end_time' => now()->subDay()->setTime(12, 0),
        ]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertSee('Belum ada agenda mendatang')
            ->assertSee('dari 1 booking')
            ->assertSee('Selesai');
    }

    public function test_verified_creator_sees_karya_count(): void
    {
        $creator = User::factory()->create(['user_role' => 'komunitas', 'verification_status' => 'verified']);
        Karya::factory()->count(2)->create(['user_id_user' => $creator->id_user]);

        $this->actingAs($creator)->get(route('dashboard'))
            ->assertSee('2 Karya')
            ->assertSee(route('karya.index'), false);
    }

    public function test_unverified_creator_is_prompted_to_verify(): void
    {
        $this->actingAs(User::factory()->create(['user_role' => 'talent', 'verification_status' => 'not_requested']))
            ->get(route('dashboard'))
            ->assertSee('Akun belum diverifikasi')
            ->assertSee('Ajukan Verifikasi');
    }

    #[DataProvider('roles')]
    public function test_dashboard_has_link_back_to_home(array $attributes): void
    {
        $html = $this->actingAs(User::factory()->create($attributes))->get(route('dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('aria-label="Kembali ke Beranda"', $html);
        $this->assertStringContainsString('href="' . route('home') . '"', $html);
    }
}
