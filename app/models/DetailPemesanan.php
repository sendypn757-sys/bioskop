<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DetailPemesanan extends Model
{
    use HasFactory;

    protected $table = 'detail_pemesanan';

    protected $fillable = [
        'pemesanan_id', 'kursi_id',
        'harga_satuan', 'tipe_penonton', 'diskon_tipe',
    ];

    protected function casts(): array
    {
        return [
            'harga_satuan' => 'float',
            'diskon_tipe'  => 'float',
        ];
    }

    public function pemesanan()
    {
        return $this->belongsTo(Pemesanan::class);
    }

    public function kursi()
    {
        return $this->belongsTo(Kursi::class);
    }

    public function scopeByPemesanan($query, int $pemesananId)
    {
        return $query->where('pemesanan_id', $pemesananId);
    }

    public function getHargaFinalAttribute(): float
    {
        return $this->harga_satuan * (1 - $this->diskon_tipe / 100);
    }
}
