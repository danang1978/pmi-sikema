<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
  <div>
    <h4 class="fw-bold mb-0">Pendaftaran Kolektif PMI Kabupaten/Kota</h4>
    <small class="text-muted">Setiap peserta tetap tercatat individual dengan QR Code, Foto, Surat Tugas, dan ID Card masing-masing.</small>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= e(url('/pendaftaran-kolektif/template')) ?>" class="btn btn-outline-success btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>Unduh Template Excel</a>
    <a href="<?= e(url('/pendaftaran-kolektif/export')) ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-download me-1"></i>Export Daftar Peserta</a>
  </div>
</div>

<?php if (!$kegiatanId): ?>
  <div class="alert alert-warning">Pilih kegiatan aktif pada bilah atas terlebih dahulu.</div>
<?php else: ?>
<div class="row g-3 mb-4">
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span>Tambah Peserta Kolektif (Satu per Satu)</span>
        <button type="button" class="btn btn-pmi btn-sm" data-bs-toggle="modal" data-bs-target="#modalCariOrang">
          <i class="bi bi-search me-1"></i>CARI DATABASE PESERTA
        </button>
      </div>
      <div class="card-body">
        <div id="selectedOrangBanner" class="alert alert-success small d-none"></div>
        <form id="formKolektif" method="POST" action="<?= e(url('/pendaftaran-kolektif/store')) ?>" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="kegiatan_id" value="<?= (int) $kegiatanId ?>">
          <input type="hidden" name="orang_id" value="">
          <div class="row g-2">
            <div class="col-md-4"><label class="form-label small fw-semibold">NIK *</label><input type="text" name="nik" class="form-control form-control-sm" required></div>
            <div class="col-md-5"><label class="form-label small fw-semibold">Nama Lengkap *</label><input type="text" name="nama_lengkap" class="form-control form-control-sm" required></div>
            <div class="col-md-3"><label class="form-label small fw-semibold">Jenis Kelamin *</label><select name="jenis_kelamin" class="form-select form-select-sm"><option value="L">Laki-laki</option><option value="P">Perempuan</option></select></div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">PMI Kabupaten/Kota *</label>
              <select name="pmi_kabupaten_id" class="form-select form-select-sm" <?= $isKabScoped ? 'disabled' : '' ?> required>
                <?php foreach ($pmiList as $pmi): ?>
                  <option value="<?= (int) $pmi['id'] ?>" <?= ($isKabScoped && (int) $myKabId === (int) $pmi['id']) ? 'selected' : '' ?>><?= e($pmi['nama']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6"><label class="form-label small fw-semibold">No. HP / WhatsApp *</label><input type="text" name="no_hp" class="form-control form-control-sm" required></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Kategori *</label><select name="kategori_peserta_id" class="form-select form-select-sm"><?php foreach ($kategoriList as $k): ?><option value="<?= (int) $k['id'] ?>"><?= e($k['nama']) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Ukuran Kaos</label><select name="ukuran_kaos_id" class="form-select form-select-sm"><option value="">-- Pilih --</option><?php foreach ($kaosList as $uk): ?><option value="<?= (int) $uk['id'] ?>"><?= e($uk['nama']) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-4 d-flex align-items-end"><div class="form-check mb-1"><input class="form-check-input" type="checkbox" name="butuh_kamar" value="1" id="kolKamar"><label class="form-check-label small" for="kolKamar">Butuh Kamar</label></div></div>
            <div class="col-md-6"><label class="form-label small fw-semibold">Foto Peserta (JPG/PNG)</label><input type="file" name="foto_peserta" accept="image/jpeg,image/png" class="form-control form-control-sm"></div>
            <div class="col-md-6"><label class="form-label small fw-semibold">Surat Tugas (PDF)</label><input type="file" name="surat_tugas" accept="application/pdf" class="form-control form-control-sm"></div>
          </div>
          <button type="submit" class="btn btn-pmi btn-sm mt-3"><i class="bi bi-plus-circle me-1"></i>Daftarkan Peserta ke Kontingen</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header">Import Massal dari Excel</div>
      <div class="card-body">
        <form method="POST" action="<?= e(url('/pendaftaran-kolektif/import')) ?>" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="kegiatan_id" value="<?= (int) $kegiatanId ?>">
          <?php if (!$isKabScoped): ?>
            <div class="mb-2">
              <label class="form-label small fw-semibold">PMI Kabupaten/Kota Pengirim *</label>
              <select name="pmi_kabupaten_id" class="form-select form-select-sm" required>
                <option value="">-- Pilih PMI --</option>
                <?php foreach ($pmiList as $pmi): ?><option value="<?= (int) $pmi['id'] ?>"><?= e($pmi['nama']) ?></option><?php endforeach; ?>
              </select>
            </div>
          <?php endif; ?>
          <div class="mb-3">
            <label class="form-label small fw-semibold">File Excel (.xlsx / .xls / .csv) *</label>
            <input type="file" name="excel_file" accept=".xlsx,.xls,.csv" class="form-control form-control-sm" required>
          </div>
          <button type="submit" class="btn btn-success btn-sm w-100"><i class="bi bi-file-earmark-arrow-up me-1"></i>Proses Import Excel</button>
        </form>
        <hr>
        <h6 class="small fw-bold">Riwayat Import Terakhir</h6>
        <?php if (empty($importLogs)): ?>
          <div class="small text-muted">Belum ada riwayat import.</div>
        <?php else: foreach ($importLogs as $il): ?>
          <div class="small border-bottom py-1">
            <strong><?= e($il['file_name']) ?></strong> — <span class="text-success"><?= (int) $il['success_rows'] ?> sukses</span>, <span class="text-danger"><?= (int) $il['failed_rows'] ?> gagal</span>
            <div class="text-muted" style="font-size:0.72rem;"><?= e($il['created_at']) ?> oleh <?= e($il['petugas_nama'] ?? '-') ?></div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header">Daftar Peserta Delegasi (<?= (int) ($totalKolektif ?? 0) ?> peserta individual)</div>
  <div class="card-body table-responsive">
    <table id="tblKolektif" class="table table-hover table-sm align-middle w-100">
      <thead><tr><th>No. Reg / NIK</th><th>Nama</th><th>Asal PMI</th><th>Kategori</th><th>Kelengkapan Dokumen</th><th>Upload Dokumen</th><th>Aksi</th></tr></thead>
      <tbody></tbody>
    </table>
  </div>
</div>
<?php require dirname(__DIR__, 2) . '/components/modal_cari_orang.php'; ?>
<?php endif; ?>

<?php
$kolDtUrl = url('/api/pendaftaran-kolektif/datatables');
$kolUpPrefix = url('/pendaftaran-kolektif/');
$pesBuktiPrefix = url('/peserta/');
$extraScripts = '<script src="' . e(url('/assets/js/orang-search.js')) . '"></script><script>
document.addEventListener("DOMContentLoaded", function() {
  SimPmi.serverTable("#tblKolektif", {
    url: ' . json_encode($kolDtUrl) . ',
    columns: [
      { data: null, render: r => `<code>${SimPmi.esc(r.no_registrasi)}</code><br><small class="text-pmi">${SimPmi.esc(r.nik)}</small>` },
      { data: "snapshot_nama", render: v => `<span class="fw-semibold">${SimPmi.esc(v)}</span>` },
      { data: "pmi_nama", render: v => `<span class="small">${SimPmi.esc(v || "-")}</span>` },
      { data: "kategori_nama", render: v => `<span class="small">${SimPmi.esc(v || "-")}</span>` },
      { data: null, render: r => `<span class="badge ${Number(r.has_foto) > 0 ? "bg-success" : "bg-secondary"}">Foto: ${Number(r.has_foto) > 0 ? "Ada" : "Belum"}</span> <span class="badge ${Number(r.has_surat) > 0 ? "bg-success" : "bg-secondary"}">Surat: ${Number(r.has_surat) > 0 ? "Ada" : "Belum"}</span> <span class="badge ${SimPmi.statusBadgeClass(r.status_verifikasi_dokumen)}">${SimPmi.esc(r.status_verifikasi_dokumen)}</span>` },
      { data: null, orderable: false, render: r => `<form method="POST" action="' . e($kolUpPrefix) . '${Number(r.id)}/upload-dokumen" enctype="multipart/form-data" class="d-flex gap-1"><input type="hidden" name="_csrf_token" value="${SimPmi.esc(SimPmi.csrfToken())}"><input type="file" name="foto_peserta" accept="image/jpeg,image/png" class="form-control form-control-sm" style="width:120px;" title="Upload Foto"><input type="file" name="surat_tugas" accept="application/pdf" class="form-control form-control-sm" style="width:120px;" title="Upload Surat Tugas PDF"><button type="submit" class="btn btn-sm btn-outline-primary py-0">Upload</button></form>` },
      { data: null, orderable: false, render: r => `<a href="' . e($pesBuktiPrefix) . '${Number(r.id)}/bukti-pdf" target="_blank" class="btn btn-sm btn-outline-danger py-0">Bukti</a>` }
    ]
  });
  if (document.getElementById("formKolektif")) {
    OrangSearch.init({
      searchUrl: "' . e(url('/api/orang/search')) . '",
      dupCheckUrl: "' . e(url('/api/orang/check-duplicate')) . '",
      formSelector: "#formKolektif"
    });
  }
});
</script>';
?>
