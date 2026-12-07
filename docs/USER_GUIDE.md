# Panduan Penggunaan — SIM-KEGIATAN PMI Provinsi Jawa Tengah

## 1. Konsep Multi-Event & Database Induk Peserta (MIS)
- **Multi-Event**: Pilih kegiatan aktif melalui dropdown **Kegiatan Aktif** di bilah atas dashboard. Seluruh operasi peserta, agenda, presensi, kamar, perlengkapan, ID Card, materi, sertifikat, dan laporan otomatis terisolasi ke kegiatan tersebut.
- **Database Induk Peserta (`orang`)**: Setiap orang cukup memiliki satu identitas permanen dengan **Nomor MIS** (`MIS-000001`). Saat mengikuti kegiatan lain, gunakan tombol **CARI DATABASE PESERTA** &rarr; **GUNAKAN DATA INI**.

## 2. Alur Kerja Admin & Panitia
1. **Master Data (`/master`)**: Kelola PMI Provinsi & 35 PMI Kabupaten/Kota, Jabatan, Kategori Peserta, Ukuran Kaos, Hotel, Narasumber, dll.
2. **Manajemen Kegiatan (`/kegiatan`)**: Buat kegiatan baru, atur kuota, periode daftar, kewajiban foto/surat tugas, serta status (`Draft` s.d. `Diarsipkan`). Bagikan URL publik `/event/{slug}`.
3. **Pendaftaran Mandiri (`/event/{slug}/daftar`)**: Peserta mendaftar sendiri, mencari profil MIS jika sudah pernah ikut, mengunggah foto & surat tugas PDF, dan menerima Nomor Registrasi, QR Code, serta Bukti PDF.
4. **Pendaftaran Kolektif Kab/Kota (`/pendaftaran-kolektif`)**: Admin PMI Kab/Kota mendaftarkan delegasi instansinya satu per satu atau via **Import Excel** (unduh template dari tombol yang tersedia). Data antar Kab/Kota terisolasi ketat.
5. **Verifikasi Dokumen (`/dokumen-verifikasi`)**: Periksa preview foto dan surat tugas PDF, beri catatan koreksi (`Perlu Perbaikan` / `Ditolak` / `Terverifikasi`), dan setujui peserta.
6. **Registrasi Ulang / Check-In (`/registrasi-ulang`)**: Scan QR Code dengan kamera HP/webcam (ZXing) atau input manual. Sistem menolak QR kegiatan lain dan check-in ganda.
7. **Agenda & Presensi (`/agenda`, `/presensi`)**: Buat jadwal agenda (masing-masing ber-QR unik), catat kehadiran peserta via QR atau manual (satu tabel presensi, menolak presensi ganda).
8. **Akomodasi & Kamar (`/akomodasi`)**: Buat kamar hotel, tempatkan peserta (validasi kapasitas, bentrok tanggal, dan pemisahan gender), kelola check-in/out kamar, serta cetak **Rooming List PDF**.
9. **Paket Meeting & Perlengkapan (`/perlengkapan`)**: Atur stok barang, paket per kategori peserta, dan distribusikan via QR/manual dengan tanda tangan digital dan pencegahan distribusi ganda.
10. **ID Card (`/idcard`)**: Buat template portrait/landscape, upload background depan/belakang, atur elemen drag-and-drop, lalu cetak PDF individual maupun massal.
11. **Materi & Sertifikat (`/materi`, `/sertifikat`)**: Unggah materi dengan kontrol akses per kategori, serta terbitkan sertifikat PDF ber-QR verifikasi publik (`/verifikasi-sertifikat`).
12. **Pusat Laporan (`/laporan`)**: Akses 24 jenis laporan terfilter lengkap dengan **Export Excel**, **Export PDF Kop PMI Jateng**, dan **Print**.

## 3. Portal Peserta (`/portal`)
Peserta dapat login menggunakan username **Nomor MIS** (atau email terdaftar) untuk melihat profil, QR Code individual, agenda & status presensi, kamar hotel, perlengkapan, materi kegiatan, dan mengunduh sertifikat.
