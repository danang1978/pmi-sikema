<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="fw-bold mb-0">Registrasi Ulang / Check-In Peserta</h4>
</div>

<?php if (!$kegiatanId): ?>
  <div class="alert alert-warning">Pilih kegiatan aktif terlebih dahulu.</div>
<?php else: ?>
<div class="row g-2 mb-3">
  <div class="col-6 col-md-3"><div class="stat-card py-2"><div class="small text-muted">Total Peserta</div><div class="fs-4 fw-bold"><?= (int) $stats['total'] ?></div></div></div>
  <div class="col-6 col-md-3"><div class="stat-card py-2"><div class="small text-muted">Sudah Hadir</div><div class="fs-4 fw-bold text-success"><?= (int) $stats['hadir'] ?></div></div></div>
  <div class="col-6 col-md-3"><div class="stat-card py-2"><div class="small text-muted">Belum Hadir</div><div class="fs-4 fw-bold text-warning"><?= (int) $stats['belum'] ?></div></div></div>
  <div class="col-6 col-md-3"><div class="stat-card py-2"><div class="small text-muted">Dibatalkan</div><div class="fs-4 fw-bold text-danger"><?= (int) $stats['batal'] ?></div></div></div>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-camera-video me-1 text-pmi"></i>Scan QR Kamera / Input Manual</span>
        <div class="btn-group btn-group-sm">
          <button type="button" id="btnStartScan" class="btn btn-pmi btn-sm">Mulai Kamera</button>
          <button type="button" id="btnStopScan" class="btn btn-outline-secondary btn-sm">Stop</button>
        </div>
      </div>
      <div class="card-body">
        <video id="qrVideo" class="w-100 rounded border bg-dark mb-2" style="max-height:220px;display:none;"></video>
        <div class="input-group input-group-sm mb-2">
          <span class="input-group-text bg-white"><i class="bi bi-upc-scan text-pmi"></i></span>
          <input type="text" id="checkinSearchInput" class="form-control" placeholder="Scan QR / Ketik No. Registrasi / NIK / Nama / PMI" autofocus autocomplete="off">
          <button type="button" id="btnCheckinLookup" class="btn btn-pmi"><i class="bi bi-search"></i> Cari</button>
        </div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2">
          <div class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" id="chkScannerFocusReg" checked>
            <label class="form-check-label small fw-semibold" for="chkScannerFocusReg">Mode Alat Scanner (Auto-Focus)</label>
          </div>
          <div class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" id="chkAutoCheckinQr" checked>
            <label class="form-check-label small fw-semibold" for="chkAutoCheckinQr">Auto Check-In saat Scan QR</label>
          </div>
        </div>
        <small class="text-muted d-block mt-1">Kursor otomatis fokus di kotak pencarian. Scan QR dengan alat scanner atau ketik nama untuk mencari otomatis.</small>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header">Hasil Pencarian & Konfirmasi Kedatangan</div>
      <div class="card-body" id="checkinResultBox">
        <div class="empty-state py-4"><i class="bi bi-qr-code"></i>Scan QR Code atau cari peserta untuk memproses Check-In.</div>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header">Daftar Status Registrasi Ulang</div>
  <div class="card-body table-responsive">
    <table id="tblRegistrasi" class="table table-hover table-sm align-middle w-100">
      <thead><tr><th>No. Reg / NIK</th><th>Peserta</th><th>Asal PMI &amp; Kategori</th><th>Dokumen &amp; Daftar</th><th>Check-In</th><th>Waktu &amp; Petugas</th><th>Aksi</th></tr></thead>
      <tbody></tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php
