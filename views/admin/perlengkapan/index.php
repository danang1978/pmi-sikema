<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
  <h4 class="fw-bold mb-0">Paket Meeting, Stok & Distribusi Perlengkapan</h4>
</div>

<ul class="nav nav-tabs mb-3">
  <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tab-distribusi">Distribusi (QR & Manual)</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-stok">Barang & Stok Kegiatan</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-paket">Paket per Kategori</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-riwayat">Riwayat Distribusi & Kaos</a></li>
</ul>

<div class="tab-content">
  <div class="tab-pane fade show active" id="tab-distribusi">
    <?php if (!$kegiatanId): ?>
      <div class="alert alert-warning">Pilih kegiatan aktif terlebih dahulu.</div>
    <?php else: ?>
    <div class="row g-3">
      <div class="col-lg-5">
        <div class="card">
          <div class="card-header d-flex justify-content-between align-items-center">
            <span>Scan QR / Pilih Peserta</span>
            <button type="button" id="btnStartDistScan" class="btn btn-pmi btn-sm">Kamera QR</button>
          </div>
          <div class="card-body">
            <video id="qrDistVideo" class="w-100 rounded border bg-dark mb-2" style="max-height:180px;display:none;"></video>
            <div class="input-group input-group-sm mb-2">
              <span class="input-group-text bg-white"><i class="bi bi-upc-scan text-pmi"></i></span>
              <input type="text" id="distLookupInput" class="form-control" placeholder="Scan QR / Ketik No. Reg / NIK / Nama" autofocus autocomplete="off">
              <button type="button" id="btnDistLookup" class="btn btn-pmi"><i class="bi bi-search"></i> Cari</button>
            </div>
            <div class="form-check form-switch mb-2">
              <input class="form-check-input" type="checkbox" id="chkScannerFocusDist" checked>
              <label class="form-check-label small fw-semibold" for="chkScannerFocusDist">Mode Alat Scanner (Auto-Focus)</label>
            </div>
            <div class="mb-2">
              <select id="distPesertaSelect" class="form-select form-select-sm">
                <option value="">-- Atau pilih peserta manual --</option>
                <?php foreach ($pesertaList as $pl): ?>
                  <option value="<?= (int) $pl['id'] ?>"><?= e($pl['no_registrasi']) ?> — <?= e($pl['snapshot_nama']) ?> (Kaos: <?= e($pl['ukuran_kaos'] ?? '-') ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-7">
        <div class="card">
          <div class="card-header">Form Penyerahan Perlengkapan</div>
          <div class="card-body">
            <form method="POST" action="<?= e(url('/perlengkapan/distribute')) ?>" id="formDistribusi">
              <?= csrf_field() ?>
              <input type="hidden" name="peserta_id" id="distPesertaId">
              <input type="hidden" name="metode" id="distMetode" value="manual">
              <input type="hidden" name="tanda_tangan_data" id="distSigData">
              <div id="distHakBox" class="mb-3">
                <div class="text-muted small">Cari peserta terlebih dahulu untuk melihat daftar hak penerimaan dan stok tersedia.</div>
              </div>
              <div class="mb-2">
                <label class="form-label small fw-semibold">Tanda Tangan Penerima (Opsional)</label>
                <canvas id="sigCanvas" width="380" height="100" class="border rounded bg-white d-block mb-1" style="touch-action:none;"></canvas>
                <button type="button" id="btnClearSig" class="btn btn-outline-secondary btn-sm py-0">Hapus TTD</button>
              </div>
              <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="is_override" value="1" id="chkDistOverride">
                <label class="form-check-label small" for="chkDistOverride">Otorisasi khusus distribusi ulang (jika barang sudah pernah diterima)</label>
              </div>
              <input type="text" name="alasan_override" class="form-control form-control-sm mb-3" placeholder="Alasan otorisasi / catatan penyerahan">
              <button type="submit" class="btn btn-pmi btn-sm"><i class="bi bi-box-arrow-right me-1"></i>Serahkan Perlengkapan</button>
            </form>
          </div>
        </div>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <div class="tab-pane fade" id="tab-stok">
    <div class="row g-3">
      <div class="col-lg-4">
        <div class="card mb-3">
          <div class="card-header">Tambah Master Barang</div>
          <div class="card-body">
            <form method="POST" action="<?= e(url('/perlengkapan/barang/store')) ?>">
              <?= csrf_field() ?>
              <div class="mb-2"><label class="form-label small">Kode Barang *</label><input type="text" name="kode_barang" class="form-control form-control-sm" required></div>
              <div class="mb-2"><label class="form-label small">Nama Barang *</label><input type="text" name="nama_barang" class="form-control form-control-sm" required></div>
              <div class="mb-2"><label class="form-label small">Kategori</label><select name="kategori_barang_id" class="form-select form-select-sm"><?php foreach ($kategoriBarang as $kb): ?><option value="<?= (int) $kb['id'] ?>"><?= e($kb['nama']) ?></option><?php endforeach; ?></select></div>
              <div class="mb-2"><label class="form-label small">Satuan</label><select name="satuan_barang_id" class="form-select form-select-sm"><?php foreach ($satuanBarang as $sb): ?><option value="<?= (int) $sb['id'] ?>"><?= e($sb['nama']) ?></option><?php endforeach; ?></select></div>
              <div class="mb-2"><label class="form-label small">Stok Awal Kegiatan</label><input type="number" name="stok_awal" class="form-control form-control-sm" value="0" min="0"></div>
              <div class="form-check"><input class="form-check-input" type="checkbox" name="has_size" value="1"> <label class="form-check-label small">Memiliki Ukuran (Kaos)</label></div>
              <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="is_souvenir" value="1"> <label class="form-check-label small">Termasuk Souvenir</label></div>
              <button type="submit" class="btn btn-pmi btn-sm w-100">Simpan Barang</button>
            </form>
          </div>
        </div>
      </div>
      <div class="col-lg-8">
        <div class="card">
          <div class="card-header">Daftar Barang & Stok Kegiatan Aktif</div>
          <div class="card-body table-responsive">
            <table class="table table-sm table-hover align-middle">
              <thead><tr><th>Kode & Nama Barang</th><th>Kategori</th><th>Stok Tersedia</th><th>Tambah Stok</th></tr></thead>
              <tbody>
                <?php foreach ($barangList as $b): ?>
                  <tr>
                    <td><code><?= e($b['kode_barang']) ?></code> <strong><?= e($b['nama_barang']) ?></strong></td>
                    <td class="small"><?= e($b['kategori_nama'] ?? '-') ?></td>
                    <td><span class="badge bg-primary"><?= (int) $b['stok_tersedia'] ?> <?= e($b['satuan_nama'] ?? '') ?></span></td>
                    <td>
                      <?php if ($kegiatanId): ?>
                      <form method="POST" action="<?= e(url('/perlengkapan/stok/add')) ?>" class="d-flex gap-1">
                        <?= csrf_field() ?>
                        <input type="hidden" name="barang_id" value="<?= (int) $b['id'] ?>">
                        <input type="number" name="jumlah" class="form-control form-control-sm" style="width:75px;" min="1" value="50">
                        <button type="submit" class="btn btn-sm btn-outline-success py-0">+Stok</button>
                      </form>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="tab-pane fade" id="tab-paket">
    <div class="row g-3">
      <div class="col-lg-5">
        <div class="card">
          <div class="card-header">Buat Paket Meeting per Kategori</div>
          <div class="card-body">
            <form method="POST" action="<?= e(url('/perlengkapan/paket/store')) ?>">
              <?= csrf_field() ?>
              <div class="mb-2"><label class="form-label small">Nama Paket *</label><input type="text" name="nama_paket" class="form-control form-control-sm" placeholder="Paket Peserta Reguler" required></div>
              <div class="mb-2"><label class="form-label small">Kategori Peserta *</label><select name="kategori_peserta_id" class="form-select form-select-sm"><?php foreach ($kategoriPeserta as $kp): ?><option value="<?= (int) $kp['id'] ?>"><?= e($kp['nama']) ?></option><?php endforeach; ?></select></div>
              <div class="mb-3">
                <label class="form-label small">Rincian Barang *</label>
                <div class="border rounded p-2" style="max-height:180px;overflow:auto;">
                  <?php foreach ($barangList as $b): ?>
                    <div class="form-check"><input class="form-check-input" type="checkbox" name="barang_ids[]" value="<?= (int) $b['id'] ?>"><label class="form-check-label small"><?= e($b['nama_barang']) ?></label></div>
                  <?php endforeach; ?>
                </div>
              </div>
              <button type="submit" class="btn btn-pmi btn-sm w-100">Simpan Paket & Sinkronkan Hak Peserta</button>
            </form>
          </div>
        </div>
      </div>
      <div class="col-lg-7">
        <div class="card">
          <div class="card-header">Paket Meeting Terdaftar</div>
          <div class="card-body">
            <?php if (empty($paketList)): ?><div class="text-muted small">Belum ada paket meeting untuk kegiatan ini.</div>
            <?php else: foreach ($paketList as $pk): ?>
              <div class="border rounded p-2 mb-2">
                <div class="fw-bold"><?= e($pk['nama_paket']) ?> <span class="badge bg-pmi-soft text-pmi"><?= e($pk['kategori_nama']) ?></span></div>
                <div class="small text-muted">Isi: <?php echo e(implode(', ', array_column($pk['items'], 'nama_barang'))); ?></div>
              </div>
            <?php endforeach; endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="tab-pane fade" id="tab-riwayat">
    <div class="card mb-3">
      <div class="card-header">Rekap Kebutuhan Ukuran Kaos</div>
      <div class="card-body d-flex flex-wrap gap-2">
        <?php foreach ($kaosRekap as $kr): ?>
          <span class="badge bg-light text-dark border px-3 py-2"><?= e($kr['ukuran']) ?>: <strong class="text-pmi"><?= (int) $kr['total'] ?></strong></span>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="card">
      <div class="card-header">Riwayat Distribusi Barang</div>
      <div class="card-body table-responsive">
        <table id="tblDistribusi" class="table table-sm align-middle w-100">
          <thead><tr><th>Kode</th><th>Waktu</th><th>Peserta</th><th>Asal PMI</th><th>Barang</th><th>Petugas</th></tr></thead>
          <tbody></tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php
$barangJson = json_encode($barangList);
$distDtUrl = url('/api/perlengkapan/datatables');
$extraScripts = '<script src="https://unpkg.com/@zxing/library@0.21.3/umd/index.min.js"></script>
<script src="' . e(url('/assets/js/qr-scanner.js')) . '"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
  SimPmi.serverTable("#tblDistribusi", {
    url: ' . json_encode($distDtUrl) . ',
    order: [[1, "desc"]],
    columns: [
      { data: "kode_distribusi", render: v => `<code>${SimPmi.esc(v)}</code>` },
      { data: "waktu_distribusi", render: v => `<span class="small">${SimPmi.esc(v)}</span>` },
      { data: null, render: r => `<strong>${SimPmi.esc(r.snapshot_nama)}</strong><br><small>${SimPmi.esc(r.no_registrasi)}</small>` },
      { data: "pmi_nama", render: v => `<span class="small">${SimPmi.esc(v || "-")}</span>` },
      { data: "items_text", orderable: false, render: v => `<span class="small">${SimPmi.esc(v || "-")}</span>` },
      { data: "petugas_nama", render: v => `<span class="small">${SimPmi.esc(v || "-")}</span>` }
    ]
  });
  const allBarang = ' . $barangJson . ';
  async function loadHak(q, metode = "manual") {
    if (!q) return;
    document.getElementById("distMetode").value = metode;
    try {
      const res = await SimPmi.apiFetch("' . e(url('/perlengkapan/lookup')) . '?q=" + encodeURIComponent(q));
      const p = res.peserta;
      const hak = res.hak || [];
      document.getElementById("distPesertaId").value = p.id;
      let html = `<div class="alert alert-light border small mb-2"><strong>${p.snapshot_nama}</strong> (${p.no_registrasi}) — ${p.pmi_nama || "-"} | Kategori: <strong>${p.kategori_nama}</strong> | Kaos: <strong>${p.ukuran_kaos || "-"}</strong></div>`;
      const items = hak.length ? hak : allBarang.map(b => ({ barang_id: b.id, nama_barang: b.nama_barang, qty_hak: 1, qty_diterima: 0, stok_tersedia: b.stok_tersedia, status: "opsional" }));
      html += `<table class="table table-sm small mb-0"><thead><tr><th>Pilih</th><th>Barang</th><th>Hak / Diterima</th><th>Stok</th></tr></thead><tbody>`;
      items.forEach(it => {
        const done = Number(it.qty_diterima) >= Number(it.qty_hak) && it.status === "selesai";
        html += `<tr>
          <td><input type="checkbox" class="form-check-input" name="barang_ids[]" value="${it.barang_id}" ${done ? "" : "checked"}></td>
          <td>${it.nama_barang} ${done ? `<span class="badge bg-success">Sudah diterima</span>` : ""}</td>
          <td>${it.qty_diterima} / ${it.qty_hak}</td>
          <td>${it.stok_tersedia}</td>
        </tr>`;
      });
      html += `</tbody></table>`;
      document.getElementById("distHakBox").innerHTML = html;
    } catch (e) {
      document.getElementById("distHakBox").innerHTML = `<div class="alert alert-danger small">${e.message}</div>`;
    }
  }

  const distInp = document.getElementById("distLookupInput");
  const distBtn = document.getElementById("btnDistLookup");
  const distFocus = document.getElementById("chkScannerFocusDist");
  if (distInp) {
    SimQrScanner.attachHardwareScanner(distInp, {
      searchBtn: distBtn,
      focusToggleEl: distFocus,
      autoInputMinLen: 3,
      onScan: (val, src) => loadHak(val, src === "scanner" ? "qr" : "manual"),
      onAutoSearch: (val) => loadHak(val, "manual")
    });
  }
  document.getElementById("distPesertaSelect")?.addEventListener("change", (e) => loadHak(e.target.value, "manual"));
  document.getElementById("btnStartDistScan")?.addEventListener("click", () => {
    const v = document.getElementById("qrDistVideo");
    v.style.display = "block";
    SimQrScanner.start("qrDistVideo", token => {
      document.getElementById("distLookupInput").value = token;
      loadHak(token, "qr");
    });
  });

  // Signature pad
  const canvas = document.getElementById("sigCanvas");
  if (canvas) {
    const ctx = canvas.getContext("2d");
    let drawing = false;
    const pos = e => {
      const r = canvas.getBoundingClientRect();
      const t = e.touches ? e.touches[0] : e;
      return { x: t.clientX - r.left, y: t.clientY - r.top };
    };
    const start = e => { drawing = true; const p = pos(e); ctx.beginPath(); ctx.moveTo(p.x, p.y); };
    const move = e => { if (!drawing) return; e.preventDefault(); const p = pos(e); ctx.lineTo(p.x, p.y); ctx.stroke(); };
    const end = () => { if (drawing) { drawing = false; document.getElementById("distSigData").value = canvas.toDataURL(); } };
    canvas.addEventListener("mousedown", start); canvas.addEventListener("mousemove", move); window.addEventListener("mouseup", end);
    canvas.addEventListener("touchstart", start); canvas.addEventListener("touchmove", move); window.addEventListener("touchend", end);
    document.getElementById("btnClearSig")?.addEventListener("click", () => { ctx.clearRect(0, 0, canvas.width, canvas.height); document.getElementById("distSigData").value = ""; });
  }
});
</script>';
?>
