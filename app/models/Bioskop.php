<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Bioskop extends Model
{
    use HasFactory;

    protected $table = 'bioskop';

    protected $fillable = [
        'nama', 'alamat', 'kota', 'provinsi',
        'kode_pos', 'no_telepon', 'latitude',
        'longitude', 'jam_operasional', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'latitude'  => 'float',
            'longitude' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function studio()
    {
        return $this->hasMany(Studio::class);
    }

    public function scopeAktif($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByKota($query, string $kota)
    {
        return $query->where('kota', $kota);
    }
}
