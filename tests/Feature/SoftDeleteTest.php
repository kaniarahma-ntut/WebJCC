<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Karya;
use App\Models\PeminjamanRuang;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SoftDeleteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
    }

    private function bookingPayload(array $overrides = []): array
    {
        return array_merge([
            'tanggal' => now()->addDays(10)->format('Y-m-d'),
            'nama_event' => 'Kelas Kreatif',
            'status_event' => 'private',
            'kapasitas' => 20,
            'noHP_CP' => '081234567890',
            'file_pendukung' => UploadedFile::fake()->create('proposal.pdf', 50, 'application/pdf'),
        ], $overrides);
    }

    // ------------------------------------------------------------------- USER

    public function test_deleting_user_is_soft_hides_their_karya_and_keeps_booking_history(): void
    {
        $user = User::factory()->create(['nama_user' => 'Sari Peminjam']);
        $karya = Karya::factory()->create(['user_id_user' => $user->id_user, 'judul_karya' => 'Karya Sari']);
        $booking = PeminjamanRuang::factory()->create(['user_id_user' => $user->id_user]);
        $admin = User::factory()->adminJcc()->create();

        $this->actingAs($admin)->delete(route('manajemen-pengguna.destroy', $user->id_user))->assertRedirect();

        $this->assertSoftDeleted($user);
        $this->assertSoftDeleted($karya);
        $this->assertNotSoftDeleted($booking);

        $this->get('/karya')->assertDontSee('Karya Sari');
        $this->get(route('manajemen-pengguna'))->assertDontSee('Sari Peminjam');

        // Riwayat booking tetap menampilkan nama peminjam yang sudah dihapus.
        $this->get(route('admin.peminjaman.show', $booking->id_peminjaman_ruangan))
            ->assertOk()
            ->assertSee('Sari Peminjam');
    }

    public function test_deleted_user_cannot_log_in(): void
    {
        $user = User::factory()->create();
        $user->delete();

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertGuest();
    }

    public function test_deleted_user_session_is_no_longer_valid(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $user->delete();
        $this->app['auth']->forgetGuards();

        $this->withSession(['login_web_' . sha1(\Illuminate\Auth\SessionGuard::class) => $user->id_user])
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_restoring_user_brings_back_only_karya_deleted_with_them(): void
    {
        $user = User::factory()->create();
        $sudahDihapus = Karya::factory()->create(['user_id_user' => $user->id_user]);
        $sudahDihapus->delete();
        $this->travel(1)->minutes();

        $ikutTerhapus = Karya::factory()->create(['user_id_user' => $user->id_user]);
        $user->delete();
        $this->assertSoftDeleted($ikutTerhapus);

        $user->restore();

        $this->assertNotSoftDeleted($ikutTerhapus);
        $this->assertSoftDeleted($sudahDihapus);
    }

    // ---------------------------------------------------------------- RUANGAN

    public function test_deleting_room_is_soft_keeps_image_and_booking_history(): void
    {
        Storage::disk('public')->put('ruangan/aula.jpg', 'x');
        $ruang = Ruangan::factory()->create(['nama_ruangan' => 'Aula Lama', 'gambar_ruangan' => 'ruangan/aula.jpg']);
        $booking = PeminjamanRuang::factory()->create([
            'ruangan_id_ruangan' => $ruang->id_ruangan,
            'status_peminjaman' => 'approved',
            'start_time' => now()->subDays(3)->setTime(9, 0),
            'end_time' => now()->subDays(3)->setTime(12, 0),
        ]);

        $this->actingAs(User::factory()->adminJcc()->create())
            ->delete(route('ruangan.destroy', $ruang->id_ruangan))
            ->assertRedirect(route('ruangan.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted($ruang);
        Storage::disk('public')->assertExists('ruangan/aula.jpg');
        $this->get('/jelajahi')->assertDontSee('Aula Lama');

        // Peminjam masih bisa melihat riwayatnya lengkap dengan nama ruangan.
        $this->actingAs($booking->user)
            ->get(route('riwayat-booking.detail', $booking->id_peminjaman_ruangan))
            ->assertOk()
            ->assertSee('Aula Lama');
    }

    public function test_room_with_upcoming_active_booking_cannot_be_deleted(): void
    {
        $ruang = Ruangan::factory()->create(['nama_ruangan' => 'Studio Musik']);
        PeminjamanRuang::factory()->create([
            'ruangan_id_ruangan' => $ruang->id_ruangan,
            'status_peminjaman' => 'pending',
            'start_time' => now()->addDays(4)->setTime(9, 0),
            'end_time' => now()->addDays(4)->setTime(12, 0),
        ]);

        $this->actingAs(User::factory()->adminJcc()->create())
            ->followingRedirects()
            ->delete(route('ruangan.destroy', $ruang->id_ruangan))
            ->assertOk()
            ->assertSee('masih punya 1 booking aktif');

        $this->assertNotSoftDeleted($ruang);
    }

    public function test_declined_future_booking_does_not_block_room_deletion(): void
    {
        $ruang = Ruangan::factory()->create();
        PeminjamanRuang::factory()->create([
            'ruangan_id_ruangan' => $ruang->id_ruangan,
            'status_peminjaman' => 'declined',
            'start_time' => now()->addDays(4)->setTime(9, 0),
            'end_time' => now()->addDays(4)->setTime(12, 0),
        ]);

        $this->actingAs(User::factory()->adminJcc()->create())->delete(route('ruangan.destroy', $ruang->id_ruangan));

        $this->assertSoftDeleted($ruang);
    }

    public function test_deleted_room_cannot_be_booked(): void
    {
        $ruang = Ruangan::factory()->create();
        $ruang->delete();

        $this->actingAs(User::factory()->create())
            ->post(route('peminjaman.store'), $this->bookingPayload(['ruangan_id_ruangan' => $ruang->id_ruangan]))
            ->assertSessionHasErrors('ruangan_id_ruangan');

        $this->assertSame(0, PeminjamanRuang::count());
    }

    // ----------------------------------------------------------------- BARANG

    public function test_deleting_item_is_soft_keeps_image_and_rejects_new_bookings(): void
    {
        Storage::disk('public')->put('barang/proyektor.jpg', 'x');
        $barang = Barang::create([
            'nama_barang' => 'Proyektor',
            'jenis_barang' => 'Elektronik',
            'harga_sewa' => 0,
            'gambar_barang' => 'barang/proyektor.jpg',
        ]);

        $this->actingAs(User::factory()->adminJcc()->create())
            ->delete(route('barang.destroy', $barang->id_barang))
            ->assertRedirect(route('barang.index'));

        $this->assertSoftDeleted($barang);
        Storage::disk('public')->assertExists('barang/proyektor.jpg');

        $this->actingAs(User::factory()->create())
            ->post(route('peminjaman.store'), $this->bookingPayload([
                'ruangan_id_ruangan' => Ruangan::factory()->create()->id_ruangan,
                'barang_ids' => [$barang->id_barang],
            ]))
            ->assertSessionHasErrors('barang_ids.0');
    }
}
