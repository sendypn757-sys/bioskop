<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pelanggan extends Model
{
    use HasFactory;

    protected $table = 'pelanggan';

    protected $fillable = [
        'user_id',
        'no_telepon',
        'tanggal_lahir',
        'jenis_kelamin',
        'poin_reward',
        'total_transaksi',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir'   => 'date',
            'poin_reward'     => 'integer',
            'total_transaksi' => 'integer',
        ];
    }

    // ── Relationships ────────────────────────────────────────────────────────
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function pemesanan()
    {
        return $this->hasMany(Pemesanan::class);
    }

    // ── Scopes ───────────────────────────────────────────────────────────────
    public function scopeTopBuyer($query, int $limit = 10)
    {
        return $query->orderByDesc('total_transaksi')->limit($limit);
    }

    public function scopeWithPoin($query, int $min = 0)
    {
        return $query->where('poin_reward', '>=', $min);
    }

    // ── Helpers ──────────────────────────────────────────────────────────────
    public function tambahPoin(int $poin): void
    {
        $this->increment('poin_reward', $poin);
    }

    public function kurangPoin(int $poin): void
    {
        $this->decrement('poin_reward', min($poin, $this->poin_reward));
    }
}
