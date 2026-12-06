<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Email verifikasi akun (Breeze / MustVerifyEmail) dalam bahasa Indonesia.
        VerifyEmail::toMailUsing(function (object $notifiable, string $url) {
            return (new MailMessage)
                ->subject('Verifikasi Alamat Email - Jember Creative Center')
                ->greeting('Halo, ' . ($notifiable->nama_user ?? 'Pengguna') . '!')
                ->line('Terima kasih telah mendaftar di Jember Creative Center. Klik tombol di bawah untuk memverifikasi alamat email kamu.')
                ->action('Verifikasi Email', $url)
                ->line('Tautan ini berlaku selama ' . config('auth.verification.expire', 60) . ' menit.')
                ->line('Jika kamu tidak merasa mendaftar, abaikan email ini.')
                ->salutation('Salam, Tim Jember Creative Center');
        });

        // Email tautan reset kata sandi dalam bahasa Indonesia.
        ResetPassword::toMailUsing(function (object $notifiable, string $token) {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            $expire = config('auth.passwords.' . config('auth.defaults.passwords') . '.expire');

            return (new MailMessage)
                ->subject('Reset Kata Sandi - Jember Creative Center')
                ->greeting('Halo, ' . ($notifiable->nama_user ?? 'Pengguna') . '!')
                ->line('Kami menerima permintaan untuk mereset kata sandi akun kamu.')
                ->action('Reset Kata Sandi', $url)
                ->line('Tautan ini berlaku selama ' . $expire . ' menit.')
                ->line('Jika kamu tidak meminta reset kata sandi, abaikan email ini. Kata sandimu tidak akan berubah.')
                ->salutation('Salam, Tim Jember Creative Center');
        });
    }
}