$canRegCreate = \App\Core\Rbac::can('registrasi.create') ? 'true' : 'false';
$canRegApprove = \App\Core\Rbac::can('registrasi.approve') ? 'true' : 'false';
$regDtUrl = url('/api/registrasi/datatables');
$regCheckinUrl = url('/registrasi-ulang/checkin');
$regCancelPrefix = url('/registrasi-ulang/');
$extraScripts = '<script src="https://unpkg.com/@zxing/library@0.21.3/umd/index.min.js"></script>
<script src="' . e(url('/assets/js/qr-scanner.js')) . '"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
  SimPmi.serverTable("#tblRegistrasi", {
    url: ' . json_encode($regDtUrl) . ',
    columns: [
      { data: null, render: r => `<code>${SimPmi.esc(r.no_registrasi)}</code><br><small class="text-pmi">${SimPmi.esc(r.nik)}</small>` },
      { data: "snapshot_nama", render: v => `<span class="fw-semibold">${SimPmi.esc(v)}</span>` },
      { data: null, render: r => `<div class="small">${SimPmi.esc(r.pmi_nama || "-")}<br><span class="text-muted">${SimPmi.esc(r.kategori_nama || "-")}</span></div>` },
      { data: null, render: r => `<span class="badge ${SimPmi.statusBadgeClass(r.status_verifikasi_dokumen)}">Dok: ${SimPmi.esc(r.status_verifikasi_dokumen)}</span><br><span class="badge ${SimPmi.statusBadgeClass(r.status_pendaftaran)}">Daftar: ${SimPmi.esc(r.status_pendaftaran)}</span>` },
      { data: "status_checkin", render: v => `<span class="badge ${SimPmi.statusBadgeClass(v)}">${SimPmi.esc(v)}</span>` },
      { data: null, render: r => `<div class="small">${SimPmi.esc(r.waktu_checkin || "-")}<br><span class="text-muted">${SimPmi.esc(r.petugas_nama || "")}</span></div>` },
      { data: null, orderable: false, render: r => {
        if (r.status_checkin !== "sudah_hadir" && ' . $canRegCreate . ') {
          if (r.status_verifikasi_dokumen === "terverifikasi") {
            return `<button type="button" class="btn btn-sm btn-success py-0 px-2" onclick="doCheckin(${Number(r.peserta_id)}, \'manual\', false)">Check-In</button>`;
          }
          return `<span class="badge bg-secondary">Dokumen Belum Terverifikasi</span>`;
        }
        if (r.status_checkin === "sudah_hadir" && ' . $canRegApprove . ') {
          return `<button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="SimPmi.submitPostForm(\'' . e($regCancelPrefix) . '${Number(r.peserta_id)}/cancel\', { alasan: \'Dibatalkan oleh petugas registrasi\' }, \'Batalkan status check-in peserta ini?\')">Batalkan</button>`;
        }
        return "-";
      }}
    ]
  });

  const box = document.getElementById("checkinResultBox");
  const inp = document.getElementById("checkinSearchInput");
  const btnCari = document.getElementById("btnCheckinLookup");
  const focusToggle = document.getElementById("chkScannerFocusReg");
  const autoCheckinToggle = document.getElementById("chkAutoCheckinQr");
  let scannerCtrl = null;

  async function lookup(q, source = "manual") {
    if (!q) return;
    box.innerHTML = `<div class="text-center py-4"><div class="spinner-border spinner-border-sm text-danger"></div> Mencari...</div>`;
    try {
      const res = await SimPmi.apiFetch("' . e(url('/registrasi-ulang/lookup')) . '?q=" + encodeURIComponent(q));
      const rows = res.data || [];

      // Jika scan QR/alat menghasilkan tepat 1 peserta yang dokumen terverifikasi, disetujui, dan belum check-in, langsung proses otomatis
      const isExactQr = /^[a-f0-9]{32,64}$/i.test(q) || source === "scanner";
      if (isExactQr && autoCheckinToggle?.checked && rows.length === 1) {
        const single = rows[0];
        if (single.status_checkin !== "sudah_hadir" && single.status_verifikasi_dokumen === "terverifikasi" && single.status_pendaftaran === "disetujui") {
          await doCheckin(single.peserta_id, "qr", false, "", true);
          return;
        }
      }

      let html = "";
      rows.forEach(p => {
        const badgeColor = p.status_checkin === "sudah_hadir" ? "bg-success" : "bg-warning text-dark";
        const docOk = p.status_verifikasi_dokumen === "terverifikasi";
        const docBadge = docOk ? "bg-success" : "bg-danger";
        html += `
          <div class="border rounded p-3 mb-2 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-3">
              <img src="${p.foto_url}" width="60" height="72" class="rounded border object-fit-cover">
              <div>
                <h6 class="fw-bold mb-0">${p.snapshot_nama}</h6>
                <div class="small text-muted">${p.no_registrasi} | NIK: ${p.nik}</div>
                <div class="small">${p.pmi_nama || "-"} — <strong>${p.kategori_nama}</strong></div>
                <div class="mt-1 d-flex flex-wrap gap-1">
                  <span class="badge ${docBadge}">Dok: ${p.status_verifikasi_dokumen}</span>
                  <span class="badge bg-secondary">Daftar: ${p.status_pendaftaran}</span>
                  <span class="badge ${badgeColor}">Check-In: ${p.status_checkin}</span>
                </div>
              </div>
            </div>
            <div class="text-end">
              ${p.status_checkin !== "sudah_hadir" ? (
                !docOk
                  ? `<span class="badge bg-danger">Dokumen Belum Diverifikasi</span><div class="small text-muted mt-1">Verifikasi dokumen terlebih dahulu</div>`
                  : `<button class="btn btn-success btn-sm mb-1" onclick="doCheckin(${p.peserta_id}, \'manual\', false)"><i class="bi bi-check-circle me-1"></i>Konfirmasi Hadir</button>${p.status_pendaftaran !== "disetujui" ? `<br><button class="btn btn-outline-warning btn-sm" onclick="doOverrideCheckin(${p.peserta_id})">Override Check-In</button>` : ""}`
              ) : `<span class="text-success fw-bold small"><i class="bi bi-check-all"></i> Sudah Check-In<br>${p.waktu_checkin || ""}</span>`}
            </div>
          </div>`;
      });
      box.innerHTML = html;
      if (isExactQr) scannerCtrl?.refocus(true);
    } catch (e) {
      box.innerHTML = `<div class="alert alert-danger small mb-0">${e.message}</div>`;
      if (source === "scanner" || source === "enter") scannerCtrl?.refocus(true);
    }
  }

  window.doCheckin = async function(pesertaId, metode, override, alasan = "", silentReload = false) {
    const fd = new FormData();
    fd.append("peserta_id", pesertaId);
    fd.append("metode", metode);
    if (override) { fd.append("override", "1"); fd.append("alasan_override", alasan); }
    try {
      const res = await SimPmi.apiFetch("' . e(url('/registrasi-ulang/checkin')) . '", { method: "POST", body: fd });
      Swal.fire({ icon: "success", title: "Check-In Berhasil", text: res.message, timer: 1600, showConfirmButton: false })
        .then(() => { location.reload(); });
    } catch (e) {
      Swal.fire({ icon: "error", title: "Ditolak", text: e.message }).then(() => {
        scannerCtrl?.refocus(true);
      });
    }
  };

  window.doOverrideCheckin = async function(pesertaId) {
    const { value: alasan } = await Swal.fire({
      title: "Override Check-In",
      input: "text",
      inputLabel: "Masukkan alasan override (wajib dicatat di audit log)",
      showCancelButton: true,
      confirmButtonColor: "#C8102E"
    });
    if (alasan) doCheckin(pesertaId, "override", true, alasan);
  };

  scannerCtrl = SimQrScanner.attachHardwareScanner(inp, {
    searchBtn: btnCari,
    focusToggleEl: focusToggle,
    autoInputMinLen: 2,
    onScan: (val, src) => lookup(val, src),
    onAutoSearch: (val) => lookup(val, "auto")
  });

  document.getElementById("btnStartScan")?.addEventListener("click", () => {
    const v = document.getElementById("qrVideo");
    v.style.display = "block";
    SimQrScanner.start("qrVideo", (token) => {
      inp.value = token;
      lookup(token, "scanner");
    });
  });
  document.getElementById("btnStopScan")?.addEventListener("click", () => {
    SimQrScanner.stop();
    document.getElementById("qrVideo").style.display = "none";
  });
});
</script>';
?>
