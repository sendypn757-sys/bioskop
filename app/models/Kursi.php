<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kursi extends Model
{
    use HasFactory;

    protected $table = 'kursi';

    protected $fillable = [
        'studio_id', 'baris', 'nomor', 'tipe_kursi', 'is_active',
    ];

    protected $appends = ['label'];

    protected function casts(): array
    {
        return [
            'nomor'     => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function studio()
    {
        return $this->belongsTo(Studio::class);
    }

    public function detailPemesanan()
    {
        return $this->hasMany(DetailPemesanan::class);
    }

    // ── Accessor ─────────────────────────────────────────────────────────────
    public function getLabelAttribute(): string
    {
        return $this->baris . $this->nomor;
    }

    // ── Scopes ───────────────────────────────────────────────────────────────
    public function scopeAktif($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByTipe($query, string $tipe)
    {
        return $query->where('tipe_kursi', $tipe);
    }

    /**
     * Kursi tersedia untuk jadwal tertentu (belum dipesan / pending+confirmed)
     */
    public function scopeTersedia($query, int $jadwalId)
    {
        return $query->whereNotIn('id', function ($sub) use ($jadwalId) {
            $sub->select('detail_pemesanan.kursi_id')
                ->from('detail_pemesanan')
                ->join('pemesanan', 'pemesanan.id', '=', 'detail_pemesanan.pemesanan_id')
                ->where('pemesanan.jadwal_id', $jadwalId)
                ->whereIn('pemesanan.status', ['pending', 'confirmed']);
        });
    }
}
