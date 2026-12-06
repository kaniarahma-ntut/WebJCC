<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Notifikasi in-app (lonceng di dasbor). Disimpan di tabel `notifications`.
 * Isi pesan dibuat di App\Support\Notifikasi agar semua teks ada di satu tempat.
 */
class JccNotification extends Notification
{
    /**
     * @param  string  $tone  merah | amber | emerald | charcoal
     */
    public function __construct(
        public string $title,
        public string $body,
        public string $icon = 'notifications',
        public string $tone = 'merah',
        public ?string $url = null,
        public ?string $kind = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'body'  => $this->body,
            'icon'  => $this->icon,
            'tone'  => $this->tone,
            'url'   => $this->url,
            'kind'  => $this->kind,
        ];
    }
}
