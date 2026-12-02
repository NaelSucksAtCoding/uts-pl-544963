<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            // Pembayaran selalu milik booking yang ada, dan ikut terhapus kalau booking-nya dihapus.
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->unsignedInteger('jumlah');
            $table->enum('metode', ['tunai', 'transfer', 'qris']);
            $table->dateTime('dibayar_pada')->useCurrent();
            $table->string('catatan')->nullable();
            $table->timestamps();
        });

        // SQLite (dipakai saat tes) tidak bisa menambah CHECK lewat ALTER TABLE,
        // jadi di sana aturan ini hanya dijaga oleh validasi aplikasi.
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE pembayaran ADD CONSTRAINT pembayaran_jumlah_positif CHECK (jumlah > 0)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
