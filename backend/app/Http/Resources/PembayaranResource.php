<?php

namespace App\Http\Resources;

use App\Models\Pembayaran;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Pembayaran
 */
class PembayaranResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'booking_id' => $this->booking_id,
            'jumlah' => $this->jumlah,
            'metode' => $this->metode,
            'dibayar_pada' => $this->dibayar_pada->format('Y-m-d H:i'),
            'catatan' => $this->catatan,
        ];
    }
}
