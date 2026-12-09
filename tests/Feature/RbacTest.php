<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\PeminjamanRuang;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
    }

    public static function nonJccRoles(): array
    {
        return [
            'user biasa' => [['user_role' => 'user']],
            'kreator terverifikasi' => [['user_role' => 'komunitas', 'verification_status' => 'verified']],
            'admin Disporabudpar' => [['admin_role' => 'admin_Disporabudpar']],
        ];
    }

    /** Semua route khusus Admin JCC: [method, nama route, butuh id?]. */
    private function jccOnlyRoutes(): array
    {
        $ruang = Ruangan::factory()->create()->id_ruangan;
        $barang = Barang::create(['nama_barang' => 'Kursi', 'jenis_barang' => 'Furnitur', 'harga_sewa' => 0])->id_barang;
        $user = User::factory()->create()->id_user;

        return [
            ['get', route('ruangan.index')],
            ['get', route('ruangan.create')],
            ['post', route('ruangan.store')],
            ['get', route('ruangan.edit', $ruang)],
            ['put', route('ruangan.update', $ruang)],
            ['delete', route('ruangan.destroy', $ruang)],
            ['get', route('barang.index')],
            ['get', route('barang.create')],
            ['post', route('barang.store')],
            ['get', route('barang.edit', $barang)],
            ['put', route('barang.update', $barang)],
            ['delete', route('barang.destroy', $barang)],
            ['get', route('manajemen-pengguna')],
            ['get', route('manajemen-pengguna.create')],
            ['post', route('manajemen-pengguna.store')],
            ['get', route('manajemen-pengguna.edit', $user)],
            ['put', route('manajemen-pengguna.update', $user)],
            ['delete', route('manajemen-pengguna.destroy', $user)],
            ['get', route('verifikasi-akun.index')],
            ['get', route('verifikasi-akun.show', $user)],
            ['put', route('verifikasi-akun.update', $user)],
        ];
    }

    #[DataProvider('nonJccRoles')]
    public function test_non_jcc_roles_are_forbidden_from_master_data_management(array $attributes): void
    {
        $routes = $this->jccOnlyRoutes();
        $this->actingAs(User::factory()->create($attributes));

        foreach ($routes as [$method, $url]) {
            $this->{$method}($url)->assertForbidden();
        }

        // Tidak ada data yang berubah lewat request langsung.
        $this->assertSame(1, Ruangan::count());
        $this->assertSame(1, Barang::count());
    }

    public function test_guest_is_redirected_to_login(): void
    {
        foreach ($this->jccOnlyRoutes() as [$method, $url]) {
            $this->{$method}($url)->assertRedirect(route('login'));
        }
    }

    public function test_admin_jcc_can_open_all_management_pages(): void
    {
        $ruang = Ruangan::factory()->create();
        $barang = Barang::create(['nama_barang' => 'Kursi', 'jenis_barang' => 'Furnitur', 'harga_sewa' => 0]);
        $user = User::factory()->create(['verification_status' => 'pending']);

        $this->actingAs(User::factory()->adminJcc()->create());

        foreach ([
            route('ruangan.index'), route('ruangan.create'), route('ruangan.edit', $ruang->id_ruangan),
            route('barang.index'), route('barang.create'), route('barang.edit', $barang->id_barang),
            route('manajemen-pengguna'), route('manajemen-pengguna.create'), route('manajemen-pengguna.edit', $user->id_user),
            route('verifikasi-akun.index'), route('verifikasi-akun.show', $user->id_user),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_admin_jcc_can_delete_room(): void
    {
        $ruang = Ruangan::factory()->create();

        $this->actingAs(User::factory()->adminJcc()->create())
            ->delete(route('ruangan.destroy', $ruang->id_ruangan))
            ->assertRedirect(route('ruangan.index'));

        $this->assertSoftDeleted($ruang);
    }

    public function test_dispora_keeps_access_to_booking_approval(): void
    {
        $booking = PeminjamanRuang::factory()->create();

        $this->actingAs(User::factory()->adminDispora()->create())
            ->get(route('admin.peminjaman.show', $booking->id_peminjaman_ruangan))
            ->assertOk();
    }

    public function test_regular_user_can_still_request_verification(): void
    {
        $user = User::factory()->create(['user_role' => 'komunitas', 'verification_status' => 'not_requested', 'website' => 'https://portofolio.example']);

        $this->actingAs($user)->post(route('verification.request'))->assertRedirect();

        $this->assertSame('pending', $user->fresh()->verification_status);
    }

    public function test_admin_cannot_delete_own_account_from_user_management(): void
    {
        $admin = User::factory()->adminJcc()->create();

        $this->actingAs($admin)
            ->followingRedirects()
            ->delete(route('manajemen-pengguna.destroy', $admin->id_user))
            ->assertSee('Anda tidak dapat menghapus akun Anda sendiri.');

        $this->assertNotSoftDeleted($admin);
    }

    // ------------------------------------------- AKSES ADMIN SAAT TAMBAH PENGGUNA

    private function penggunaBaru(array $overrides = []): array
    {
        return array_merge([
            'nama_user' => 'Pengguna Baru',
            'username' => 'penggunabaru',
            'email' => 'baru@example.com',
            'user_role' => 'user',
            'password' => 'rahasia123',
        ], $overrides);
    }

    public function test_create_user_form_shows_admin_role_field(): void
    {
        $admin = User::factory()->adminJcc()->create();

        $this->actingAs($admin)
            ->get(route('manajemen-pengguna.create'))
            ->assertOk()
            ->assertSee('name="admin_role"', false)
            ->assertSee('Admin Disporabudpar (Review & Upload)', false);
    }

    public function test_admin_jcc_can_create_admin_user(): void
    {
        $admin = User::factory()->adminJcc()->create();

        $this->actingAs($admin)
            ->post(route('manajemen-pengguna.store'), $this->penggunaBaru(['admin_role' => 'admin_Disporabudpar']))
            ->assertRedirect('/dashboard/manajemen-pengguna');

        $this->assertSame('admin_Disporabudpar', User::where('username', 'penggunabaru')->value('admin_role'));
    }

    public function test_user_created_without_admin_role_defaults_to_non_admin(): void
    {
        $admin = User::factory()->adminJcc()->create();

        $this->actingAs($admin)
            ->post(route('manajemen-pengguna.store'), $this->penggunaBaru())
            ->assertSessionHasNoErrors()
            ->assertRedirect('/dashboard/manajemen-pengguna');

        $this->assertSame('none', User::where('username', 'penggunabaru')->value('admin_role'));
    }

    public function test_admin_role_field_is_locked_when_editing_own_account(): void
    {
        $admin = User::factory()->adminJcc()->create();
        $lain = User::factory()->create();

        $this->actingAs($admin)->get(route('manajemen-pengguna.edit', $admin->id_user))
            ->assertSee('Anda tidak dapat mengubah akses admin akun Anda sendiri.');

        $this->actingAs($admin)->get(route('manajemen-pengguna.edit', $lain->id_user))
            ->assertDontSee('Anda tidak dapat mengubah akses admin akun Anda sendiri.');
    }

    // ------------------------------------------- USER HANYA LEWAT ALUR BOOKING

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

    public function test_inactive_room_cannot_be_booked_by_direct_post(): void
    {
        $ruang = Ruangan::factory()->create(['is_active' => false]);

        $this->actingAs(User::factory()->create())
            ->post(route('peminjaman.store'), $this->bookingPayload(['ruangan_id_ruangan' => $ruang->id_ruangan]))
            ->assertSessionHasErrors('ruangan_id_ruangan');

        $this->assertSame(0, PeminjamanRuang::count());
    }

    public function test_inactive_item_cannot_be_borrowed_by_direct_post(): void
    {
        $barang = Barang::create(['nama_barang' => 'Kamera', 'jenis_barang' => 'Elektronik', 'harga_sewa' => 0, 'is_active' => false]);

        $this->actingAs(User::factory()->create())
            ->post(route('peminjaman.store'), $this->bookingPayload([
                'ruangan_id_ruangan' => Ruangan::factory()->create()->id_ruangan,
                'barang_ids' => [$barang->id_barang],
            ]))
            ->assertSessionHasErrors('barang_ids.0');
    }

    public function test_active_room_booking_still_works(): void
    {
        $ruang = Ruangan::factory()->create(['is_active' => true]);

        $this->actingAs(User::factory()->create())
            ->post(route('peminjaman.store'), $this->bookingPayload(['ruangan_id_ruangan' => $ruang->id_ruangan]))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, PeminjamanRuang::count());
    }
}
