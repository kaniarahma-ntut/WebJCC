<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;

class Karya extends Model
{
    use HasFactory, SoftDeletes;

    /** Batas galeri: gambar per karya (video maksimal 1 lewat link_video). */
    public const MAX_GAMBAR = 5;

    /** Batas panjang deskripsi karya. */
    public const MAX_DESKRIPSI = 1000;

    /** Pola link video yang didukung, dipakai untuk validasi dan embed. */
    public const VIDEO_PATTERNS = [
        'youtube' => [
            '~^https?://(?:www\.|m\.)?youtube\.com/watch\?(?:.*&)?v=([A-Za-z0-9_-]{11})~',
            '~^https?://(?:www\.)?youtu\.be/([A-Za-z0-9_-]{11})~',
            '~^https?://(?:www\.)?youtube\.com/(?:shorts|embed|live)/([A-Za-z0-9_-]{11})~',
        ],
        'drive' => [
            '~^https://drive\.google\.com/file/d/([A-Za-z0-9_-]+)~',
        ],
    ];

    protected $table = 'karya';

    protected $primaryKey = 'id_karya';

    protected $fillable = [
        'user_id_user',
        'judul_karya',
        'deskripsi_karya',
        'foto_karya',
        'link_video',
        'views_count',
    ];

    protected $casts = [
        'user_id_user' => 'integer',
        'views_count'  => 'integer',
    ];

    // Kreator pemilik karya.
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id_user', 'id_user');
    }

    // Alias lama dari user(), dipertahankan agar kode lama tetap jalan.
    public function sender()
    {
        return $this->user();
    }

    /** Galeri gambar, urut sesuai tampilan slideshow (pertama = cover). */
    public function media()
    {
        return $this->hasMany(KaryaMedia::class, 'karya_id_karya', 'id_karya')->orderBy('urutan')->orderBy('id_media');
    }

    public function views()
    {
        return $this->hasMany(KaryaView::class, 'karya_id_karya', 'id_karya');
    }

    /** Samakan foto_karya dengan gambar pertama di galeri. */
    public function syncCover(): void
    {
        $this->forceFill(['foto_karya' => $this->media()->value('path')])->save();
    }

    public function coverUrl(): string
    {
        return $this->foto_karya
            ? asset('storage/' . $this->foto_karya)
            : 'https://images.unsplash.com/photo-1497366216548-37526070297c?q=80&w=800&auto=format&fit=crop';
    }

    /**
     * Data embed video atau null bila tidak ada/tidak dikenali.
     *
     * @return array{provider: string, label: string, embed: string, watch: string}|null
     */
    public function video(): ?array
    {
        return self::parseVideo($this->link_video);
    }

    public static function parseVideo(?string $url): ?array
    {
        if (! $url) {
            return null;
        }

        foreach (self::VIDEO_PATTERNS as $provider => $patterns) {
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $url, $m)) {
                    $id = $m[1];

                    return $provider === 'youtube'
                        ? [
                            'provider' => 'youtube',
                            'label' => 'YouTube',
                            'embed' => "https://www.youtube-nocookie.com/embed/{$id}?rel=0",
                            'watch' => "https://www.youtube.com/watch?v={$id}",
                        ]
                        : [
                            'provider' => 'drive',
                            'label' => 'Google Drive',
                            'embed' => "https://drive.google.com/file/d/{$id}/preview",
                            'watch' => "https://drive.google.com/file/d/{$id}/view",
                        ];
                }
            }
        }

        return null;
    }
}
