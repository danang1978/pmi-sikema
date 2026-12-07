<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
  <h4 class="fw-bold mb-0">Akomodasi & Manajemen Kamar</h4>
  <div class="d-flex gap-2">
    <?php if ($kegiatanId): ?>
      <a href="<?= e(url('/akomodasi/rooming-list-pdf')) ?>" target="_blank" class="btn btn-outline-danger btn-sm"><i class="bi bi-file-pdf me-1"></i>Rooming List PDF (Hotel)</a>
      <?php if (\App\Core\Rbac::can('akomodasi.create')): ?>
        <button class="btn btn-pmi btn-sm" data-bs-toggle="modal" data-bs-target="#addKamarModal"><i class="bi bi-plus-circle me-1"></i>Tambah Kamar</button>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>

<?php if (!$kegiatanId): ?>
  <div class="alert alert-warning">Pilih kegiatan aktif terlebih dahulu.</div>
<?php else: ?>
<div class="row g-3 mb-4">
  <?php if (\App\Core\Rbac::can('akomodasi.edit')): ?>
  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span>Penempatan Peserta ke Kamar (Scan QR)</span>
        <div class="btn-group btn-group-sm">
          <button type="button" id="btnStartAkoScan" class="btn btn-pmi btn-sm">Buka Kamera</button>
          <button type="button" id="btnStopAkoScan" class="btn btn-outline-secondary btn-sm">Stop</button>
        </div>
      </div>
      <div class="card-body">
        <form method="POST" action="<?= e(url('/akomodasi/assign')) ?>" id="formAssignKamar">
          <?= csrf_field() ?>
          <input type="hidden" name="peserta_id" id="akoPesertaId" value="">
          <div class="mb-2">
            <label class="form-label small fw-semibold">1. Pilih Kamar *</label>
            <select name="kamar_id" id="akoKamarId" class="form-select form-select-sm" required>
              <option value="">-- Pilih Kamar Tersedia --</option>
              <?php foreach ($kamarList as $km): ?>
                <option value="<?= (int) $km['id'] ?>">
                  <?= e($km['nama_hotel']) ?> — Kamar <?= e($km['nomor_kamar']) ?> (<?= (int) $km['terisi'] ?>/<?= (int) $km['kapasitas'] ?>, <?= e($km['peruntukan_gender']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-2">
            <label class="form-label small fw-semibold">2. Scan QR / Cari Peserta (Belum dapat kamar: <?= (int) ($belumDapatKamarTotal ?? 0) ?>) *</label>
            <video id="qrAkoVideo" class="w-100 rounded border bg-dark mb-2" style="max-height:180px;display:none;"></video>
            <div class="input-group input-group-sm mb-1">
              <span class="input-group-text bg-white"><i class="bi bi-upc-scan text-pmi"></i></span>
              <input type="text" id="akoScanInput" class="form-control" placeholder="Scan QR / Ketik No. Reg / NIK / Nama" autofocus autocomplete="off">
              <button type="button" id="btnAkoLookup" class="btn btn-pmi"><i class="bi bi-search"></i> Cari</button>
            </div>
            <div class="d-flex flex-wrap justify-content-between gap-2 mt-1">
              <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" id="chkScannerFocusAko" checked>
                <label class="form-check-label small" for="chkScannerFocusAko">Mode Alat Scanner</label>
              </div>
              <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" id="chkAutoAssignAko" checked>
                <label class="form-check-label small" for="chkAutoAssignAko">Auto Tempatkan saat Scan QR</label>
              </div>
            </div>
            <div id="akoLookupResult" class="mt-2 small"></div>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-6"><label class="form-label small fw-semibold">Tgl Check-In *</label><input type="date" name="tanggal_checkin" id="akoTglIn" class="form-control form-control-sm" value="<?= e($activeKegiatan['tanggal_mulai'] ?? date('Y-m-d')) ?>" required></div>
            <div class="col-6"><label class="form-label small fw-semibold">Tgl Check-Out *</label><input type="date" name="tanggal_checkout" id="akoTglOut" class="form-control form-control-sm" value="<?= e($activeKegiatan['tanggal_selesai'] ?? date('Y-m-d')) ?>" required></div>
          </div>
          <button type="submit" class="btn btn-pmi btn-sm w-100"><i class="bi bi-door-open me-1"></i>Tempatkan di Kamar</button>
        </form>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <div class="<?= \App\Core\Rbac::can('akomodasi.edit') ? 'col-lg-7' : 'col-12' ?>">
    <div class="card h-100">
      <div class="card-header">Daftar Kamar & Kapasitas (<?= count($kamarList) ?> kamar)</div>
      <div class="card-body table-responsive">
        <table class="table table-sm table-hover align-middle">
          <thead><tr><th>Hotel & Lokasi</th><th>No. Kamar</th><th>Gender</th><th>Terisi / Kapasitas</th><th>Status</th></tr></thead>
          <tbody>
            <?php if (empty($kamarList)): ?><tr><td colspan="5" class="text-muted text-center py-3">Belum ada kamar ditambahkan.</td></tr>
            <?php else: foreach ($kamarList as $km): ?>
              <tr>
                <td class="small"><strong><?= e($km['nama_hotel']) ?></strong><br><?= e($km['gedung'] ?: '-') ?> Lt. <?= e($km['lantai'] ?: '-') ?></td>
                <td class="fw-bold"><?= e($km['nomor_kamar']) ?><br><small class="text-muted"><?= e($km['jenis_nama'] ?? '') ?></small></td>
                <td><span class="badge bg-light text-dark border"><?= e($km['peruntukan_gender']) ?></span></td>
                <td><strong><?= (int) $km['terisi'] ?></strong> / <?= (int) $km['kapasitas'] ?></td>
                <td><span class="badge <?= (int) $km['terisi'] >= (int) $km['kapasitas'] ? 'bg-danger' : 'bg-success' ?>"><?= (int) $km['terisi'] >= (int) $km['kapasitas'] ? 'Penuh' : 'Tersedia' ?></span></td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header">Daftar Penghuni Kamar (Rooming List Aktif)</div>
  <div class="card-body table-responsive">
    <table id="tblAkomodasi" class="table table-hover table-sm align-middle w-100">
      <thead><tr><th>Hotel &amp; Kamar</th><th>Peserta</th><th>Asal PMI</th><th>Periode</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody></tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php if (\App\Core\Rbac::can('akomodasi.create') && $kegiatanId): ?>
<div class="modal fade" id="addKamarModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="<?= e(url('/akomodasi/kamar/store')) ?>">
        <?= csrf_field() ?>
        <div class="modal-header"><h6 class="modal-title fw-bold">Tambah Kamar Akomodasi</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="mb-2">
            <label class="form-label small fw-semibold">Hotel *</label>
            <select name="hotel_id" class="form-select form-select-sm" required>
              <?php foreach ($hotels as $h): ?><option value="<?= (int) $h['id'] ?>"><?= e($h['nama_hotel']) ?> (<?= e($h['kota'] ?? '') ?>)</option><?php endforeach; ?>
            </select>
            <?php if (empty($hotels)): ?><small class="text-danger">Tambahkan data Hotel di Master Data terlebih dahulu.</small><?php endif; ?>
          </div>
          <div class="row g-2">
            <div class="col-6"><label class="form-label small fw-semibold">Nomor Kamar *</label><input type="text" name="nomor_kamar" class="form-control form-control-sm" required></div>
            <div class="col-6"><label class="form-label small fw-semibold">Jenis Kamar</label><select name="jenis_kamar_id" class="form-select form-select-sm"><?php foreach ($jenisKamar as $jk): ?><option value="<?= (int) $jk['id'] ?>"><?= e($jk['nama']) ?></option><?php endforeach; ?></select></div>
            <div class="col-4"><label class="form-label small fw-semibold">Gedung</label><input type="text" name="gedung" class="form-control form-control-sm"></div>
            <div class="col-4"><label class="form-label small fw-semibold">Lantai</label><input type="text" name="lantai" class="form-control form-control-sm"></div>
            <div class="col-4"><label class="form-label small fw-semibold">Kapasitas *</label><input type="number" name="kapasitas" class="form-control form-control-sm" value="2" min="1" required></div>
            <div class="col-6"><label class="form-label small fw-semibold">Peruntukan Gender</label><select name="peruntukan_gender" class="form-select form-select-sm"><option value="campur">Ikuti Aturan Kegiatan</option><option value="L">Khusus Laki-laki</option><option value="P">Khusus Perempuan</option><option value="vip">VIP / Narasumber</option></select></div>
            <div class="col-6"><label class="form-label small fw-semibold">Tempat Tidur</label><input type="text" name="jenis_tempat_tidur" class="form-control form-control-sm" value="Twin"></div>
          </div>
        </div>
        <div class="modal-footer"><button type="submit" class="btn btn-pmi btn-sm">Simpan Kamar</button></div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<?php
$akoDtUrl = url('/api/akomodasi/datatables');
$akoActBase = url('/akomodasi/penghuni/');
$akoLookupUrl = url('/akomodasi/lookup');
$akoAssignUrl = url('/akomodasi/assign');
$canAkoEdit = \App\Core\Rbac::can('akomodasi.edit') ? 'true' : 'false';
$extraScripts = '<script src="https://unpkg.com/@zxing/library@0.21.3/umd/index.min.js"></script>
<script src="' . e(url('/assets/js/qr-scanner.js')) . '"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
  SimPmi.serverTable("#tblAkomodasi", {
    url: ' . json_encode($akoDtUrl) . ',
    order: [[0, "asc"]],
    columns: [
      { data: null, render: r => `<div class="small"><strong>${SimPmi.esc(r.nama_hotel)}</strong><br>Kamar ${SimPmi.esc(r.nomor_kamar)}</div>` },
      { data: null, render: r => `<strong>${SimPmi.esc(r.snapshot_nama)}</strong> (${SimPmi.esc(r.snapshot_jenis_kelamin)})<br><small class="text-muted">${SimPmi.esc(r.no_registrasi)}</small>` },
      { data: "pmi_nama", render: v => `<span class="small">${SimPmi.esc(v || "-")}</span>` },
      { data: null, render: r => `<span class="small">${SimPmi.esc(r.tanggal_checkin)} - ${SimPmi.esc(r.tanggal_checkout)}</span>` },
      { data: "status_huni", render: v => `<span class="badge ${SimPmi.statusBadgeClass(v)}">${SimPmi.esc(v)}</span>` },
      { data: null, orderable: false, render: r => {
        if (!' . $canAkoEdit . ') return "-";
        let btns = "";
        if (r.status_huni === "terjadwal") {
          btns += `<button type="button" class="btn btn-sm btn-success py-0 px-2" onclick="SimPmi.submitPostForm(\'' . e($akoActBase) . '${Number(r.id)}\', { aksi: \'checkin\' })">Check-In</button> `;
        } else if (r.status_huni === "checkin") {
          btns += `<button type="button" class="btn btn-sm btn-warning py-0 px-2" onclick="SimPmi.submitPostForm(\'' . e($akoActBase) . '${Number(r.id)}\', { aksi: \'checkout\' })">Check-Out</button> `;
        }
        btns += `<button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="SimPmi.submitPostForm(\'' . e($akoActBase) . '${Number(r.id)}\', { aksi: \'batal\' }, \'Batalkan penempatan kamar?\')">Batal</button>`;
        return `<div class="d-flex gap-1">${btns}</div>`;
      }}
    ]
  });

  const akoIn = document.getElementById("akoScanInput");
  const akoBtn = document.getElementById("btnAkoLookup");
  const akoBox = document.getElementById("akoLookupResult");
  const akoPid = document.getElementById("akoPesertaId");
  const akoKamar = document.getElementById("akoKamarId");
  const akoFocus = document.getElementById("chkScannerFocusAko");
  const akoAuto = document.getElementById("chkAutoAssignAko");
  let akoCtrl = null;

  window.selectAkoPeserta = function(p) {
    if (akoPid) akoPid.value = p.peserta_id;
    if (p.tanggal_datang && document.getElementById("akoTglIn")) document.getElementById("akoTglIn").value = p.tanggal_datang;
    if (p.tanggal_pulang && document.getElementById("akoTglOut")) document.getElementById("akoTglOut").value = p.tanggal_pulang;
    if (akoBox) {
      akoBox.innerHTML = `<div class="border border-success bg-success-subtle rounded p-2 d-flex align-items-center gap-2">
        <img src="${SimPmi.esc(p.foto_url)}" width="36" height="42" class="rounded border object-fit-cover">
        <div class="flex-grow-1">
          <div class="fw-bold text-success">${SimPmi.esc(p.snapshot_nama)} (${SimPmi.esc(p.snapshot_jenis_kelamin)})</div>
          <div class="text-muted">${SimPmi.esc(p.no_registrasi)} &bull; ${SimPmi.esc(p.pmi_nama || "-")}</div>
          ${p.kamar_aktif ? `<span class="badge bg-warning text-dark">Sudah di: ${SimPmi.esc(p.kamar_aktif)}</span>` : ""}
        </div>
      </div>`;
    }
  };

  async function lookupAko(q, source = "manual") {
    if (!q || !akoBox) return;
    akoBox.innerHTML = `<div class="text-muted">Mencari peserta...</div>`;
    try {
      const res = await SimPmi.apiFetch(' . json_encode($akoLookupUrl) . ' + "?q=" + encodeURIComponent(q));
      const rows = res.data || [];
      const isExactQr = /^[a-f0-9]{32,64}$/i.test(q) || source === "scanner";
      if (rows.length === 1) {
        const single = rows[0];
        window.selectAkoPeserta(single);
        if (isExactQr && akoAuto?.checked && !single.kamar_aktif) {
          if (!akoKamar?.value) {
            Swal.fire({ icon: "warning", title: "Pilih Kamar Terlebih Dahulu", text: `Peserta ${single.snapshot_nama} siap ditempatkan. Pilih kamar lalu klik Tempatkan.` });
            return;
          }
          document.getElementById("formAssignKamar")?.submit();
        }
        if (isExactQr) akoCtrl?.refocus(true);
        return;
      }
      let html = `<div class="list-group">`;
      rows.forEach((p, idx) => {
        window._akoChoices = window._akoChoices || {};
        window._akoChoices[p.peserta_id] = p;
        html += `<button type="button" class="list-group-item list-group-item-action py-1 px-2 d-flex justify-content-between align-items-center" onclick="window.selectAkoPeserta(window._akoChoices[${Number(p.peserta_id)}])">
          <span><strong>${SimPmi.esc(p.snapshot_nama)}</strong> (${SimPmi.esc(p.snapshot_jenis_kelamin)})<br><small class="text-muted">${SimPmi.esc(p.no_registrasi)} | ${SimPmi.esc(p.pmi_nama || "-")}</small></span>
          ${p.kamar_aktif ? `<span class="badge bg-warning text-dark">${SimPmi.esc(p.kamar_aktif)}</span>` : `<span class="badge bg-primary">Pilih</span>`}
        </button>`;
      });
      html += `</div>`;
      akoBox.innerHTML = html;
    } catch (e) {
      if (akoPid) akoPid.value = "";
      akoBox.innerHTML = `<div class="alert alert-danger py-1 px-2 mb-0">${SimPmi.esc(e.message)}</div>`;
      if (source === "scanner" || source === "enter") akoCtrl?.refocus(true);
    }
  }

  document.getElementById("formAssignKamar")?.addEventListener("submit", function(e) {
    if (!akoPid?.value) {
      e.preventDefault();
      Swal.fire({ icon: "warning", title: "Peserta Belum Dipilih", text: "Silakan scan QR atau cari lalu pilih peserta terlebih dahulu." });
    }
  });

  if (akoIn) {
    akoCtrl = SimQrScanner.attachHardwareScanner(akoIn, {
      searchBtn: akoBtn,
      focusToggleEl: akoFocus,
      autoInputMinLen: 2,
      onScan: (val, src) => lookupAko(val, src),
      onAutoSearch: (val) => lookupAko(val, "auto")
    });
  }

  document.getElementById("btnStartAkoScan")?.addEventListener("click", () => {
    const v = document.getElementById("qrAkoVideo");
    if (!v) return;
    v.style.display = "block";
    SimQrScanner.start("qrAkoVideo", token => {
      if (akoIn) akoIn.value = token;
      lookupAko(token, "scanner");
    });
  });
  document.getElementById("btnStopAkoScan")?.addEventListener("click", () => {
    SimQrScanner.stop();
    const v = document.getElementById("qrAkoVideo");
    if (v) v.style.display = "none";
  });
});
</script>';
?>
