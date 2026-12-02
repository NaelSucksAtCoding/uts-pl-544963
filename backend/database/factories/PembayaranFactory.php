<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Pembayaran;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pembayaran>
 */
class PembayaranFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'jumlah' => 100000,
            'metode' => fake()->randomElement(Pembayaran::METODE),
            'dibayar_pada' => now(),
            'catatan' => null,
        ];
    }
}
