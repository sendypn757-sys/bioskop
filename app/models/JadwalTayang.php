<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JadwalTayang extends Model
{
    use HasFactory;

    protected $table = 'jadwal_tayang';

    protected $fillable = [
        'film_id', 'studio_id', 'tanggal_tayang',
        'jam_mulai', 'jam_selesai', 'harga_normal',
        'harga_weekend', 'format_tayang', 'bahasa_tayang',
        'sisa_kursi', 'is_active',
    ];

    protected $appends = ['harga_berlaku', 'is_weekend'];

    protected function casts(): array
    {
        return [
            'tanggal_tayang' => 'date',
            'harga_normal'   => 'float',
            'harga_weekend'  => 'float',
            'sisa_kursi'     => 'integer',
            'is_active'      => 'boolean',
        ];
    }

    // ── Relationships ────────────────────────────────────────────────────────
    public function film()
    {
        return $this->belongsTo(Film::class);
    }

    public function studio()
    {
        return $this->belongsTo(Studio::class);
    }

    public function pemesanan()
    {
        return $this->hasMany(Pemesanan::class, 'jadwal_id');
    }

    // ── Accessors ────────────────────────────────────────────────────────────
    public function getIsWeekendAttribute(): bool
    {
        return in_array($this->tanggal_tayang->dayOfWeek, [Carbon::SATURDAY, Carbon::SUNDAY]);
    }

    public function getHargaBerlakuAttribute(): float
    {
        return $this->is_weekend ? $this->harga_weekend : $this->harga_normal;
    }

    // ── Scopes ───────────────────────────────────────────────────────────────
    public function scopeAktif($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeHariIni($query)
    {
        return $query->whereDate('tanggal_tayang', today());
    }

    public function scopeMendatang($query)
    {
        return $query->whereDate('tanggal_tayang', '>=', today());
    }

    public function scopeByFilm($query, int $filmId)
    {
        return $query->where('film_id', $filmId);
    }
}
