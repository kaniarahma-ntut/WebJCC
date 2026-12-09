<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfilPasswordTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function gantiPassword(User $user, array $data)
    {
        return $this->actingAs($user)
            ->from(route('profil'))
            ->put(route('profil.password'), $data);
    }

    public function test_password_can_be_changed_with_correct_current_password(): void
    {
        $user = User::factory()->create();

        $this->gantiPassword($user, [
            'password_sekarang' => 'password',
            'password_baru' => 'rahasiaBaru123',
            'password_baru_confirmation' => 'rahasiaBaru123',
        ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profil').'#keamanan')
            ->assertSessionHas('password_success');

        $this->assertTrue(Hash::check('rahasiaBaru123', $user->fresh()->password));
    }

    public function test_success_message_is_shown_on_profile_page(): void
    {
        $user = User::factory()->create();

        $this->gantiPassword($user, [
            'password_sekarang' => 'password',
            'password_baru' => 'rahasiaBaru123',
            'password_baru_confirmation' => 'rahasiaBaru123',
        ]);

        $this->actingAs($user->fresh())
            ->withSession(['password_success' => 'Password berhasil diperbarui.'])
            ->get(route('profil'))
            ->assertSee('Password berhasil diperbarui.');
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->gantiPassword($user, [
            'password_sekarang' => 'salah-total',
            'password_baru' => 'rahasiaBaru123',
            'password_baru_confirmation' => 'rahasiaBaru123',
        ])
            ->assertRedirect(route('profil'))
            ->assertSessionHasErrorsIn('password', ['password_sekarang']);

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_confirmation_must_match(): void
    {
        $user = User::factory()->create();

        $this->gantiPassword($user, [
            'password_sekarang' => 'password',
            'password_baru' => 'rahasiaBaru123',
            'password_baru_confirmation' => 'beda12345',
        ])->assertSessionHasErrorsIn('password', ['password_baru']);

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_new_password_must_be_at_least_8_chars_and_different(): void
    {
        $user = User::factory()->create();

        $this->gantiPassword($user, [
            'password_sekarang' => 'password',
            'password_baru' => 'pendek',
            'password_baru_confirmation' => 'pendek',
        ])->assertSessionHasErrorsIn('password', ['password_baru']);

        $this->gantiPassword($user, [
            'password_sekarang' => 'password',
            'password_baru' => 'password',
            'password_baru_confirmation' => 'password',
        ])->assertSessionHasErrorsIn('password', ['password_baru']);
    }

    public function test_password_errors_are_shown_in_security_card_not_profile_card(): void
    {
        $user = User::factory()->create();

        $this->followingRedirects()
            ->gantiPassword($user, [
                'password_sekarang' => 'salah-total',
                'password_baru' => 'rahasiaBaru123',
                'password_baru_confirmation' => 'rahasiaBaru123',
            ])
            ->assertSee('Password lama yang kamu masukkan salah.');
    }

    public function test_updating_profile_info_does_not_touch_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('profil.update'), [
            'nama_user' => 'Nama Baru',
            'username' => $user->username,
            'email' => $user->email,
        ])->assertSessionHasNoErrors();

        $this->assertSame('Nama Baru', $user->fresh()->nama_user);
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_guest_cannot_change_password(): void
    {
        $this->put(route('profil.password'), [])->assertRedirect(route('login'));
    }
}
