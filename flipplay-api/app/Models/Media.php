<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Media extends Model
{
    use HasFactory;

    // Eksplisit, karena pluralisasi otomatis untuk kata "media" bisa membingungkan
    protected $table = 'media';

    protected $fillable = ['title', 'type', 'genre', 'release_year', 'description', 'thumbnail_path'];

    protected $casts = [
        'release_year' => 'integer',
    ];

    /** Pengguna yang memasukkan media ini ke koleksinya (many-to-many). */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'media_user')->withTimestamps();
    }

    /** Query scope: filter judul (dipakai di endpoint index). */
    public function scopeSearch($query, ?string $keyword)
    {
        return $keyword
            ? $query->where('title', 'like', '%' . $keyword . '%')
            : $query;
    }
}
