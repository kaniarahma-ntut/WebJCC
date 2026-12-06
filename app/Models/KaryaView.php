<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KaryaView extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'karya_views';

    protected $fillable = ['karya_id_karya', 'visitor_hash', 'viewed_on'];

    protected $casts = ['viewed_on' => 'date'];

    public function karya()
    {
        return $this->belongsTo(Karya::class, 'karya_id_karya', 'id_karya');
    }
}
