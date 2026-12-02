# ERD: Pembayaran Booking

Satu booking bisa punya banyak pembayaran (misalnya DP lalu pelunasan). Satu pembayaran selalu milik tepat satu booking.

```mermaid
erDiagram
    bookings ||--o{ pembayaran : "dibayar lewat"

    bookings {
        bigint id PK
        varchar nama_penyewa
        tinyint nomor_lapangan
        datetime jam_mulai
        datetime jam_selesai
        int total_harga
        enum status_pembayaran "belum_bayar | dp | lunas"
    }

    pembayaran {
        bigint id PK
        bigint booking_id FK "NOT NULL, ON DELETE CASCADE"
        int jumlah "NOT NULL, > 0"
        enum metode "tunai | transfer | qris"
        datetime dibayar_pada "NOT NULL, default waktu sekarang"
        varchar catatan "NULL, maks 255"
        timestamp created_at
        timestamp updated_at
    }
```

## Tabel `pembayaran` (baru)

| Kolom | Tipe | Aturan |
|---|---|---|
| `id` | bigint unsigned | Primary key |
| `booking_id` | bigint unsigned | NOT NULL, foreign key ke `bookings.id`, `ON DELETE CASCADE` |
| `jumlah` | int unsigned | NOT NULL, `CHECK (jumlah > 0)` di MySQL |
| `metode` | enum `tunai`, `transfer`, `qris` | NOT NULL |
| `dibayar_pada` | datetime | NOT NULL, default `CURRENT_TIMESTAMP` |
| `catatan` | varchar(255) | NULL |
| `created_at`, `updated_at` | timestamp | Bawaan Laravel |

Tabel `bookings` tidak berubah. Kolom `status_pembayaran` yang sudah ada diperbarui otomatis setiap kali pembayaran dicatat.

## Aturan yang ditegakkan di mana

| Aturan | Ditegakkan oleh | Alasan |
|---|---|---|
| Pembayaran harus milik booking yang ada | Database (foreign key) | Tidak mungkin ada pembayaran yatim |
| Booking dihapus, pembayarannya ikut terhapus | Database (`ON DELETE CASCADE`) | Fitur hapus booking yang sudah ada tetap jalan |
| `jumlah`, `metode`, `dibayar_pada` wajib ada | Database (NOT NULL) | |
| `metode` hanya tiga pilihan | Database (enum) | |
| `jumlah` lebih dari 0 | Database (`CHECK`, di MySQL) dan aplikasi | SQLite di tes tidak bisa menambah `CHECK` lewat migrasi, jadi aplikasi juga memeriksanya |
| Pembayaran pertama minimal 30% dari total harga | Aplikasi | Butuh data dari tabel `bookings` dan jumlah pembayaran sebelumnya, `CHECK` tidak bisa membaca tabel lain |
| Total pembayaran tidak boleh melebihi total harga | Aplikasi, di dalam transaksi dengan baris booking dikunci | Sama seperti di atas, dan dua pembayaran yang masuk bersamaan tidak boleh sama-sama lolos |
