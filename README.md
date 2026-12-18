SIAGA RT - Petunjuk pemasangan

1. Ekstrak folder SIAGA_RT ke C:\xampp\htdocs\SIAGA_RT.
2. Pastikan Apache dan MySQL aktif dari XAMPP.
3. Pastikan database bernama siaga_rt sudah dibuat dan struktur tabelnya sesuai file SQL yang diberikan.
4. Buka http://localhost/SIAGA_RT/ lalu login menggunakan akun yang sudah ada pada tabel users.
5. Role akun yang didukung: admin, ketua_rt, warga.

Catatan penting:
- Kode menggunakan tabel: users, warga, petugas, kelompok_ronda, anggota_kelompok, jadwal_ronda, absensi, laporan_keamanan.
- Tidak ada tabel pengumuman dalam struktur database yang diberikan. Menu pengumuman sementara berisi informasi tetap.
- Tabel users belum mempunyai kolom relasi ke warga. Untuk fitur warga (riwayat absensi dan pengiriman laporan), username akun warga harus sama dengan NIK pada tabel warga.
- Relasi foreign key dipertahankan. Penghapusan jadwal yang masih mempunyai data absensi akan ditolak oleh database.
- File config.php menggunakan host localhost, database siaga_rt, username root, password kosong. Sesuaikan jika konfigurasi XAMPP berbeda.
