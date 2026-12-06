<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Karya extends Model
{
    use HasFactory;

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
}
