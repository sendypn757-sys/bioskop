<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Studio extends Model
{
    use HasFactory;

    protected $table = 'studio';

    protected $fillable = [
        'bioskop_id', 'nama_studio', 'tipe',
        'kapasitas', 'deskripsi', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'kapasitas' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function bioskop()
    {
        return $this->belongsTo(Bioskop::class);
    }

    public function kursi()
    {
        return $this->hasMany(Kursi::class);
    }

    public function jadwalTayang()
    {
        return $this->hasMany(JadwalTayang::class);
    }

    public function scopeAktif($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByTipe($query, string $tipe)
    {
        return $query->where('tipe', $tipe);
    }
}
