<?php

namespace App\Models;

use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

#[Fillable([
    'nama_penyewa',
    'nomor_lapangan',
    'jam_mulai',
    'jam_selesai',
    'total_harga',
    'status_pembayaran',
])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    public const STATUS_PEMBAYARAN = ['belum_bayar', 'dp', 'lunas'];

    /** Pembayaran pertama minimal sekian persen dari total harga (aturan bisnis di PRD.md). */
    public const PERSEN_DP_MINIMAL = 30;

    /**
     * @return HasMany<Pembayaran, $this>
     */
    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class);
    }

    public function totalDibayar(): int
    {
        return (int) $this->pembayaran()->sum('jumlah');
    }

    /**
     * Batas DP dibulatkan ke atas, jadi 30% dari Rp100.001 menjadi Rp30.001.
     */
    public function minimalPembayaranPertama(): int
    {
        return (int) ceil($this->total_harga * self::PERSEN_DP_MINIMAL / 100);
    }

    /**
     * @return array{booking_id: int, total_harga: int, total_dibayar: int, sisa_tagihan: int, status_pembayaran: string}
     */
    public function ringkasanPembayaran(): array
    {
        $totalDibayar = $this->totalDibayar();

        return [
            'booking_id' => $this->id,
            'total_harga' => $this->total_harga,
            'total_dibayar' => $totalDibayar,
            'sisa_tagihan' => max(0, $this->total_harga - $totalDibayar),
            'status_pembayaran' => $this->status_pembayaran,
        ];
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nomor_lapangan' => 'integer',
            'jam_mulai' => 'datetime',
            'jam_selesai' => 'datetime',
            'total_harga' => 'integer',
        ];
    }

    /**
     * Cek apakah lapangan sudah dibooking pada rentang waktu tersebut.
     */
    public static function isBentrok(int $nomorLapangan, string $jamMulai, string $jamSelesai, ?int $kecualiId = null): bool
    {
        return static::query()
            ->where('nomor_lapangan', $nomorLapangan)
            ->where('jam_mulai', '<', Carbon::parse($jamSelesai))
            ->where('jam_selesai', '>', Carbon::parse($jamMulai))
            ->when($kecualiId, fn ($query) => $query->whereKeyNot($kecualiId))
            ->exists();
    }
}
