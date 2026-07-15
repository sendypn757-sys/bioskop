<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Film extends Model
{
    use HasFactory;

    protected $table = 'film';

    protected $fillable = [
        'judul', 'judul_inggris', 'genre', 'durasi_menit',
        'rating_usia', 'bahasa', 'sutradara', 'pemeran_utama',
        'sinopsis', 'poster_url', 'trailer_url',
        'tanggal_rilis', 'tanggal_tayang_akhir', 'status_tayang',
    ];

    protected function casts(): array
    {
        return [
            'durasi_menit'          => 'integer',
            'tanggal_rilis'         => 'date',
            'tanggal_tayang_akhir'  => 'date',
        ];
    }

    public function jadwalTayang()
    {
        return $this->hasMany(JadwalTayang::class);
    }

    // ── Scopes ───────────────────────────────────────────────────────────────
    public function scopeSedangTayang($query)
    {
        return $query->where('status_tayang', 'sedang_tayang');
    }

    public function scopeAkanTayang($query)
    {
        return $query->where('status_tayang', 'akan_tayang');
    }

    public function scopeByGenre($query, string $genre)
    {
        return $query->where('genre', 'like', "%{$genre}%");
    }

    public function scopeByRating($query, string $rating)
    {
        return $query->where('rating_usia', $rating);
    }
}
