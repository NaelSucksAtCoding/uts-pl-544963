# PRD: Catat Pembayaran Booking

## Masalah

Sekarang status pembayaran booking (belum bayar, DP, lunas) diubah manual lewat form booking. Admin tidak tahu berapa yang sudah dibayar, kapan, lewat apa, dan berapa sisanya. Akibatnya status bisa salah, misalnya ditandai lunas padahal baru DP.

## Penggunanya siapa

Admin lapangan yang sudah login, memakai akun yang sama dengan fitur booking. Penyewa tidak memakai aplikasi ini.

## Out of scope

- Mengubah atau menghapus pembayaran yang sudah dicatat.
- Pengembalian dana (refund) dan pembatalan booking.
- Mencatat pembayaran dengan tanggal lampau. Waktu pembayaran diisi otomatis saat dicatat.
- Payment gateway atau unggah bukti transfer.
- Menyesuaikan pembayaran kalau total harga booking diubah setelah ada pembayaran.
- Mengunci status pembayaran yang masih bisa diubah manual lewat form booking.

## Acceptance criteria

Contoh memakai booking dengan total harga Rp300.000.

1. Tanpa token, `GET` dan `POST /api/bookings/{id}/pembayaran` dibalas **401**.
2. **Aturan DP:** pembayaran pertama sebuah booking minimal 30% dari total harga (dibulatkan ke atas). Pembayaran pertama Rp80.000 ditolak **422** di field `jumlah` dan tidak ada data yang tersimpan. Pembayaran pertama Rp90.000 (tepat 30%) diterima.
3. **Tidak boleh lebih bayar:** kalau sudah tercatat Rp200.000, pembayaran Rp150.000 ditolak **422** karena sisanya hanya Rp100.000.
4. Pembayaran yang valid dibalas **201**. Status booking otomatis menjadi `dp`, dan `sisa_tagihan` sama dengan total harga dikurangi semua pembayaran.
5. Kalau total pembayaran sudah sama dengan total harga, status otomatis menjadi `lunas` dan `sisa_tagihan` 0. Pembayaran berikutnya, berapa pun, ditolak **422**.
6. `metode` hanya boleh `tunai`, `transfer`, atau `qris`, dan `jumlah` harus bilangan bulat lebih dari 0. Selain itu ditolak **422**.
7. Booking yang tidak ada dibalas **404**.
8. Kalau booking dihapus, semua pembayarannya ikut terhapus.
9. Lewat docker compose, admin bisa membuka riwayat pembayaran sebuah booking dari frontend, mencatat pembayaran, lalu melihat sisa tagihan dan status yang berubah.
