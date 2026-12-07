<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
  <h4 class="fw-bold mb-0">Daftar Peserta Kegiatan</h4>
  <div class="d-flex gap-2">
    <?php if (\App\Core\Rbac::can('peserta.create')): ?>
      <button class="btn btn-pmi btn-sm" data-bs-toggle="modal" data-bs-target="#addPesertaModal">
        <i class="bi bi-person-plus me-1"></i>Tambah Peserta Manual
      </button>
    <?php endif; ?>
  </div>
</div>

<?php if (!$kegiatanId): ?>
  <div class="alert alert-warning">Silakan pilih atau buat kegiatan terlebih dahulu pada menu Kegiatan.</div>
<?php else: ?>
  <div class="card mb-3">
    <div class="card-body py-2">
      <div class="row g-2 align-items-center">
        <?php if (!$isKabScoped): ?>
          <div class="col-md-4">
            <select id="filterKab" class="form-select form-select-sm">
              <option value="">-- Semua PMI Kabupaten/Kota --</option>
              <?php foreach ($pmiList as $pmi): ?>
                <option value="<?= (int) $pmi['id'] ?>"><?= e($pmi['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        <?php endif; ?>
        <div class="col-md-3">
          <select id="filterKat" class="form-select form-select-sm">
            <option value="">-- Semua Kategori --</option>
            <?php foreach ($kategoriList as $kat): ?>
              <option value="<?= (int) $kat['id'] ?>"><?= e($kat['nama']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <select id="filterStatus" class="form-select form-select-sm">
            <option value="">-- Semua Status --</option>
            <option value="menunggu">Menunggu</option>
            <option value="terverifikasi">Terverifikasi</option>
            <option value="perlu_perbaikan">Perlu Perbaikan</option>
            <option value="disetujui">Disetujui</option>
            <option value="ditolak">Ditolak</option>
          </select>
        </div>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-body table-responsive">
      <table id="tblPeserta" class="table table-hover table-sm w-100 align-middle">
        <thead>
          <tr>
            <th>No. Reg &amp; NIK</th>
            <th>Nama Peserta</th>
            <th>Asal PMI</th>
            <th>Kategori</th>
            <th>Jalur</th>
            <th>Dokumen</th>
            <th>Status</th>
            <th>Check-In</th>
            <th>Aksi</th>
          </tr>
        </thead>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php if (\App\Core\Rbac::can('peserta.create') && $kegiatanId): ?>
<div class="modal fade" id="addPesertaModal" tabindex="-1">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <form id="formManualPeserta" method="POST" action="<?= e(url('/peserta/store')) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="orang_id" value="">
        <div class="modal-header">
          <h6 class="modal-title fw-bold">Pendaftaran Peserta Manual</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="d-flex flex-wrap justify-content-between align-items-center bg-pmi-soft p-2 rounded mb-3 gap-2">
            <div class="small">
              <strong>Langkah 1:</strong> Cek apakah peserta sudah ada di Database Induk PMI (NIK) sebelum membuat data baru.
            </div>
            <button type="button" class="btn btn-pmi btn-sm" data-bs-toggle="modal" data-bs-target="#modalCariOrang">
              <i class="bi bi-search me-1"></i>CARI DATABASE PESERTA
            </button>
          </div>
          <div id="selectedOrangBanner" class="alert alert-success small d-none"></div>

          <div class="row g-2">
            <div class="col-md-3"><label class="form-label small fw-semibold">NIK *</label><input type="text" name="nik" class="form-control form-control-sm" required></div>
            <div class="col-md-5"><label class="form-label small fw-semibold">Nama Lengkap *</label><input type="text" name="nama_lengkap" class="form-control form-control-sm" required></div>
            <div class="col-md-2"><label class="form-label small fw-semibold">JK *</label><select name="jenis_kelamin" class="form-select form-select-sm"><option value="L">Laki-laki</option><option value="P">Perempuan</option></select></div>
            <div class="col-md-2">
              <label class="form-label small fw-semibold">Asal PMI *</label>
              <select name="pmi_kabupaten_id" class="form-select form-select-sm" <?= $isKabScoped ? 'disabled' : '' ?> required>
                <option value="">-- Pilih PMI --</option>
                <?php foreach ($pmiList as $pmi): ?>
                  <option value="<?= (int) $pmi['id'] ?>" <?= ($isKabScoped && (int) $myKabId === (int) $pmi['id']) ? 'selected' : '' ?>><?= e($pmi['nama']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4"><label class="form-label small fw-semibold">No. HP / WhatsApp</label><input type="text" name="no_hp" class="form-control form-control-sm"></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Email</label><input type="email" name="email" class="form-control form-control-sm"></div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Jabatan</label>
              <select name="jabatan_id" class="form-select form-select-sm">
                <option value="">-- Pilih --</option>
                <?php foreach ($jabatanList as $j): ?><option value="<?= (int) $j['id'] ?>"><?= e($j['nama']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-semibold">Kategori Peserta *</label>
              <select name="kategori_peserta_id" class="form-select form-select-sm" required>
                <?php foreach ($kategoriList as $kat): ?><option value="<?= (int) $kat['id'] ?>"><?= e($kat['nama']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-semibold">Jenis Peserta</label>
              <select name="jenis_peserta_id" class="form-select form-select-sm">
                <option value="">-- Pilih --</option>
                <?php foreach ($jenisList as $jn): ?><option value="<?= (int) $jn['id'] ?>"><?= e($jn['nama']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-semibold">Ukuran Kaos</label>
              <select name="ukuran_kaos_id" class="form-select form-select-sm">
                <option value="">-- Pilih --</option>
                <?php foreach ($kaosList as $uk): ?><option value="<?= (int) $uk['id'] ?>"><?= e($uk['nama']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3 d-flex align-items-end">
              <div class="form-check mb-1"><input class="form-check-input" type="checkbox" name="butuh_kamar" value="1" id="chkKamar"><label class="form-check-label small" for="chkKamar">Butuh Kamar / Menginap</label></div>
            </div>
            <div class="col-md-3"><label class="form-label small fw-semibold">Tanggal Datang</label><input type="date" name="tanggal_datang" class="form-control form-control-sm"></div>
            <div class="col-md-3"><label class="form-label small fw-semibold">Tanggal Pulang</label><input type="date" name="tanggal_pulang" class="form-control form-control-sm"></div>
            <div class="col-md-3"><label class="form-label small fw-semibold">Foto Peserta (JPG/PNG)</label><input type="file" name="foto_peserta" accept="image/jpeg,image/png" class="form-control form-control-sm"></div>
            <div class="col-md-3"><label class="form-label small fw-semibold">Surat Tugas (PDF)</label><input type="file" name="surat_tugas" accept="application/pdf" class="form-control form-control-sm"></div>
          </div>
        </div>
        <div class="modal-footer"><button type="submit" class="btn btn-pmi btn-sm">Daftarkan Peserta</button></div>
      </form>
    </div>
  </div>
</div>
<?php require dirname(__DIR__, 2) . '/components/modal_cari_orang.php'; ?>
<?php endif; ?>

<?php
$dtUrl = url('/api/peserta/datatables');
$detailBase = url('/peserta/');
$orangSearchUrl = url('/api/orang/search');
$orangDupUrl = url('/api/orang/check-duplicate');
$extraScripts = '<script src="' . e(url('/assets/js/orang-search.js')) . '"></script><script>
document.addEventListener("DOMContentLoaded", function() {
  if (document.getElementById("tblPeserta")) {
    const dt = jQuery("#tblPeserta").DataTable({
      processing: true,
      serverSide: true,
      ajax: {
        url: "' . e($dtUrl) . '",
        data: function(d) {
          d.filter_kab = document.getElementById("filterKab")?.value || "";
          d.filter_kategori = document.getElementById("filterKat")?.value || "";
          d.filter_status = document.getElementById("filterStatus")?.value || "";
        }
      },
      columns: [
        { data: null, render: r => `<code>${r.no_registrasi}</code><br><small class="text-pmi fw-semibold">${r.nik}</small>` },
        { data: null, render: r => `<strong>${r.snapshot_nama}</strong><br><small class="text-muted">JK: ${r.snapshot_jenis_kelamin}</small>` },
        { data: "pmi_nama", defaultContent: "-" },
        { data: null, render: r => `<span class="badge" style="background:${r.warna_badge || "#C8102E"}">${r.kategori_nama || "-"}</span>` },
        { data: "jalur_pendaftaran" },
        { data: "status_verifikasi_dokumen" },
        { data: "status_pendaftaran" },
        { data: "status_checkin" },
        { data: null, orderable: false, render: r => `<a href="' . e($detailBase) . '${r.id}" class="btn btn-sm btn-outline-primary py-0 px-2">Detail</a>` }
      ]
    });
    ["filterKab","filterKat","filterStatus"].forEach(id => {
      document.getElementById(id)?.addEventListener("change", () => dt.ajax.reload());
    });
  }
  if (document.getElementById("formManualPeserta")) {
    OrangSearch.init({
      searchUrl: "' . e($orangSearchUrl) . '",
      dupCheckUrl: "' . e($orangDupUrl) . '",
      formSelector: "#formManualPeserta"
    });
  }
});
</script>';
?>
