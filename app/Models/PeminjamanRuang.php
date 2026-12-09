<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;

class PeminjamanRuang extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'peminjaman_ruang';
    protected $primaryKey = 'id_peminjaman_ruangan';

    protected $fillable = [
        'nama_event',
        'status_event',
        'link',
        'poster_event',
        'deskripsi_event',
        'kapasitas',
        'noHP_CP',
        'start_time',
        'end_time',
        'status_peminjaman',
        'status_pembayaran',
        'catatan_admin',
        'surat_peminjaman',  
        'file_pendukung',  
        'total_harga',
        'user_id_user',
        'ruangan_id_ruangan',
        'batas_pembayaran',
        'snap_token',
    ];

    protected $casts = [
        'kapasitas'  => 'integer',
        'start_time' => 'datetime',
        'end_time'   => 'datetime',
        'batas_pembayaran' => 'datetime',
    ];

    /** Acara yang tampil di /event: bersifat publik dan sudah disetujui admin. */
    public function scopePublicEvents($query)
    {
        return $query->where('status_event', 'public')->where('status_peminjaman', 'approved');
    }

    public function posterUrl(): ?string
    {
        if ($this->poster_event) {
            return asset('storage/' . $this->poster_event);
        }

        return $this->ruangan?->gambar_ruangan ? asset('storage/' . $this->ruangan->gambar_ruangan) : null;
    }

    /** upcoming | ongoing | past */
    public function eventPhase(): string
    {
        if ($this->end_time && $this->end_time->isPast()) {
            return 'past';
        }

        return $this->start_time && $this->start_time->isPast() ? 'ongoing' : 'upcoming';
    }

    /** Link "Tambah ke Google Calendar" untuk pengunjung. */
    public function googleCalendarUrl(): string
    {
        $fmt = fn ($d) => $d->copy()->utc()->format('Ymd\THis\Z');

        return 'https://calendar.google.com/calendar/render?' . http_build_query([
            'action' => 'TEMPLATE',
            'text' => $this->nama_event,
            'dates' => $fmt($this->start_time) . '/' . $fmt($this->end_time),
            'details' => trim(($this->deskripsi_event ? \Illuminate\Support\Str::limit($this->deskripsi_event, 300) . "

" : '') . route('event.show', $this->id_peminjaman_ruangan)),
            'location' => trim(($this->ruangan->nama_ruangan ?? '') . ', Jember Creative Center', ', '),
        ]);
    }

    // Relasi ke User (Siapa yang meminjam)
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id_user', 'id_user')->withTrashed();
    }

    // Relasi ke Ruangan (Ruang apa yang dipinjam)
    public function ruangan()
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_id_ruangan', 'id_ruangan')->withTrashed();
    }

    // Relasi ke Detail Peminjaman Barang (Barang apa saja yang dipinjam untuk acara ini)
    public function detailPeminjamanBarang()
    {
        return $this->hasMany(DetailPeminjamanBarang::class, 'id_peminjaman_ruangan', 'id_peminjaman_ruangan');
    }
}