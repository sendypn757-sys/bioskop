<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    use HasFactory;

    protected $table = 'pembayaran';

    protected $fillable = [
        'pemesanan_id', 'metode_bayar', 'provider',
        'nomor_referensi', 'nomor_va', 'jumlah_bayar',
        'biaya_admin', 'total_dibayar', 'status_bayar',
        'waktu_bayar', 'waktu_expired', 'snap_token',
        'payment_gateway', 'raw_response',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_bayar'  => 'float',
            'biaya_admin'   => 'float',
            'total_dibayar' => 'float',
            'waktu_bayar'   => 'datetime',
            'waktu_expired' => 'datetime',
            'raw_response'  => 'array',
        ];
    }

    public function pemesanan()
    {
        return $this->belongsTo(Pemesanan::class);
    }

    public function scopeSuccess($query)
    {
        return $query->where('status_bayar', 'success');
    }

    public function scopePending($query)
    {
        return $query->where('status_bayar', 'pending');
    }

    public function scopeByMetode($query, string $metode)
    {
        return $query->where('metode_bayar', $metode);
    }

    public function isExpired(): bool
    {
        return $this->waktu_expired && now()->isAfter($this->waktu_expired);
    }
}
