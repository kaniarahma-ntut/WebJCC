<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EmailVerificationGateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_unverified_user_is_redirected_to_verification_notice(): void
    {
        $user = User::factory()->unverified()->create();

        foreach (['dashboard', 'riwayat-booking.index', 'profil'] as $route) {
            $this->actingAs($user)->get(route($route))->assertRedirect(route('verification.notice'));
        }
    }

    public function test_verified_user_can_open_dashboard(): void
    {
        $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk();
    }

    public function test_unverified_user_can_request_new_verification_link(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->post(route('verification.send'))
            ->assertSessionHas('status', 'verification-link-sent');

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_verification_email_is_in_indonesian_with_valid_link(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create(['nama_user' => 'Budi']);

        $user->sendEmailVerificationNotification();

        Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $notification) use ($user) {
            $mail = $notification->toMail($user);

            return $mail->subject === 'Verifikasi Alamat Email - Jember Creative Center'
                && $mail->greeting === 'Halo, Budi!'
                && str_contains($mail->actionUrl, '/verify-email/' . $user->getKey() . '/');
        });
    }

    public function test_reset_password_email_is_in_indonesian_and_reset_works(): void
    {
        Notification::fake();
        $user = User::factory()->create(['nama_user' => 'Budi']);

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('status');

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user, &$token) {
            $mail = $notification->toMail($user);
            $token = $notification->token;

            return $mail->subject === 'Reset Kata Sandi - Jember Creative Center'
                && str_contains($mail->actionUrl, '/reset-password/' . $notification->token)
                && str_contains($mail->actionUrl, urlencode($user->email));
        });

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'kata-sandi-baru',
            'password_confirmation' => 'kata-sandi-baru',
        ])->assertSessionHasNoErrors()->assertRedirect(route('login'));

        $this->post(route('login'), ['email' => $user->email, 'password' => 'kata-sandi-baru']);
        $this->assertAuthenticatedAs($user);
    }

    public function test_forgot_password_page_shows_status_after_sending_link(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->from(route('password.request'))
            ->followingRedirects()
            ->post(route('password.email'), ['email' => $user->email])
            ->assertOk()
            ->assertSee('class="status"', false);
    }

    public function test_changing_email_requires_verification_again(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'lama@example.com']);

        $this->actingAs($user)->post(route('profil.update'), [
            'nama_user' => $user->nama_user,
            'username' => $user->username,
            'email' => 'baru@example.com',
        ])->assertRedirect(route('verification.notice'));

        $user->refresh();
        $this->assertSame('baru@example.com', $user->email);
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_updating_profile_without_changing_email_keeps_verification(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('profil.update'), [
            'nama_user' => 'Nama Baru',
            'username' => $user->username,
            'email' => $user->email,
        ])->assertRedirect(route('profil'));

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        Notification::assertNothingSent();
    }
}
