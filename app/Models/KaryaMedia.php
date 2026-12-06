<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KaryaMedia extends Model
{
    protected $table = 'karya_media';

    protected $primaryKey = 'id_media';

    protected $fillable = ['karya_id_karya', 'path', 'urutan'];

    protected $casts = ['urutan' => 'integer'];

    public function karya()
    {
        return $this->belongsTo(Karya::class, 'karya_id_karya', 'id_karya');
    }

    public function url(): string
    {
        return asset('storage/' . $this->path);
    }
}
