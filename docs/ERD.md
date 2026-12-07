# ERD.md
## Entity Relationship Diagram — SIM-KEGIATAN PMI

### 1. ERD Inti: Master Identitas (`orang`), Kegiatan (`kegiatan`), Kepesertaan (`peserta`), dan RBAC

```mermaid
erDiagram
    pmi_kabupaten ||--o{ users : "asal_instansi"
    pmi_kabupaten ||--o{ orang : "asal_pmi"
    pmi_kabupaten ||--o{ peserta : "snapshot_asal_pmi"
    users ||--o{ user_roles : "memiliki"
    roles ||--o{ user_roles : "diberikan_ke"
    roles ||--o{ role_permissions : "memiliki"
    permissions ||--o{ role_permissions : "diatur_pada"

    orang ||--o{ orang_riwayat_perubahan : "riwayat_ubah"
    orang ||--o{ orang_merge_log : "primary_atau_merged"
    orang ||--o{ peserta : "mengikuti_banyak_kegiatan"

    kegiatan ||--|| kegiatan_pengaturan : "konfigurasi"
    kegiatan ||--o{ kegiatan_panitia : "panitia"
    kegiatan ||--o{ kegiatan_pengumuman : "pengumuman"
    kegiatan ||--o{ peserta : "memiliki_peserta"

    pendaftaran_kolektif ||--o{ pendaftaran : "kelompok_kolektif"
    peserta ||--o{ pendaftaran : "transaksi_daftar"
    peserta ||--o{ peserta_dokumen : "dokumen"
    peserta ||--o{ verifikasi_dokumen : "riwayat_verifikasi"
```

### 2. ERD Operasional: Check-in, Agenda, Presensi, Akomodasi, Perlengkapan

```mermaid
erDiagram
    kegiatan ||--o{ agenda : "jadwal"
    agenda ||--o{ agenda_narasumber : "pembicara"
    master_narasumber ||--o{ agenda_narasumber : "mengisi"
    kegiatan ||--o{ registrasi_ulang : "check_in"
    peserta ||--o| registrasi_ulang : "status_hadir"
    agenda ||--o{ presensi : "daftar_hadir"
    peserta ||--o{ presensi : "presensi_tunggal"
    presensi ||--o{ presensi_log : "audit_presensi"

    hotel ||--o{ kamar : "memiliki"
    kegiatan ||--o{ kamar : "alokasi_kegiatan"
    kamar ||--o{ kamar_penghuni : "penghuni"
    peserta ||--o{ kamar_penghuni : "menempati"
    peserta ||--o{ kamar_riwayat : "riwayat_kamar"

    kegiatan ||--o{ paket_meeting : "paket"
    paket_meeting ||--o{ paket_detail : "isi_paket"
    barang ||--o{ paket_detail : "item"
    kegiatan ||--o{ stok_barang : "stok_per_event"
    barang ||--o{ stok_barang : "referensi"
    peserta ||--o{ hak_penerimaan : "hak_barang"
    peserta ||--o{ distribusi_barang : "penerimaan"
    distribusi_barang ||--o{ distribusi_detail : "rincian"
```

### 3. ERD ID Card, Materi, Sertifikat & Sistem

```mermaid
erDiagram
    kegiatan ||--o{ template_idcard : "desain"
    template_idcard ||--o{ template_idcard_element : "elemen_drag_drop"
    peserta ||--o{ idcard_log : "riwayat_cetak"

    materi_kategori ||--o{ materi_kegiatan : "kategori"
    kegiatan ||--o{ materi_kegiatan : "pusat_materi"
    materi_kegiatan ||--o{ materi_file : "file_versi"
    materi_kegiatan ||--o{ materi_akses : "hak_akses"
    materi_kegiatan ||--o{ materi_log : "statistik_lihat_unduh"

    kegiatan ||--o{ template_sertifikat : "template"
    peserta ||--o| sertifikat : "sertifikat_unik"
    file_storage ||--o{ peserta_dokumen : "simpan_aman"
    file_storage ||--o{ materi_file : "simpan_aman"
```
