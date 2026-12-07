<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
  <h4 class="fw-bold mb-0">Verifikasi &amp; Kelengkapan Dokumen Peserta</h4>
  <select id="filterDokStatus" class="form-select form-select-sm" style="width:220px;">
    <option value="">-- Semua Status Dokumen --</option>
    <option value="menunggu_verifikasi" <?= ($statusFilter ?? '') === 'menunggu_verifikasi' ? 'selected' : '' ?>>Menunggu Verifikasi</option>
    <option value="perlu_perbaikan" <?= ($statusFilter ?? '') === 'perlu_perbaikan' ? 'selected' : '' ?>>Perlu Perbaikan</option>
    <option value="belum_lengkap" <?= ($statusFilter ?? '') === 'belum_lengkap' ? 'selected' : '' ?>>Belum Lengkap</option>
    <option value="terverifikasi" <?= ($statusFilter ?? '') === 'terverifikasi' ? 'selected' : '' ?>>Terverifikasi</option>
    <option value="ditolak" <?= ($statusFilter ?? '') === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
  </select>
</div>

<div class="row g-2 mb-3">
  <div class="col-6 col-md-2"><div class="stat-card text-center py-2"><div class="small text-muted">Total</div><div class="fs-5 fw-bold"><?= (int) $summary['total'] ?></div></div></div>
  <div class="col-6 col-md-2"><div class="stat-card text-center py-2"><div class="small text-muted">Terverifikasi</div><div class="fs-5 fw-bold text-success"><?= (int) $summary['terverifikasi'] ?></div></div></div>
  <div class="col-6 col-md-2"><div class="stat-card text-center py-2"><div class="small text-muted">Menunggu</div><div class="fs-5 fw-bold text-warning"><?= (int) $summary['menunggu'] ?></div></div></div>
  <div class="col-6 col-md-2"><div class="stat-card text-center py-2"><div class="small text-muted">Perlu Perbaikan</div><div class="fs-5 fw-bold text-info"><?= (int) $summary['perlu_perbaikan'] ?></div></div></div>
  <div class="col-6 col-md-2"><div class="stat-card text-center py-2"><div class="small text-muted">Belum Lengkap</div><div class="fs-5 fw-bold text-secondary"><?= (int) $summary['belum_lengkap'] ?></div></div></div>
  <div class="col-6 col-md-2"><div class="stat-card text-center py-2"><div class="small text-muted">Ditolak</div><div class="fs-5 fw-bold text-danger"><?= (int) $summary['ditolak'] ?></div></div></div>
</div>

<div class="card">
  <div class="card-body table-responsive">
    <table id="tblDokumen" class="table table-hover table-sm align-middle w-100">
      <thead><tr><th>No. Reg / NIK</th><th>Nama &amp; Kategori</th><th>Asal PMI</th><th>Jabatan &amp; Kontak</th><th>Foto</th><th>Surat Tugas</th><th>Status Dokumen</th><th>Aksi</th></tr></thead>
      <tbody></tbody>
    </table>
  </div>
</div>

<?php
$dokDtUrl = url('/api/dokumen/datatables');
$dokDetailBase = url('/dokumen-verifikasi/');
$extraScripts = '<script>
document.addEventListener("DOMContentLoaded", function() {
  const dt = SimPmi.serverTable("#tblDokumen", {
    url: ' . json_encode($dokDtUrl) . ',
    extraData: function(d) {
      d.status = document.getElementById("filterDokStatus")?.value || "";
    },
    columns: [
      { data: null, render: r => `<code>${SimPmi.esc(r.no_registrasi)}</code><br><small class="text-pmi">${SimPmi.esc(r.nik)}</small>` },
      { data: null, render: r => `<div class="fw-semibold">${SimPmi.esc(r.snapshot_nama)}</div><small class="text-muted">${SimPmi.esc(r.kategori_nama || "-")} &bull; ${r.snapshot_jenis_kelamin === "P" ? "Perempuan" : "Laki-laki"}</small>` },
      { data: "pmi_nama", render: v => `<span class="small">${SimPmi.esc(v || "-")}</span>` },
      { data: null, render: r => {
        const jKeg = (r.jabatan_kegiatan && r.jabatan_kegiatan !== r.snapshot_jabatan) ? `<div class="text-muted">Kegiatan: ${SimPmi.esc(r.jabatan_kegiatan)}</div>` : "";
        const mail = r.snapshot_email ? ` &bull; ${SimPmi.esc(r.snapshot_email)}` : "";
        return `<div class="small"><div class="fw-semibold">${SimPmi.esc(r.snapshot_jabatan || "-")}</div>${jKeg}<div class="text-muted">${SimPmi.esc(r.snapshot_no_hp || "-")}${mail}</div></div>`;
      }},
      { data: null, orderable: false, render: r => (r.foto_doc_uuid || r.snap_foto_uuid) ? `<span class="badge bg-success">Ada</span>` : `<span class="badge bg-secondary">Kosong</span>` },
      { data: null, orderable: false, render: r => r.surat_doc_uuid ? `<span class="badge bg-success">Ada PDF</span>` : `<span class="badge bg-secondary">Kosong</span>` },
      { data: null, render: r => `<span class="badge ${SimPmi.statusBadgeClass(r.status_verifikasi_dokumen)}">${SimPmi.esc(r.status_verifikasi_dokumen)}</span><br><small class="text-muted">Daftar: ${SimPmi.esc(r.status_pendaftaran)}</small>` },
      { data: null, orderable: false, render: r => `<a href="' . e($dokDetailBase) . '${Number(r.peserta_id)}" class="btn btn-sm btn-pmi py-0 px-2">Periksa</a>` }
    ]
  });
  document.getElementById("filterDokStatus")?.addEventListener("change", () => dt?.ajax.reload());
});
</script>';
?>
