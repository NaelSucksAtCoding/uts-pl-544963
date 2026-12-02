# Plan: Catat Pembayaran Booking

Rujukan: [PRD.md](PRD.md), [erd.md](erd.md), [openapi.yaml](openapi.yaml).

PRD, ERD, kontrak API, dan plan ini di-commit lebih dulu, sebelum ada kode. Setelah itu tiap langkah di bawah menjadi tepat satu commit, dengan pesan commit seperti yang tertulis.

## Langkah 1: Tabel dan model pembayaran

Commit: `feat(db): tambah tabel dan model pembayaran`

- Migrasi tabel `pembayaran` sesuai erd.md, termasuk foreign key `ON DELETE CASCADE` dan `CHECK (jumlah > 0)` di MySQL.
- Model `Pembayaran`, relasi `Booking::pembayaran()`, dan factory-nya.

Selesai kalau: `php artisan migrate:fresh` berhasil, dan `php artisan test` tetap hijau (belum ada tes baru).

## Langkah 2: Tes acceptance criteria (merah)

Commit: `test(pembayaran): tes acceptance criteria pembayaran`

- `backend/tests/Feature/PembayaranApiTest.php` untuk acceptance criteria 1 sampai 8 di PRD.md.

Selesai kalau: tes baru ada dan **gagal** karena endpoint belum dibuat, sedangkan tes lama tetap hijau.

## Langkah 3: Endpoint API (hijau)

Commit: `feat(api): endpoint lihat dan catat pembayaran`

- Route `GET` dan `POST /api/bookings/{booking}/pembayaran`.
- Validasi di `StorePembayaranRequest`: aturan DP 30% dan tidak boleh lebih bayar.
- Penyimpanan di dalam transaksi dengan baris booking dikunci, lalu status booking diperbarui.

Selesai kalau: semua tes dari langkah 2 hijau **tanpa mengubah file tesnya**, dan respons sesuai openapi.yaml.

## Langkah 4: Tampilan di frontend

Commit: `feat(frontend): catat pembayaran dari daftar booking`

- Tombol pembayaran di tiap kartu booking, membuka pop up berisi riwayat, sisa tagihan, dan form catat pembayaran.

Selesai kalau: `npm run build` berhasil, dan lewat docker compose admin bisa mencatat pembayaran lalu melihat status serta sisa tagihan berubah (acceptance criteria 9).

## Langkah 5: Dokumentasi dan Postman

Commit: `docs: pembayaran di README dan koleksi Postman`

- Bagian pembayaran di README.md dan request pembayaran di koleksi Postman.

Selesai kalau: README menjelaskan cara mencobanya, dan request baru di Postman berjalan sesuai openapi.yaml.
