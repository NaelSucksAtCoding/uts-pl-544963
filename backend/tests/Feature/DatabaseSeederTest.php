<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_mengisi_akun_admin_dan_booking_contoh(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('users', ['email' => 'admin@futsal.test']);
        $this->assertDatabaseCount('bookings', 3);
    }

    public function test_seeder_tidak_mengisi_ulang_data_yang_sudah_ada(): void
    {
        $this->seed(DatabaseSeeder::class);
        Booking::where('nama_penyewa', 'Siti Rahma')->delete();

        // Container backend menjalankan seeder lagi setiap kali start.
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::count());
        $this->assertDatabaseCount('bookings', 2);
        $this->assertDatabaseMissing('bookings', ['nama_penyewa' => 'Siti Rahma']);
    }

    public function test_seeder_memakai_password_admin_dari_env(): void
    {
        config(['app.seed_admin_password' => 'rahasia-dari-env']);

        $this->seed(DatabaseSeeder::class);

        $admin = User::firstWhere('email', 'admin@futsal.test');
        $this->assertTrue(Hash::check('rahasia-dari-env', $admin->password));
        $this->assertFalse(Hash::check('password', $admin->password));
    }

    public function test_seeder_di_produksi_menolak_tanpa_password_admin(): void
    {
        config(['app.seed_admin_password' => null]);
        $this->app['env'] = 'production';

        $this->expectException(RuntimeException::class);

        // Dipanggil langsung, karena db:seed di produksi meminta konfirmasi interaktif.
        try {
            $this->app->make(DatabaseSeeder::class)->run();
        } finally {
            $this->assertDatabaseCount('users', 0);
        }
    }
}
