# Panduan memasang PasarKendari (Hostinger)

1. Di hPanel, buat subdomain baru (mis. pasar.namadomainmu.com) supaya website lama tidak tertimpa.
2. Pastikan versi PHP 8.1 atau lebih baru.
3. File Manager → buka folder subdomain → unggah pasarkendari.zip → Extract.
4. Aktifkan SSL (HTTPS) untuk subdomain.
5. SEGERA buka https://alamatmu/setup.php, buat akun admin (kata sandi buatanmu sendiri).
6. Coba buka https://alamatmu/data/pasar.sqlite. Harus ditolak (403). Kalau terunduh, hentikan dan jangan dipakai dulu.

## Cara pakai
- Penjual: menu "Jualan" → Daftar → isi data toko → tambah produk.
- Admin: masuk lewat menu "Jualan" → setujui toko → toko tampil.
- Pembeli: tanpa daftar. Pilih produk → keranjang → pesan.
- Data contoh bisa disembunyikan dari halaman admin.
- Di HP: menu browser → "Tambahkan ke layar utama" agar seperti aplikasi.

## Cadangan
Unduh folder `data` dan `uploads` secara rutin. Saat memperbarui aplikasi, jangan timpa dua folder itu.
