<?php

namespace Tests\Feature;

use App\Models\PeminjamanRuang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPeminjamanAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.peminjaman.index'))->assertRedirect(route('login'));
    }

    public function test_regular_user_is_forbidden(): void
    {
        $user = User::factory()->create();
        $booking = PeminjamanRuang::factory()->create();

        $this->actingAs($user)->get(route('admin.peminjaman.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.peminjaman.show', $booking->id_peminjaman_ruangan))->assertForbidden();
        $this->actingAs($user)
            ->post(route('admin.peminjaman.approve', $booking->id_peminjaman_ruangan), ['status_peminjaman' => 'approved'])
            ->assertForbidden();

        $this->assertSame('pending', $booking->fresh()->status_peminjaman);
    }

    public function test_admin_jcc_can_access(): void
    {
        $booking = PeminjamanRuang::factory()->create();
        $admin = User::factory()->adminJcc()->create();

        $this->actingAs($admin)->get(route('admin.peminjaman.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.peminjaman.show', $booking->id_peminjaman_ruangan))->assertOk();
    }

    public function test_admin_dispora_can_access(): void
    {
        $booking = PeminjamanRuang::factory()->create();
        $admin = User::factory()->adminDispora()->create();

        $this->actingAs($admin)->get(route('admin.peminjaman.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.peminjaman.show', $booking->id_peminjaman_ruangan))->assertOk();
    }

    public function test_admin_can_access_after_real_login(): void
    {
        // Login lewat form (session asli), bukan actingAs, untuk memastikan
        // pengecekan admin berjalan setelah session dimulai.
        $admin = User::factory()->adminJcc()->create();

        $this->post(route('login'), ['email' => $admin->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($admin);

        $this->get(route('admin.peminjaman.index'))->assertOk();
    }
}
