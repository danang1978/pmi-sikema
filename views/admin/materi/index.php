<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
  <div>
    <h4 class="fw-bold mb-0">Pusat Materi Kegiatan</h4>
    <?php if ($activeKegiatan): ?>
      <small class="text-muted">Kegiatan aktif: <strong class="text-pmi"><?= e($activeKegiatan['kode_kegiatan']) ?> — <?= e($activeKegiatan['nama_kegiatan']) ?></strong></small>
    <?php endif; ?>
  </div>
  <?php if (\App\Core\Rbac::can('materi.create') && $kegiatanId): ?>
    <button class="btn btn-pmi btn-sm" data-bs-toggle="modal" data-bs-target="#addMateriModal"><i class="bi bi-cloud-upload me-1"></i>Unggah Materi</button>
  <?php endif; ?>
</div>

<?php if (!$kegiatanId): ?>
  <div class="alert alert-warning">Pilih kegiatan aktif terlebih dahulu.</div>
<?php else: ?>
<div class="card">
  <div class="card-body table-responsive">
    <table id="tblMateri" class="table table-hover table-sm align-middle w-100">
      <thead><tr><th>Judul &amp; File</th><th>Kategori / Agenda / Narasumber</th><th>Akses &amp; Publikasi</th><th>Statistik</th><th>Aksi</th></tr></thead>
      <tbody></tbody>
    </table>
  </div>
</div>

<?php if (\App\Core\Rbac::can('materi.edit')): ?>
<div class="modal fade" id="editMateriModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form method="POST" id="formEditMateri" action="">
        <?= csrf_field() ?>
        <div class="modal-header"><h6 class="modal-title fw-bold">Edit Materi: <span id="emTitle"></span></h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="row g-2">
            <div class="col-md-8"><label class="form-label small fw-semibold">Judul *</label><input type="text" name="judul" id="emJudul" class="form-control form-control-sm" required></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Kategori</label><select name="materi_kategori_id" id="emKategori" class="form-select form-select-sm"><?php foreach ($kategoriList as $kl): ?><option value="<?= (int) $kl['id'] ?>"><?= e($kl['nama']) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-6"><label class="form-label small fw-semibold">Agenda</label><select name="agenda_id" id="emAgenda" class="form-select form-select-sm"><option value="">-- Umum --</option><?php foreach ($agendas as $ag): ?><option value="<?= (int) $ag['id'] ?>"><?= e($ag['nama_agenda']) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-6"><label class="form-label small fw-semibold">Narasumber</label><select name="narasumber_id" id="emNarsum" class="form-select form-select-sm"><option value="">-- Pilih --</option><?php foreach ($narasumberList as $nr): ?><option value="<?= (int) $nr['id'] ?>"><?= e($nr['nama_lengkap']) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-6"><label class="form-label small fw-semibold">Publikasi</label><select name="status_publikasi" id="emPub" class="form-select form-select-sm"><option value="terbit">Terbit</option><option value="draft">Draft</option><option value="arsip">Arsip</option></select></div>
            <div class="col-md-6"><label class="form-label small fw-semibold">Mode Akses</label><select name="mode_akses" id="emMode" class="form-select form-select-sm"><option value="publik">Publik (Halaman Depan)</option><option value="semua_peserta">Semua Peserta</option><option value="kategori_tertentu">Kategori Tertentu</option></select></div>
            <div class="col-12 d-flex gap-3 mt-2">
              <div class="form-check"><input class="form-check-input" type="checkbox" name="boleh_dilihat" id="emLihat" value="1"><label class="form-check-label small" for="emLihat">Boleh Dilihat</label></div>
              <div class="form-check"><input class="form-check-input" type="checkbox" name="boleh_diunduh" id="emUnduh" value="1"><label class="form-check-label small" for="emUnduh">Boleh Diunduh</label></div>
            </div>
            <div class="col-12"><label class="form-label small fw-semibold">Deskripsi</label><textarea name="deskripsi" id="emDesc" class="form-control form-control-sm" rows="2"></textarea></div>
          </div>
        </div>
        <div class="modal-footer"><button type="submit" class="btn btn-pmi btn-sm">Simpan Perubahan</button></div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>
<?php endif; ?>

