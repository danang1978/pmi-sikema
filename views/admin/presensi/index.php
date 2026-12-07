<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
  <h4 class="fw-bold mb-0">Presensi Agenda (QR Code & Manual Terintegrasi)</h4>
  <?php if (!empty($agendas)): ?>
    <form method="GET" action="<?= e(url('/presensi')) ?>" class="d-flex gap-2">
      <select name="agenda_id" class="form-select form-select-sm" onchange="this.form.submit()">
        <?php foreach ($agendas as $ag): ?>
          <option value="<?= (int) $ag['id'] ?>" <?= ($selectedAgenda && (int) $selectedAgenda['id'] === (int) $ag['id']) ? 'selected' : '' ?>>
            <?= format_tanggal($ag['tanggal']) ?> | <?= e($ag['nama_agenda']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </form>
  <?php endif; ?>
</div>

<?php if (!$kegiatanId || !$selectedAgenda): ?>
  <div class="alert alert-warning">Belum ada agenda pada kegiatan aktif. Silakan buat agenda di menu Agenda terlebih dahulu.</div>
<?php else: ?>
  <div class="row g-2 mb-3">
    <div class="col-4 col-md-2"><div class="stat-card py-2 text-center"><div class="small text-muted">Total</div><div class="fs-5 fw-bold"><?= (int) $rekapStats['total_peserta'] ?></div></div></div>
    <div class="col-4 col-md-2"><div class="stat-card py-2 text-center"><div class="small text-muted">Hadir</div><div class="fs-5 fw-bold text-success"><?= (int) $rekapStats['hadir'] ?></div></div></div>
    <div class="col-4 col-md-2"><div class="stat-card py-2 text-center"><div class="small text-muted">Terlambat</div><div class="fs-5 fw-bold text-info"><?= (int) $rekapStats['terlambat'] ?></div></div></div>
    <div class="col-4 col-md-2"><div class="stat-card py-2 text-center"><div class="small text-muted">Izin</div><div class="fs-5 fw-bold text-warning"><?= (int) $rekapStats['izin'] ?></div></div></div>
    <div class="col-4 col-md-2"><div class="stat-card py-2 text-center"><div class="small text-muted">Sakit</div><div class="fs-5 fw-bold text-secondary"><?= (int) $rekapStats['sakit'] ?></div></div></div>
    <div class="col-4 col-md-2"><div class="stat-card py-2 text-center"><div class="small text-muted">Belum</div><div class="fs-5 fw-bold text-danger"><?= (int) $rekapStats['belum'] ?></div></div></div>
  </div>

  <?php if (\App\Core\Rbac::can('presensi.create')): ?>
  <div class="row g-3 mb-4">
    <div class="col-lg-5">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
          <span>Metode 1: Scan QR Code Peserta</span>
          <div class="btn-group btn-group-sm">
            <button type="button" id="btnStartPresScan" class="btn btn-pmi btn-sm">Buka Kamera</button>
            <button type="button" id="btnStopPresScan" class="btn btn-outline-secondary btn-sm">Stop</button>
          </div>
        </div>
        <div class="card-body">
          <video id="qrPresVideo" class="w-100 rounded border bg-dark mb-2" style="max-height:200px;display:none;"></video>
          <form id="formQrPresensi" class="input-group input-group-sm mb-2">
            <span class="input-group-text bg-white"><i class="bi bi-upc-scan text-pmi"></i></span>
            <input type="text" id="qrPresToken" class="form-control" placeholder="Scan QR / Ketik No. Reg / NIK / Nama" autofocus autocomplete="off">
            <button type="button" id="btnPresLookup" class="btn btn-outline-pmi"><i class="bi bi-search"></i> Cari</button>
            <button type="submit" class="btn btn-success">Hadir</button>
          </form>
          <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" id="chkScannerFocusPres" checked>
            <label class="form-check-label small fw-semibold" for="chkScannerFocusPres">Mode Alat Scanner (Auto-Focus &amp; Auto-Catat QR)</label>
          </div>
          <div id="presLookupResult" class="small"></div>
        </div>
      </div>
    </div>

    <div class="col-lg-7">
      <div class="card h-100">
        <div class="card-header">Metode 2: Input / Koreksi Presensi Manual</div>
        <div class="card-body">
          <form method="POST" action="<?= e(url('/presensi/record')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="agenda_id" value="<?= (int) $selectedAgenda['id'] ?>">
            <input type="hidden" name="metode" value="manual">
            <div class="row g-2">
              <div class="col-md-5">
                <label class="form-label small fw-semibold">Cari &amp; Pilih Peserta *</label>
                <div class="input-group input-group-sm mb-1">
                  <input type="text" id="manualPresSearch" class="form-control" placeholder="Ketik Nama / NIK / No.Reg lalu Pilih" autocomplete="off">
                  <button type="button" id="btnManualPresCari" class="btn btn-outline-secondary"><i class="bi bi-search"></i></button>
                </div>
                <select name="peserta_id" id="manualPresSelect" class="form-select form-select-sm" required>
                  <option value="">-- Ketik nama/NIK di atas untuk memuat peserta --</option>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label small fw-semibold">Status *</label>
                <select name="status_presensi" class="form-select form-select-sm">
                  <option value="hadir">Hadir</option>
                  <option value="terlambat">Terlambat</option>
                  <option value="izin">Izin</option>
                  <option value="sakit">Sakit</option>
                  <option value="tidak_hadir">Tidak Hadir</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-semibold">Alasan / Keterangan</label>
                <input type="text" name="keterangan" class="form-control form-control-sm" placeholder="Wajib jika izin/koreksi">
              </div>
              <div class="col-12 d-flex justify-content-between align-items-center mt-2">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" name="is_correction" value="1" id="chkCorr">
                  <label class="form-check-label small" for="chkCorr">Mode Koreksi (ubah presensi yang sudah ada & catat di log)</label>
                </div>
                <button type="submit" class="btn btn-pmi btn-sm">Simpan Presensi Manual</button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <div class="card">
    <div class="card-header">Daftar Kehadiran: <?= e($selectedAgenda['nama_agenda']) ?></div>
    <div class="card-body table-responsive">
      <table id="tblPresensi" class="table table-hover table-sm align-middle w-100">
        <thead><tr><th>No. Reg / NIK</th><th>Nama Peserta</th><th>Asal PMI &amp; Registrasi</th><th>Status</th><th>Metode</th><th>Waktu &amp; Petugas</th><th>Keterangan</th></tr></thead>
        <tbody></tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php
$agIdVal = $selectedAgenda ? (int) $selectedAgenda['id'] : 0;
$presDtUrl = url('/api/presensi/datatables?agenda_id=' . $agIdVal);
$extraScripts = '<script src="https://unpkg.com/@zxing/library@0.21.3/umd/index.min.js"></script>
<script src="' . e(url('/assets/js/qr-scanner.js')) . '"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
  SimPmi.serverTable("#tblPresensi", {
    url: ' . json_encode($presDtUrl) . ',
    columns: [
      { data: null, render: r => `<code>${SimPmi.esc(r.no_registrasi)}</code><br><small class="text-pmi">${SimPmi.esc(r.nik)}</small>` },
      { data: "snapshot_nama", render: v => `<span class="fw-semibold">${SimPmi.esc(v)}</span>` },
      { data: null, render: r => `<div class="small">${SimPmi.esc(r.pmi_nama || "-")}<br><span class="badge ${r.status_checkin === "sudah_hadir" ? "bg-success" : "bg-secondary"}">Check-In: ${SimPmi.esc(r.status_checkin)}</span></div>` },
      { data: "status_presensi", render: v => { const st = v || "belum"; return `<span class="badge ${SimPmi.statusBadgeClass(st)}">${SimPmi.esc(st)}</span>`; } },
      { data: "metode", render: v => `<span class="small">${SimPmi.esc(v || "-")}</span>` },
      { data: null, render: r => `<div class="small">${SimPmi.esc(r.waktu_presensi || "-")}<br><span class="text-muted">${SimPmi.esc(r.petugas_nama || "")}</span></div>` },
      { data: "keterangan", render: v => `<span class="small">${SimPmi.esc(v || "-")}</span>` }
    ]
  });

  const mIn = document.getElementById("manualPresSearch");
  const mSel = document.getElementById("manualPresSelect");
  let mTimer = null;
  async function loadManualOptions() {
    const q = (mIn?.value || "").trim();
    if (q.length < 2 || !mSel) return;
    try {
      const res = await SimPmi.apiFetch("' . e(url('/presensi/lookup')) . '?agenda_id=' . $agIdVal . '&q=" + encodeURIComponent(q));
      const rows = res.data || [];
      mSel.innerHTML = rows.length ? "" : "<option value=\"\">-- Tidak ditemukan --</option>";
      rows.forEach(pl => {
        const opt = document.createElement("option");
        opt.value = pl.peserta_id;
        const ok = pl.status_verifikasi_dokumen === "terverifikasi" && pl.status_checkin === "sudah_hadir";
        if (!ok) opt.disabled = true;
        const note = pl.status_verifikasi_dokumen !== "terverifikasi" ? " [Dokumen Belum Verifikasi]" : (pl.status_checkin !== "sudah_hadir" ? " [Belum Registrasi Ulang]" : "");
        opt.textContent = `${pl.no_registrasi} — ${pl.snapshot_nama} (${pl.pmi_nama || "-"})${note}`;
        mSel.appendChild(opt);
      });
    } catch (e) {
      mSel.innerHTML = `<option value="">${SimPmi.esc(e.message)}</option>`;
    }
  }
  document.getElementById("btnManualPresCari")?.addEventListener("click", loadManualOptions);
  mIn?.addEventListener("input", () => { clearTimeout(mTimer); mTimer = setTimeout(loadManualOptions, 300); });
  const inp = document.getElementById("qrPresToken");
  const btnCari = document.getElementById("btnPresLookup");
  const focusToggle = document.getElementById("chkScannerFocusPres");
  const resBox = document.getElementById("presLookupResult");
  let scannerCtrl = null;

  async function submitQr(tokenOrId, isPesertaId = false) {
    if (!tokenOrId) return;
    const fd = new FormData();
    fd.append("agenda_id", "' . $agIdVal . '");
    if (isPesertaId) {
      fd.append("peserta_id", tokenOrId);
      fd.append("metode", "manual");
    } else {
      fd.append("qr_token", tokenOrId);
      fd.append("metode", "qr");
    }
    fd.append("status_presensi", "hadir");
    try {
      const res = await SimPmi.apiFetch("' . e(url('/presensi/record')) . '", { method: "POST", body: fd });
      Swal.fire({ icon: "success", title: "Presensi Tercatat", text: res.message, timer: 1400, showConfirmButton: false }).then(() => location.reload());
    } catch (e) {
      Swal.fire({ icon: "error", title: "Presensi Ditolak", text: e.message }).then(() => {
        scannerCtrl?.refocus(true);
      });
    }
  }
  window.submitPresensiId = (pid) => submitQr(pid, true);

  async function lookupPresensi(q, source = "auto") {
    if (!q) return;
    // Jika input berupa token QR atau Enter/Scanner pada No.Reg persis, langsung proses atau tampilkan
    if (/^[a-f0-9]{32,64}$/i.test(q) || source === "scanner") {
      await submitQr(q, false);
      return;
    }
    resBox.innerHTML = `<div class="text-muted py-1">Mencari...</div>`;
    try {
      const res = await SimPmi.apiFetch("' . e(url('/presensi/lookup')) . '?agenda_id=' . $agIdVal . '&q=" + encodeURIComponent(q));
      const rows = res.data || [];
      if (source === "button" && rows.length === 1 && rows[0].no_registrasi.toLowerCase() === q.toLowerCase() && !rows[0].status_presensi && rows[0].status_verifikasi_dokumen === "terverifikasi" && rows[0].status_checkin === "sudah_hadir") {
        await submitQr(rows[0].peserta_id, true);
        return;
      }
      let html = `<div class="list-group mt-2">`;
      rows.forEach(p => {
        const done = !!p.status_presensi;
        const docOk = p.status_verifikasi_dokumen === "terverifikasi";
        const regOk = p.status_checkin === "sudah_hadir";
        let actionHtml = "";
        if (done) {
          actionHtml = `<span class="badge bg-success">${p.status_presensi}</span>`;
        } else if (!docOk) {
          actionHtml = `<span class="badge bg-danger">Dokumen Belum Verifikasi</span>`;
        } else if (!regOk) {
          actionHtml = `<span class="badge bg-warning text-dark">Belum Registrasi Ulang</span>`;
        } else {
          actionHtml = `<button type="button" class="btn btn-success btn-sm py-0 px-2" onclick="submitPresensiId(${p.peserta_id})">Catat Hadir</button>`;
        }
        html += `<div class="list-group-item d-flex justify-content-between align-items-center py-2 px-2">
          <div>
            <strong>${p.snapshot_nama}</strong> <code class="ms-1">${p.no_registrasi}</code><br>
            <small class="text-muted">${p.pmi_nama || "-"} | ${p.kategori_nama}</small>
          </div>
          ${actionHtml}
        </div>`;
      });
      html += `</div>`;
      resBox.innerHTML = html;
    } catch (e) {
      resBox.innerHTML = `<div class="text-danger mt-1">${e.message}</div>`;
    }
  }

  document.getElementById("formQrPresensi")?.addEventListener("submit", (e) => {
    e.preventDefault();
    submitQr(inp.value.trim(), false);
  });

  scannerCtrl = SimQrScanner.attachHardwareScanner(inp, {
    searchBtn: btnCari,
    focusToggleEl: focusToggle,
    autoInputMinLen: 2,
    onScan: (val, src) => {
      if (src === "button") lookupPresensi(val, "button");
      else submitQr(val, false);
    },
    onAutoSearch: (val) => lookupPresensi(val, "auto")
  });

  document.getElementById("btnStartPresScan")?.addEventListener("click", () => {
    const v = document.getElementById("qrPresVideo");
    v.style.display = "block";
    SimQrScanner.start("qrPresVideo", token => {
      inp.value = token;
      submitQr(token, false);
    });
  });
  document.getElementById("btnStopPresScan")?.addEventListener("click", () => {
    SimQrScanner.stop();
    document.getElementById("qrPresVideo").style.display = "none";
  });
});
</script>';
?>
