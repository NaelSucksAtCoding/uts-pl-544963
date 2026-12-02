<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePembayaranRequest;
use App\Http\Resources\PembayaranResource;
use App\Models\Booking;
use App\Models\Pembayaran;
use App\Support\KonteksLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PembayaranController extends Controller
{
    /**
     * Riwayat pembayaran sebuah booking, dari yang paling lama, beserta sisa tagihannya.
     */
    public function index(Booking $booking): AnonymousResourceCollection
    {
        $riwayat = $booking->pembayaran()->orderBy('dibayar_pada')->orderBy('id')->get();

        return PembayaranResource::collection($riwayat)
            ->additional(['ringkasan' => $booking->ringkasanPembayaran()]);
    }

    /**
     * Catat satu pembayaran, lalu perbarui status pembayaran booking.
     */
    public function store(StorePembayaranRequest $request, Booking $booking): JsonResponse
    {
        $jumlah = $request->integer('jumlah');

        $pembayaran = DB::transaction(function () use ($request, $booking, $jumlah) {
            // Kunci baris booking sampai transaksi selesai, supaya dua pembayaran yang masuk
            // bersamaan tidak sama-sama lolos dan totalnya melebihi total harga.
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $sudahDibayar = $booking->totalDibayar();
            $sisaTagihan = $booking->total_harga - $sudahDibayar;

            if ($sudahDibayar === 0 && $jumlah < $booking->minimalPembayaranPertama()) {
                $this->tolak($booking, 'kurang_dari_dp_minimal', sprintf(
                    'Pembayaran pertama minimal Rp%s (%d%% dari total harga).',
                    $this->rupiah($booking->minimalPembayaranPertama()),
                    Booking::PERSEN_DP_MINIMAL,
                ));
            }

            if ($jumlah > $sisaTagihan) {
                $this->tolak($booking, 'melebihi_sisa_tagihan', sprintf(
                    'Jumlah melebihi sisa tagihan Rp%s.',
                    $this->rupiah(max(0, $sisaTagihan)),
                ));
            }

            $pembayaran = $booking->pembayaran()->create([
                ...$request->validated(),
                'dibayar_pada' => now(),
            ]);

            $booking->update([
                'status_pembayaran' => $sudahDibayar + $jumlah >= $booking->total_harga ? 'lunas' : 'dp',
            ]);

            return $pembayaran;
        });

        Log::info('Pembayaran berhasil dicatat', [
            'siapa' => KonteksLog::siapa(),
            'aksi' => 'pembayaran.tambah',
            'sebab' => 'permintaan_admin',
            'booking_id' => $booking->id,
            'pembayaran_id' => $pembayaran->id,
        ]);

        return (new PembayaranResource($pembayaran))
            ->additional([
                'message' => 'Pembayaran berhasil dicatat.',
                'ringkasan' => $booking->fresh()->ringkasanPembayaran(),
            ])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Tolak pembayaran dengan 422 di field jumlah. Transaksi ikut dibatalkan.
     */
    private function tolak(Booking $booking, string $sebab, string $pesan): never
    {
        Log::warning('Pembayaran ditolak', [
            'siapa' => KonteksLog::siapa(),
            'aksi' => 'pembayaran.tambah',
            'sebab' => $sebab,
            'booking_id' => $booking->id,
        ]);

        throw ValidationException::withMessages(['jumlah' => $pesan]);
    }

    private function rupiah(int $angka): string
    {
        return number_format($angka, 0, ',', '.');
    }
}