<?php if (\App\Core\Rbac::can('materi.create') && $kegiatanId): ?>
<div class="modal fade" id="addMateriModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form method="POST" action="<?= e(url('/materi/store')) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="modal-header"><h6 class="modal-title fw-bold">Unggah Materi Kegiatan</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="row g-2">
            <div class="col-md-8"><label class="form-label small fw-semibold">Judul Materi *</label><input type="text" name="judul" class="form-control form-control-sm" required></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Kategori</label><select name="materi_kategori_id" class="form-select form-select-sm"><?php foreach ($kategoriList as $kl): ?><option value="<?= (int) $kl['id'] ?>"><?= e($kl['nama']) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-6"><label class="form-label small fw-semibold">Agenda Terkait</label><select name="agenda_id" class="form-select form-select-sm"><option value="">-- Umum --</option><?php foreach ($agendas as $ag): ?><option value="<?= (int) $ag['id'] ?>"><?= e($ag['nama_agenda']) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-6"><label class="form-label small fw-semibold">Narasumber</label><select name="narasumber_id" class="form-select form-select-sm"><option value="">-- Pilih --</option><?php foreach ($narasumberList as $nr): ?><option value="<?= (int) $nr['id'] ?>"><?= e($nr['nama_lengkap']) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-6"><label class="form-label small fw-semibold">File Materi (PDF/DOC/PPT/XLS/IMG/MP4/ZIP) *</label><input type="file" name="materi_file" class="form-control form-control-sm" required></div>
            <div class="col-md-3"><label class="form-label small fw-semibold">Publikasi</label><select name="status_publikasi" class="form-select form-select-sm"><option value="terbit">Terbit</option><option value="draft">Draft</option></select></div>
            <div class="col-md-3"><label class="form-label small fw-semibold">Mode Akses</label><select name="mode_akses" class="form-select form-select-sm"><option value="publik">Publik (Halaman Depan)</option><option value="semua_peserta">Semua Peserta</option><option value="kategori_tertentu">Kategori Tertentu</option></select></div>
            <div class="col-12"><label class="form-label small fw-semibold">Jika Kategori Tertentu (pilih)</label><select name="target_kategori_ids[]" class="form-select form-select-sm" multiple size="3"><?php foreach ($kategoriPeserta as $kp): ?><option value="<?= (int) $kp['id'] ?>"><?= e($kp['nama']) ?></option><?php endforeach; ?></select></div>
            <div class="col-12 d-flex gap-3 mt-2">
              <div class="form-check"><input class="form-check-input" type="checkbox" name="boleh_dilihat" value="1" checked><label class="form-check-label small">Boleh Dilihat</label></div>
              <div class="form-check"><input class="form-check-input" type="checkbox" name="boleh_diunduh" value="1" checked><label class="form-check-label small">Boleh Diunduh</label></div>
            </div>
            <div class="col-12"><label class="form-label small fw-semibold">Deskripsi</label><textarea name="deskripsi" class="form-control form-control-sm" rows="2"></textarea></div>
          </div>
        </div>
        <div class="modal-footer"><button type="submit" class="btn btn-pmi btn-sm">Unggah Materi</button></div>
<?php endif; ?>

<?php
$matDtUrl = url('/api/materi/datatables');
$matFileBase = url('/file/materi/');
$matActBase = url('/materi/');
$canMatEdit = \App\Core\Rbac::can('materi.edit') ? 'true' : 'false';
$canMatDel = \App\Core\Rbac::can('materi.delete') ? 'true' : 'false';
$extraScripts = '<script>
document.addEventListener("DOMContentLoaded", function() {
  window._materiRows = {};
  window.openEditMateri = function(id) {
    const m = window._materiRows[id];
    if (!m) return;
    document.getElementById("formEditMateri").action = ' . json_encode($matActBase) . ' + id + "/update";
    document.getElementById("emTitle").textContent = m.judul || "";
    document.getElementById("emJudul").value = m.judul || "";
    document.getElementById("emKategori").value = m.materi_kategori_id || "";
    document.getElementById("emAgenda").value = m.agenda_id || "";
    document.getElementById("emNarsum").value = m.narasumber_id || "";
    document.getElementById("emPub").value = m.status_publikasi || "terbit";
    document.getElementById("emMode").value = m.mode_akses || "publik";
    document.getElementById("emLihat").checked = Number(m.boleh_dilihat) === 1;
    document.getElementById("emUnduh").checked = Number(m.boleh_diunduh) === 1;
    document.getElementById("emDesc").value = m.deskripsi || "";
    new bootstrap.Modal(document.getElementById("editMateriModal")).show();
  };

  SimPmi.serverTable("#tblMateri", {
    url: ' . json_encode($matDtUrl) . ',
    columns: [
      { data: null, render: r => `<div class="fw-bold">${SimPmi.esc(r.judul)} <span class="badge bg-light text-dark border">v${Number(r.versi || 1)}</span></div><small class="text-muted">${SimPmi.esc(r.original_name || "-")}</small>` },
      { data: null, render: r => `<div class="small"><div><strong>Kat:</strong> ${SimPmi.esc(r.kategori_nama || "-")}</div><div><strong>Agenda:</strong> ${SimPmi.esc(r.nama_agenda || "-")}</div><div><strong>Narsum:</strong> ${SimPmi.esc(r.narasumber_nama || "-")}</div></div>` },
      { data: "status_publikasi", render: (v, t, r) => `<span class="badge ${SimPmi.statusBadgeClass(v)}">${SimPmi.esc(v)}</span><div class="small text-muted mt-1">${SimPmi.esc(r.mode_akses)}</div>` },
      { data: null, orderable: false, render: r => `<div class="small"><span class="badge bg-info text-dark">Lihat: ${Number(r.total_view || 0)}</span> <span class="badge bg-success">Unduh: ${Number(r.total_download || 0)}</span></div>` },
      { data: null, orderable: false, render: r => {
        window._materiRows[r.id] = r;
        let btns = "";
        if (r.file_uuid) {
          btns += `<a href="' . e($matFileBase) . '${SimPmi.esc(r.file_uuid)}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2">Lihat</a> <a href="' . e($matFileBase) . '${SimPmi.esc(r.file_uuid)}?download=1" class="btn btn-sm btn-outline-success py-0 px-2">Unduh</a> `;
        }
        if (' . $canMatEdit . ') {
          btns += `<button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" onclick="openEditMateri(${Number(r.id)})"><i class="bi bi-pencil"></i></button> `;
        }
        if (' . $canMatDel . ') {
          btns += `<button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="SimPmi.submitPostForm(\'' . e($matActBase) . '${Number(r.id)}/delete\', {}, \'Hapus materi ini?\')"><i class="bi bi-trash"></i></button>`;
        }
        return `<div class="d-flex flex-wrap gap-1">${btns}</div>`;
      }}
    ]
  });
});
</script>';
?>
