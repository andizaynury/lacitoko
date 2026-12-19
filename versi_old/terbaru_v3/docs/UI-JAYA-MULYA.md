# Tampilan Jaya Mulya (perubahan UI)

Hanya frontend yang diubah; backend, API, dan fungsi tidak berubah.

- Warna: hijau `brand` (#17692B), merah kanopi `awning` (#D92B2B), kuning `sun`, daun `leaf`, latar `cream` — lihat `frontend/tailwind.config.js`.
- Font: Baloo 2 (judul) + Nunito (isi), dibundel lewat `@fontsource` (jalankan `npm install` di folder frontend).
- Ikon kategori & warna ditentukan dari NAMA kategori: `frontend/src/categoryStyle.ts` (tambahkan aturan baru di sana bila perlu).
- Logo/ikon: `frontend/public/brand/` dan `frontend/public/icons/` (dibuat ulang dengan `scripts/make-icons.py`).
- Nama toko bawaan lama "LaciToko" otomatis tampil sebagai "Jaya Mulya"; ubah di Admin > Pengaturan untuk nama lain.
- Saran nama kategori: Sembako, Sayur Segar, Ikan & Seafood, Daging & Ayam, Bumbu Dapur, Gas & Galon, Bayi, Rokok, Minuman, Lainnya.
