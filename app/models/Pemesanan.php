<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Pemesanan extends Model
{
    use HasFactory;

    protected $table = 'pemesanan';

    protected $fillable = [
        'pelanggan_id', 'jadwal_id', 'kode_booking',
        'jumlah_tiket', 'total_harga', 'diskon', 'harga_akhir',
        'poin_digunakan', 'poin_didapat', 'status',
        'token_tiket', 'token_expired_at',
        'catatan', 'cancelled_at', 'cancelled_reason',
    ];

    protected function casts(): array
    {
        return [
            'total_harga'       => 'float',
            'diskon'            => 'float',
            'harga_akhir'       => 'float',
            'poin_digunakan'    => 'integer',
            'poin_didapat'      => 'integer',
            'jumlah_tiket'      => 'integer',
            'token_expired_at'  => 'datetime',
            'cancelled_at'      => 'datetime',
        ];
    }

    // ── Relationships ────────────────────────────────────────────────────────
    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class);
    }

    public function jadwal()
    {
        return $this->belongsTo(JadwalTayang::class, 'jadwal_id');
    }

    public function detailPemesanan()
    {
        return $this->hasMany(DetailPemesanan::class);
    }

    public function pembayaran()
    {
        return $this->hasOne(Pembayaran::class);
    }

    // ── Scopes ───────────────────────────────────────────────────────────────
    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function scopeConfirmed($query)
    {
        return $query->where('status', 'confirmed');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeByPelanggan($query, int $pelangganId)
    {
        return $query->where('pelanggan_id', $pelangganId);
    }

    // ── Helpers ──────────────────────────────────────────────────────────────
    public static function generateKodeBooking(): string
    {
        return 'TIX-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4));
    }

    public function isExpired(): bool
    {
        return $this->status === 'expired' ||
            ($this->status === 'pending' && now()->isAfter($this->created_at->addMinutes(15)));
    }
}
