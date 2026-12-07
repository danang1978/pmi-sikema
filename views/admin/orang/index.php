<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
  <div>
    <h4 class="fw-bold mb-0">Database Induk Peserta (Master NIK)</h4>
    <small class="text-muted">Satu identitas permanen berbasis NIK untuk seluruh kegiatan PMI Provinsi Jawa Tengah.</small>
  </div>
  <div class="d-flex gap-2">
    <?php if (\App\Core\Rbac::can('orang.merge')): ?>
      <a href="<?= e(url('/orang/merge')) ?>" class="btn btn-outline-warning btn-sm"><i class="bi bi-diagram-2 me-1"></i>Gabung Data Ganda</a>
    <?php endif; ?>
    <?php if (\App\Core\Rbac::can('orang.create')): ?>
      <button class="btn btn-pmi btn-sm" data-bs-toggle="modal" data-bs-target="#addOrangModal"><i class="bi bi-person-plus me-1"></i>Tambah Peserta Induk</button>
    <?php endif; ?>
  </div>
</div>

<div class="card mb-3">
  <div class="card-body">
    <form id="formFilterOrang" method="GET" action="<?= e(url('/orang')) ?>" class="row g-2">
      <div class="col-md-3">
        <input type="text" id="fltNik" name="nik" class="form-control form-control-sm" value="<?= e($filters['nik']) ?>" placeholder="Cari NIK (16 digit)">
      </div>
      <div class="col-md-3">
        <input type="text" id="fltNama" name="nama_lengkap" class="form-control form-control-sm" value="<?= e($filters['nama_lengkap']) ?>" placeholder="Cari Nama Lengkap (sebagian)">
      </div>
      <?php if (!$isKabScoped): ?>
        <div class="col-md-3">
          <select id="fltPmi" name="pmi_kabupaten_id" class="form-select form-select-sm">
            <option value="">-- Semua PMI Kab/Kota --</option>
            <?php foreach ($pmiList as $pmi): ?>
              <option value="<?= (int) $pmi['id'] ?>" <?= (string) $filters['pmi_kabupaten_id'] === (string) $pmi['id'] ? 'selected' : '' ?>><?= e($pmi['nama']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      <?php endif; ?>
      <div class="col-md-1">
        <select id="fltJk" name="jenis_kelamin" class="form-select form-select-sm">
          <option value="">JK</option>
          <option value="L" <?= $filters['jenis_kelamin'] === 'L' ? 'selected' : '' ?>>L</option>
          <option value="P" <?= $filters['jenis_kelamin'] === 'P' ? 'selected' : '' ?>>P</option>
        </select>
      </div>
      <div class="col-md-2 d-flex gap-1">
        <button type="submit" class="btn btn-pmi btn-sm flex-fill"><i class="bi bi-search"></i> Cari</button>
        <a href="<?= e(url('/orang')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-body table-responsive">
    <table id="tblOrang" class="table table-hover table-sm align-middle w-100">
      <thead>
        <tr>
          <th>NIK</th>
          <th>Peserta</th>
          <th>Asal PMI</th>
          <th>Jabatan</th>
          <th>Kontak</th>
          <th>Total Kegiatan</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody></tbody>
    </table>
  </div>
</div>

<?php if (\App\Core\Rbac::can('orang.create')): ?>
<div class="modal fade" id="addOrangModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form method="POST" action="<?= e(url('/orang/store')) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="modal-header"><h6 class="modal-title fw-bold">Tambah Identitas Baru di Database Induk</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="row g-2">
            <div class="col-md-8"><label class="form-label small fw-semibold">Nama Lengkap *</label><input type="text" name="nama_lengkap" class="form-control form-control-sm" value="<?= e(old('nama_lengkap')) ?>" required></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Jenis Kelamin *</label><select name="jenis_kelamin" class="form-select form-select-sm"><option value="L">Laki-laki</option><option value="P">Perempuan</option></select></div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Asal PMI Kabupaten/Kota</label>
              <select name="pmi_kabupaten_id" class="form-select form-select-sm" <?= $isKabScoped ? 'disabled' : '' ?>>
                <option value="">-- Pilih PMI --</option>
                <?php foreach ($pmiList as $pmi): ?>
                  <option value="<?= (int) $pmi['id'] ?>" <?= ($isKabScoped && (int) $myKabId === (int) $pmi['id']) ? 'selected' : '' ?>><?= e($pmi['nama']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6"><label class="form-label small fw-semibold">NIK (Identitas Unik) *</label><input type="text" name="nik" class="form-control form-control-sm" value="<?= e(old('nik')) ?>" required></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Tempat Lahir</label><input type="text" name="tempat_lahir" class="form-control form-control-sm"></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Tanggal Lahir</label><input type="date" name="tanggal_lahir" class="form-control form-control-sm"></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">No. HP / WhatsApp</label><input type="text" name="no_hp" class="form-control form-control-sm"></div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Jabatan Master</label>
              <select name="jabatan_id" class="form-select form-select-sm">
                <option value="">-- Pilih Jabatan --</option>
                <?php foreach ($jabatanList as $j): ?><option value="<?= (int) $j['id'] ?>"><?= e($j['nama']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6"><label class="form-label small fw-semibold">Keterangan Jabatan</label><input type="text" name="jabatan_teks" class="form-control form-control-sm"></div>
            <div class="col-md-6"><label class="form-label small fw-semibold">Email</label><input type="email" name="email" class="form-control form-control-sm"></div>
            <div class="col-md-6"><label class="form-label small fw-semibold">Foto Profil (JPG/PNG)</label><input type="file" name="foto_profil" accept="image/jpeg,image/png" class="form-control form-control-sm"></div>
            <div class="col-12"><label class="form-label small fw-semibold">Alamat</label><textarea name="alamat" class="form-control form-control-sm" rows="2"></textarea></div>
            <div class="col-12 mt-2">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="confirm_new" value="1" id="chkConfirmNew">
                <label class="form-check-label small" for="chkConfirmNew">Saya sudah memastikan orang ini belum terdaftar (lewati peringatan duplikasi jika nama mirip).</label>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer"><button type="submit" class="btn btn-pmi btn-sm">Simpan ke Database Induk</button></div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<?php
$orangDtUrl = url('/api/orang/datatables');
$orangDetailUrl = url('/orang/');
$extraScripts = '<script>
document.addEventListener("DOMContentLoaded", function() {
  const dt = SimPmi.serverTable("#tblOrang", {
    url: ' . json_encode($orangDtUrl) . ',
    order: [[1, "asc"]],
    extraData: function(d) {
      d.nik = document.getElementById("fltNik")?.value || "";
      d.nama_lengkap = document.getElementById("fltNama")?.value || "";
      d.pmi_kabupaten_id = document.getElementById("fltPmi")?.value || "";
      d.jenis_kelamin = document.getElementById("fltJk")?.value || "";
    },
    columns: [
      { data: null, render: r => `<span class="badge bg-pmi-soft text-pmi fw-bold">${SimPmi.esc(r.nik_display)}</span>` },
      { data: null, render: r => `<div class="d-flex align-items-center gap-2"><img src="${SimPmi.esc(r.foto_url)}" width="36" height="36" class="rounded object-fit-cover border"><div><div class="fw-semibold">${SimPmi.esc(r.nama_lengkap)}</div><small class="text-muted">JK: ${SimPmi.esc(r.jenis_kelamin)}</small></div></div>` },
      { data: "pmi_nama", render: v => `<span class="small">${SimPmi.esc(v || "-")}</span>` },
      { data: "jabatan_display", render: v => `<span class="small">${SimPmi.esc(v || "-")}</span>` },
      { data: "no_hp_display", render: v => `<span class="small">${SimPmi.esc(v || "-")}</span>` },
      { data: "total_kegiatan", render: v => `<span class="badge bg-secondary">${Number(v || 0)} kegiatan</span>` },
      { data: null, orderable: false, render: r => `<a href="' . e($orangDetailUrl) . '${Number(r.id)}" class="btn btn-sm btn-outline-primary py-0 px-2"><i class="bi bi-eye"></i> Profil &amp; Riwayat</a>` }
    ]
  });
  document.getElementById("formFilterOrang")?.addEventListener("submit", function(e) {
    e.preventDefault();
    dt?.ajax.reload();
  });
  ["fltPmi", "fltJk"].forEach(id => document.getElementById(id)?.addEventListener("change", () => dt?.ajax.reload()));
});
</script>';
?>
