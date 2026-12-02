<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Pembayaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Acceptance criteria 1 sampai 8 di PRD.md.
 */
class PembayaranApiTest extends TestCase
{
    use RefreshDatabase;

    private function booking(int $totalHarga = 300000): Booking
    {
        return Booking::factory()->create([
            'total_harga' => $totalHarga,
            'status_pembayaran' => 'belum_bayar',
        ]);
    }

    private function bayar(Booking $booking, int $jumlah, string $metode = 'transfer')
    {
        return $this->postJson("/api/bookings/{$booking->id}/pembayaran", [
            'jumlah' => $jumlah,
            'metode' => $metode,
        ]);
    }

    /** AC 1 */
    public function test_tanpa_token_dibalas_401(): void
    {
        $booking = $this->booking();

        $this->getJson("/api/bookings/{$booking->id}/pembayaran")->assertUnauthorized();
        $this->bayar($booking, 90000)->assertUnauthorized();
        $this->assertDatabaseCount('pembayaran', 0);
    }

    /** AC 2 */
    public function test_pembayaran_pertama_kurang_dari_30_persen_ditolak_422(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $booking = $this->booking();

        $this->bayar($booking, 80000)
            ->assertStatus(422)
            ->assertJsonValidationErrors('jumlah')
            ->assertJsonPath('errors.jumlah.0', 'Pembayaran pertama minimal Rp90.000 (30% dari total harga).');

        $this->assertDatabaseCount('pembayaran', 0);
        $this->assertSame('belum_bayar', $booking->fresh()->status_pembayaran);
    }

    /** AC 2 */
    public function test_pembayaran_pertama_tepat_30_persen_diterima(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->bayar($this->booking(), 90000)->assertCreated();
    }

    /** AC 2: 30% dari Rp100.001 adalah Rp30.000,3, dibulatkan ke atas menjadi Rp30.001. */
    public function test_batas_dp_dibulatkan_ke_atas(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $booking = $this->booking(100001);

        $this->bayar($booking, 30000)->assertStatus(422)->assertJsonValidationErrors('jumlah');
        $this->bayar($booking, 30001)->assertCreated();
    }

    /** AC 4 */
    public function test_pembayaran_valid_dibalas_201_dan_status_menjadi_dp(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $booking = $this->booking();

        $this->bayar($booking, 100000, 'tunai')
            ->assertCreated()
            ->assertJsonPath('message', 'Pembayaran berhasil dicatat.')
            ->assertJsonPath('data.booking_id', $booking->id)
            ->assertJsonPath('data.jumlah', 100000)
            ->assertJsonPath('data.metode', 'tunai')
            ->assertJsonPath('ringkasan', [
                'booking_id' => $booking->id,
                'total_harga' => 300000,
                'total_dibayar' => 100000,
                'sisa_tagihan' => 200000,
                'status_pembayaran' => 'dp',
            ]);

        $this->assertSame('dp', $booking->fresh()->status_pembayaran);
        $this->assertDatabaseHas('pembayaran', ['booking_id' => $booking->id, 'jumlah' => 100000, 'metode' => 'tunai']);
    }

    /** AC 3 */
    public function test_pembayaran_melebihi_sisa_tagihan_ditolak_422(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $booking = $this->booking();
        Pembayaran::factory()->for($booking)->create(['jumlah' => 200000]);

        $this->bayar($booking, 150000)
            ->assertStatus(422)
            ->assertJsonValidationErrors('jumlah')
            ->assertJsonPath('errors.jumlah.0', 'Jumlah melebihi sisa tagihan Rp100.000.');

        $this->assertDatabaseCount('pembayaran', 1);
    }

    /** AC 5 */
    public function test_pelunasan_membuat_status_lunas_dan_pembayaran_berikutnya_ditolak(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $booking = $this->booking();

        $this->bayar($booking, 100000)->assertCreated();
        $this->bayar($booking, 200000)
            ->assertCreated()
            ->assertJsonPath('ringkasan.total_dibayar', 300000)
            ->assertJsonPath('ringkasan.sisa_tagihan', 0)
            ->assertJsonPath('ringkasan.status_pembayaran', 'lunas');

        $this->assertSame('lunas', $booking->fresh()->status_pembayaran);

        $this->bayar($booking, 1000)->assertStatus(422)->assertJsonValidationErrors('jumlah');
        $this->assertDatabaseCount('pembayaran', 2);
    }

    /** AC 6 */
    public function test_metode_dan_jumlah_tidak_valid_ditolak_422(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $booking = $this->booking();
        $url = "/api/bookings/{$booking->id}/pembayaran";

        $this->postJson($url, ['jumlah' => 90000, 'metode' => 'kartu_kredit'])
            ->assertStatus(422)->assertJsonValidationErrors('metode');
        $this->postJson($url, ['jumlah' => 90000])
            ->assertStatus(422)->assertJsonValidationErrors('metode');

        foreach ([0, -5000, 'sembilan puluh ribu', 90000.5, null] as $jumlah) {
            $this->postJson($url, ['jumlah' => $jumlah, 'metode' => 'tunai'])
                ->assertStatus(422)->assertJsonValidationErrors('jumlah');
        }

        $this->assertDatabaseCount('pembayaran', 0);
    }

    /** AC 7 */
    public function test_booking_tidak_ada_dibalas_404(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/bookings/99999/pembayaran')->assertNotFound();
        $this->postJson('/api/bookings/99999/pembayaran', ['jumlah' => 90000, 'metode' => 'tunai'])->assertNotFound();
    }

    /** AC 4: riwayat dan ringkasan sesuai openapi.yaml */
    public function test_riwayat_pembayaran_dan_ringkasan(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $booking = $this->booking();
        $lainnya = $this->booking();

        $this->bayar($booking, 100000)->assertCreated();
        $this->bayar($booking, 50000, 'qris')->assertCreated();
        $this->bayar($lainnya, 90000)->assertCreated();

        $this->getJson("/api/bookings/{$booking->id}/pembayaran")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.jumlah', 100000)
            ->assertJsonPath('data.1.jumlah', 50000)
            ->assertJsonPath('data.1.metode', 'qris')
            ->assertJsonPath('data.0.catatan', null)
            ->assertJsonPath('ringkasan', [
                'booking_id' => $booking->id,
                'total_harga' => 300000,
                'total_dibayar' => 150000,
                'sisa_tagihan' => 150000,
                'status_pembayaran' => 'dp',
            ])
            ->assertJsonStructure(['data' => [['id', 'booking_id', 'jumlah', 'metode', 'dibayar_pada', 'catatan']]]);
    }

    /** AC 8 */
    public function test_booking_dihapus_pembayarannya_ikut_terhapus(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $booking = $this->booking();
        Pembayaran::factory()->for($booking)->count(2)->create(['jumlah' => 50000]);

        $this->deleteJson("/api/bookings/{$booking->id}")->assertOk();

        $this->assertDatabaseCount('pembayaran', 0);
    }
}
