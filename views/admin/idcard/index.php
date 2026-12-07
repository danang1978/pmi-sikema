<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
  <h4 class="fw-bold mb-0">Desain Template &amp; Cetak ID Card Individual</h4>
  <?php if (\App\Core\Rbac::can('idcard.create') && $kegiatanId): ?>
    <button class="btn btn-pmi btn-sm" data-bs-toggle="modal" data-bs-target="#addTplModal"><i class="bi bi-plus-circle me-1"></i>Buat Template ID Card</button>
  <?php endif; ?>
</div>

<?php if (!$kegiatanId): ?>
  <div class="alert alert-warning">Pilih kegiatan aktif terlebih dahulu.</div>
<?php else: ?>
  <div class="card mb-3">
    <div class="card-body py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <form method="GET" action="<?= e(url('/idcard')) ?>" class="d-flex align-items-center gap-2">
        <label class="small fw-semibold mb-0">Template Aktif:</label>
        <select name="template_id" class="form-select form-select-sm" onchange="this.form.submit()">
          <?php if (empty($templates)): ?>
            <option value="">-- Belum ada template --</option>
          <?php else: foreach ($templates as $t): ?>
            <option value="<?= (int) $t['id'] ?>" <?= ($activeTemplate && (int) $activeTemplate['id'] === (int) $t['id']) ? 'selected' : '' ?>>
              <?= e($t['nama_template']) ?> (<?= e($t['kategori_nama'] ?? 'Semua Kategori') ?> | <?= e($t['orientasi']) ?>)
            </option>
          <?php endforeach; endif; ?>
        </select>
      </form>
      <?php if ($activeTemplate): ?>
        <div class="d-flex align-items-center gap-2">
          <span class="small text-muted">Ukuran Fisik: <strong><?= e($activeTemplate['lebar_mm']) ?> x <?= e($activeTemplate['tinggi_mm']) ?> mm</strong> (<?= e($activeTemplate['orientasi']) ?>)</span>
          <?php if (\App\Core\Rbac::can('idcard.edit')): ?>
            <button type="button" class="btn btn-sm btn-outline-secondary py-0" data-bs-toggle="modal" data-bs-target="#editTplModal"><i class="bi bi-sliders me-1"></i>Pengaturan Template</button>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($activeTemplate): ?>
  <div class="row g-3 mb-4">
    <div class="col-lg-7">
      <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
          <span>Editor Drag-and-Drop ID Card (Sisi Depan)</span>
          <div class="btn-group btn-group-sm">
            <button type="button" class="btn btn-pmi" id="btnSaveLayout"><i class="bi bi-save me-1"></i>Simpan Posisi &amp; Elemen</button>
          </div>
        </div>
        <div class="card-body bg-light d-flex justify-content-center overflow-auto py-4">
          <?php
            $wMm = (float) $activeTemplate['lebar_mm'];
            $hMm = (float) $activeTemplate['tinggi_mm'];
            if ($activeTemplate['orientasi'] === 'landscape' && $wMm < $hMm) [$wMm, $hMm] = [$hMm, $wMm];
            $scalePx = 96 / 25.4;
            $showDefHeader = (int) ($activeTemplate['show_default_header'] ?? 1) === 1;
            $bgDepanUrl = !empty($activeTemplate['background_depan']) ? url('/' . ltrim($activeTemplate['background_depan'], '/')) : '';
          ?>
          <div id="idcardCanvas" class="position-relative bg-white shadow border" style="width:<?= round($wMm * $scalePx, 2) ?>px;height:<?= round($hMm * $scalePx, 2) ?>px;overflow:hidden;font-family:Helvetica,Arial,sans-serif;"
               data-w-mm="<?= e($wMm) ?>"
               data-h-mm="<?= e($hMm) ?>"
               data-bg-depan="<?= e($bgDepanUrl) ?>"
               data-show-header="<?= $showDefHeader ? '1' : '0' ?>"
               data-aksen="<?= e($activeTemplate['warna_aksen']) ?>">
            <?php if ($bgDepanUrl !== ''): ?>
              <img id="idcardBgImg" src="<?= e($bgDepanUrl) ?>" alt="" style="position:absolute;top:0;left:0;width:100%;height:100%;object-fit:fill;z-index:0;pointer-events:none;">
            <?php endif; ?>
            <div id="idcardDefaultBar" style="position:absolute;top:0;left:0;right:0;height:<?= round(12 * $scalePx, 2) ?>px;background:<?= e($activeTemplate['warna_aksen']) ?>;color:#fff;text-align:center;font-size:8.5pt;font-weight:bold;padding-top:<?= round(2.2 * $scalePx, 2) ?>px;z-index:1;">
              PALANG MERAH INDONESIA
            </div>
            <?php foreach ($elements as $el): ?>
              <?php
                $elWpx = round((float) $el['width'] * $scalePx, 2);
                $elHpx = round((float) $el['height'] * $scalePx, 2);
                $qrSidePx = round(min((float) $el['width'], (float) $el['height']) * $scalePx, 2);
                $ta = e($el['text_align']);
                $qrMargin = $ta === 'left' ? '0' : ($ta === 'right' ? '0 0 0 auto' : '0 auto');
              ?>
              <div class="idcard-drag-el position-absolute"
                   data-id="<?= (int) $el['id'] ?>"
                   data-key="<?= e($el['field_key']) ?>"
                   data-label="<?= e($el['label']) ?>"
                   data-sisi="<?= e($el['sisi']) ?>"
                   data-x="<?= e($el['pos_x']) ?>"
                   data-y="<?= e($el['pos_y']) ?>"
                   data-w="<?= e($el['width']) ?>"
                   data-h="<?= e($el['height']) ?>"
                   data-fs="<?= (int) $el['font_size'] ?>"
                   data-fw="<?= e($el['font_weight']) ?>"
                   data-ta="<?= $ta ?>"
                   data-col="<?= e($el['color']) ?>"
                   data-vis="<?= (int) $el['is_visible'] ?>"
                   style="left:<?= round((float) $el['pos_x'] * $scalePx, 2) ?>px;top:<?= round((float) $el['pos_y'] * $scalePx, 2) ?>px;width:<?= $elWpx ?>px;height:<?= $elHpx ?>px;font-size:<?= (int) $el['font_size'] ?>pt;font-weight:<?= e($el['font_weight']) ?>;text-align:<?= $ta ?>;color:<?= e($el['color']) ?>;line-height:1.15;box-sizing:border-box;outline:1px dashed rgba(200,16,46,0.55);cursor:move;user-select:none;overflow:hidden;z-index:<?= (int) ($el['z_index'] ?? 2) ?>;display:<?= $el['sisi'] === 'depan' && (int)$el['is_visible'] === 1 ? 'block' : 'none' ?>;">
                <?php if ($el['field_key'] === 'foto'): ?>
                  <div style="width:100%;height:100%;border-radius:<?= round(2 * $scalePx, 2) ?>px;border:1.5px solid <?= e($activeTemplate['warna_aksen']) ?>;background:rgba(229,231,235,0.85);display:flex;align-items:center;justify-content:center;font-size:9pt;color:#374151;">
                    <i class="bi bi-person-bounding-box me-1"></i>Foto
                  </div>
                <?php elseif ($el['field_key'] === 'qr_code'): ?>
                  <div class="idcard-qr-preview" style="width:<?= $qrSidePx ?>px;height:<?= $qrSidePx ?>px;margin:<?= $qrMargin ?>;border:1px solid #111827;background:rgba(255,255,255,0.92);display:flex;align-items:center;justify-content:center;color:#111827;">
                    <i class="bi bi-qr-code fs-4"></i>
                  </div>
                <?php else: ?>
                  <span><?= e($el['label']) ?></span>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
          <span>Data yang Ditampilkan di ID Card</span>
          <button type="button" id="btnPresetMinimal" class="btn btn-outline-pmi btn-sm py-0" title="Tampilkan hanya Foto, QR, Nama &amp; Jabatan">
            Hanya Foto, QR, Nama &amp; Jabatan
          </button>
        </div>
        <div class="card-body small">
          <div class="row g-1" id="elToggleList">
            <?php foreach ($elements as $el): ?>
              <div class="col-6">
                <div class="form-check">
                  <input class="form-check-input chk-el-vis" type="checkbox" id="chkVis<?= (int) $el['id'] ?>"
                         data-el-id="<?= (int) $el['id'] ?>" <?= (int) $el['is_visible'] === 1 ? 'checked' : '' ?>>
                  <label class="form-check-label" for="chkVis<?= (int) $el['id'] ?>">
                    <?= e($el['label']) ?>
                  </label>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <small class="text-muted d-block mt-2">Centang elemen yang ingin dicetak, atur posisinya, lalu klik <strong>Simpan Posisi &amp; Elemen</strong>.</small>
        </div>
      </div>

      <div class="card mb-3">
        <div class="card-header">Properti Elemen Terpilih</div>
        <div class="card-body small" id="elPropBox">
          <div class="text-muted">Klik salah satu elemen di kanvas ID Card untuk mengubah posisi, ukuran, font, perataan, atau warna.</div>
        </div>
      </div>

      <div class="card">
        <div class="card-header">Cetak &amp; Preview PDF ID Card</div>
        <div class="card-body">
          <form method="GET" action="<?= e(url('/idcard/print')) ?>" target="_blank">
            <input type="hidden" name="template_id" value="<?= (int) $activeTemplate['id'] ?>">
            <div class="mb-2">
              <label class="form-label small fw-semibold">Cetak Individual (Opsional)</label>
              <select name="peserta_id" class="form-select form-select-sm">
                <option value="">-- Cetak Massal sesuai filter di bawah --</option>
                <?php foreach ($pesertaList as $pl): ?>
                  <option value="<?= (int) $pl['id'] ?>"><?= e($pl['no_registrasi']) ?> — <?= e($pl['snapshot_nama']) ?> (<?= e($pl['kategori_nama']) ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="row g-2 mb-2">
              <div class="col-6">
                <label class="form-label small fw-semibold">Filter Kategori</label>
                <select name="kategori_id" class="form-select form-select-sm">
                  <option value="">Semua Kategori</option>
                  <?php foreach ($kategoriList as $kat): ?><option value="<?= (int) $kat['id'] ?>"><?= e($kat['nama']) ?></option><?php endforeach; ?>
                </select>
              </div>
              <div class="col-6">
                <label class="form-label small fw-semibold">Filter PMI Kab/Kota</label>
                <select name="pmi_kabupaten_id" class="form-select form-select-sm">
                  <option value="">Semua PMI</option>
                  <?php foreach ($pmiList as $pmi): ?><option value="<?= (int) $pmi['id'] ?>"><?= e($pmi['nama']) ?></option><?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="form-check mb-2">
              <input class="form-check-input" type="checkbox" name="only_approved" value="1" id="chkOnlyApp">
              <label class="form-check-label small" for="chkOnlyApp">Hanya peserta berstatus Disetujui</label>
            </div>
            <div class="form-check mb-2">
              <input class="form-check-input" type="checkbox" name="reprint" value="1" id="chkReprint">
              <label class="form-check-label small" for="chkReprint">Cetak Ulang (catat ke log cetak ulang)</label>
            </div>
            <input type="text" name="alasan" class="form-control form-control-sm mb-3" placeholder="Alasan cetak ulang (jika dicentang)">
            <button type="submit" class="btn btn-pmi btn-sm w-100"><i class="bi bi-printer me-1"></i>Generate Preview &amp; Cetak PDF</button>
          </form>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>
<?php endif; ?>

<?php if (\App\Core\Rbac::can('idcard.edit') && $activeTemplate): ?>
<div class="modal fade" id="editTplModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="<?= e(url('/idcard/template/' . (int) $activeTemplate['id'] . '/update')) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="modal-header"><h6 class="modal-title fw-bold">Pengaturan Template ID Card</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="mb-2"><label class="form-label small">Nama Template *</label><input type="text" name="nama_template" class="form-control form-control-sm" value="<?= e($activeTemplate['nama_template']) ?>" required></div>
          <div class="row g-2 mb-2">
            <div class="col-4"><label class="form-label small">Orientasi</label><select name="orientasi" class="form-select form-select-sm"><option value="portrait" <?= $activeTemplate['orientasi']==='portrait'?'selected':'' ?>>Portrait</option><option value="landscape" <?= $activeTemplate['orientasi']==='landscape'?'selected':'' ?>>Landscape</option></select></div>
            <div class="col-4"><label class="form-label small">Lebar (mm)</label><input type="number" step="0.1" name="lebar_mm" class="form-control form-control-sm" value="<?= e($activeTemplate['lebar_mm']) ?>"></div>
            <div class="col-4"><label class="form-label small">Tinggi (mm)</label><input type="number" step="0.1" name="tinggi_mm" class="form-control form-control-sm" value="<?= e($activeTemplate['tinggi_mm']) ?>"></div>
          </div>
          <div class="mb-2"><label class="form-label small">Warna Aksen</label><input type="color" name="warna_aksen" class="form-control form-control-color form-control-sm" value="<?= e($activeTemplate['warna_aksen']) ?>"></div>
          <div class="mb-2"><label class="form-label small">Ganti Background ID Card (PNG/JPG)</label><input type="file" name="background_depan" accept="image/png,image/jpeg" class="form-control form-control-sm"></div>
          <div class="form-check"><input class="form-check-input" type="checkbox" name="show_default_header" value="1" <?= (int) ($activeTemplate['show_default_header'] ?? 1) === 1 ? 'checked' : '' ?>> <label class="form-check-label small">Tampilkan header merah bawaan (jika tanpa background)</label></div>
        </div>
        <div class="modal-footer"><button type="submit" class="btn btn-pmi btn-sm">Simpan Pengaturan Template</button></div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<?php if (\App\Core\Rbac::can('idcard.create') && $kegiatanId): ?>
<div class="modal fade" id="addTplModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="<?= e(url('/idcard/template/store')) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="modal-header"><h6 class="modal-title fw-bold">Buat Template ID Card</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="mb-2"><label class="form-label small">Nama Template *</label><input type="text" name="nama_template" class="form-control form-control-sm" required></div>
          <div class="mb-2"><label class="form-label small">Khusus Kategori Peserta</label><select name="kategori_peserta_id" class="form-select form-select-sm"><option value="">Semua Kategori</option><?php foreach ($kategoriList as $kat): ?><option value="<?= (int) $kat['id'] ?>"><?= e($kat['nama']) ?></option><?php endforeach; ?></select></div>
          <div class="row g-2 mb-2">
            <div class="col-4"><label class="form-label small">Orientasi</label><select name="orientasi" class="form-select form-select-sm"><option value="portrait">Portrait</option><option value="landscape">Landscape</option></select></div>
            <div class="col-4"><label class="form-label small">Lebar (mm)</label><input type="number" step="0.1" name="lebar_mm" class="form-control form-control-sm" value="85.6"></div>
            <div class="col-4"><label class="form-label small">Tinggi (mm)</label><input type="number" step="0.1" name="tinggi_mm" class="form-control form-control-sm" value="125"></div>
          </div>
          <div class="mb-2"><label class="form-label small">Warna Aksen</label><input type="color" name="warna_aksen" class="form-control form-control-color form-control-sm" value="#C8102E"></div>
          <div class="mb-2"><label class="form-label small">Background ID Card (PNG/JPG)</label><input type="file" name="background_depan" accept="image/png,image/jpeg" class="form-control form-control-sm"></div>
          <div class="mb-2 border rounded p-2 bg-light small">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <strong>Data yang Ditampilkan:</strong>
              <button type="button" class="btn btn-outline-pmi btn-sm py-0" onclick="setModalFieldsMinimal()">Hanya Foto, QR, Nama, Jabatan</button>
            </div>
            <div class="row g-1">
              <?php foreach (['foto' => 'Foto Peserta', 'qr_code' => 'QR Code', 'nama_peserta' => 'Nama Peserta', 'jabatan' => 'Jabatan', 'asal_pmi' => 'Asal PMI', 'kategori_peserta' => 'Kategori', 'no_registrasi' => 'No. Registrasi'] as $fk => $fl): ?>
                <div class="col-6"><div class="form-check"><input class="form-check-input modal-vis-chk" type="checkbox" name="visible_fields[]" value="<?= e($fk) ?>" <?= $fk !== 'no_registrasi' ? 'checked' : '' ?>><label class="form-check-label"><?= e($fl) ?></label></div></div>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="form-check"><input class="form-check-input" type="checkbox" name="show_default_header" value="1" checked> <label class="form-check-label small">Tampilkan header PMI bawaan (jika tanpa background)</label></div>
          <div class="form-check"><input class="form-check-input" type="checkbox" name="is_default" value="1" checked> <label class="form-check-label small">Jadikan Default</label></div>
        </div>
        <div class="modal-footer"><button type="submit" class="btn btn-pmi btn-sm">Buat Template</button></div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<?php
$tplIdVal = $activeTemplate ? (int) $activeTemplate['id'] : 0;
$extraScripts = '<script>
function setModalFieldsMinimal() {
  const keep = ["foto", "qr_code", "nama_peserta", "jabatan"];
  document.querySelectorAll(".modal-vis-chk").forEach(c => { c.checked = keep.includes(c.value); });
}
document.addEventListener("DOMContentLoaded", function() {
  const canvas = document.getElementById("idcardCanvas");
  if (!canvas) return;
  const scale = 96 / 25.4;
  const maxWMm = Number(canvas.dataset.wMm || 85.6);
  const maxHMm = Number(canvas.dataset.hMm || 125.0);
  let selectedEl = null;

  function applySide() {
    const bg = canvas.dataset.bgDepan;
    const showHdr = canvas.dataset.showHeader === "1";
    document.getElementById("idcardDefaultBar").style.display = (!bg && showHdr) ? "block" : "none";
    document.querySelectorAll(".idcard-drag-el").forEach(el => {
      el.style.display = (el.dataset.sisi === "depan" && el.dataset.vis === "1") ? "block" : "none";
    });
  }
  applySide();

  // Checklist visibility toggles
  document.querySelectorAll(".chk-el-vis").forEach(chk => {
    chk.addEventListener("change", () => {
      const el = document.querySelector(`.idcard-drag-el[data-id="${chk.dataset.elId}"]`);
      if (el) {
        el.dataset.vis = chk.checked ? "1" : "0";
        applySide();
      }
    });
  });

  // Preset: Hanya Foto, QR, Nama, Jabatan (Sisi Depan)
  document.getElementById("btnPresetMinimal")?.addEventListener("click", () => {
    const keep = ["foto", "qr_code", "nama_peserta", "jabatan"];
    document.querySelectorAll(".idcard-drag-el").forEach(el => {
      const show = (el.dataset.sisi === "depan" && keep.includes(el.dataset.key));
      el.dataset.vis = show ? "1" : "0";
      const chk = document.querySelector(`.chk-el-vis[data-el-id="${el.dataset.id}"]`);
      if (chk) chk.checked = show;
    });
    applySide();
    SimPmi.toast("Elemen diset ke Foto, QR, Nama & Jabatan. Klik Simpan Posisi & Elemen.", "info");
  });

  function showProps(el) {
    selectedEl = el;
    document.querySelectorAll(".idcard-drag-el").forEach(x => x.style.outline = "none");
    el.style.outline = "2px solid #C8102E";
    document.getElementById("elPropBox").innerHTML = `
      <div class="fw-bold mb-2">${el.dataset.label || el.innerText}</div>
      <div class="row g-2">
        <div class="col-6"><label class="form-label mb-0">X (mm)</label><input type="number" step="0.5" id="pX" class="form-control form-control-sm" value="${el.dataset.x}"></div>
        <div class="col-6"><label class="form-label mb-0">Y (mm)</label><input type="number" step="0.5" id="pY" class="form-control form-control-sm" value="${el.dataset.y}"></div>
        <div class="col-6"><label class="form-label mb-0">Lebar (mm)</label><input type="number" step="0.5" id="pW" class="form-control form-control-sm" value="${el.dataset.w}"></div>
        <div class="col-6"><label class="form-label mb-0">Tinggi (mm)</label><input type="number" step="0.5" id="pH" class="form-control form-control-sm" value="${el.dataset.h}"></div>
        <div class="col-4"><label class="form-label mb-0">Font (pt)</label><input type="number" id="pFs" class="form-control form-control-sm" value="${el.dataset.fs}"></div>
        <div class="col-4"><label class="form-label mb-0">Tebal</label><select id="pFw" class="form-select form-select-sm"><option value="normal" ${el.dataset.fw==="normal"?"selected":""}>Normal</option><option value="bold" ${el.dataset.fw==="bold"?"selected":""}>Bold</option></select></div>
        <div class="col-4"><label class="form-label mb-0">Warna</label><input type="color" id="pCol" class="form-control form-control-color form-control-sm" value="${el.dataset.col}"></div>
        <div class="col-6"><label class="form-label mb-0">Perataan</label><select id="pTa" class="form-select form-select-sm"><option value="left" ${el.dataset.ta==="left"?"selected":""}>Kiri</option><option value="center" ${el.dataset.ta==="center"?"selected":""}>Tengah</option><option value="right" ${el.dataset.ta==="right"?"selected":""}>Kanan</option></select></div>
      </div>`;
    ["pX","pY","pW","pH","pFs","pFw","pCol","pTa"].forEach(id => {
      document.getElementById(id).addEventListener("input", () => {
        el.dataset.x = document.getElementById("pX").value;
        el.dataset.y = document.getElementById("pY").value;
        el.dataset.w = document.getElementById("pW").value;
        el.dataset.h = document.getElementById("pH").value;
        el.dataset.fs = document.getElementById("pFs").value;
        el.dataset.fw = document.getElementById("pFw").value;
        el.dataset.col = document.getElementById("pCol").value;
        el.dataset.ta = document.getElementById("pTa").value;
        el.style.left = (Number(el.dataset.x) * scale) + "px";
        el.style.top = (Number(el.dataset.y) * scale) + "px";
        el.style.width = (Number(el.dataset.w) * scale) + "px";
        el.style.height = (Number(el.dataset.h) * scale) + "px";
        el.style.fontSize = el.dataset.fs + "pt";
        el.style.fontWeight = el.dataset.fw;
        el.style.color = el.dataset.col;
        el.style.textAlign = el.dataset.ta;
        const qrBox = el.querySelector(".idcard-qr-preview");
        if (qrBox) {
          const qrPx = Math.min(Number(el.dataset.w), Number(el.dataset.h)) * scale;
          qrBox.style.width = qrPx + "px";
          qrBox.style.height = qrPx + "px";
          qrBox.style.margin = el.dataset.ta === "left" ? "0" : (el.dataset.ta === "right" ? "0 0 0 auto" : "0 auto");
        }
      });
    });
  }

  document.querySelectorAll(".idcard-drag-el").forEach(el => {
    let dragging = false, startX = 0, startY = 0, origLeft = 0, origTop = 0;
    el.addEventListener("mousedown", e => {
      dragging = true;
      startX = e.clientX; startY = e.clientY;
      origLeft = parseFloat(el.style.left) || 0;
      origTop = parseFloat(el.style.top) || 0;
      showProps(el);
    });
    window.addEventListener("mousemove", e => {
      if (!dragging) return;
      const maxX = Math.max(0, (maxWMm - Number(el.dataset.w || 10)) * scale);
      const maxY = Math.max(0, (maxHMm - Number(el.dataset.h || 8)) * scale);
      const nx = Math.min(maxX, Math.max(0, origLeft + (e.clientX - startX)));
      const ny = Math.min(maxY, Math.max(0, origTop + (e.clientY - startY)));
      el.style.left = nx + "px";
      el.style.top = ny + "px";
      el.dataset.x = (nx / scale).toFixed(1);
      el.dataset.y = (ny / scale).toFixed(1);
      if (selectedEl === el) {
        const px = document.getElementById("pX"), py = document.getElementById("pY");
        if (px) px.value = el.dataset.x;
        if (py) py.value = el.dataset.y;
      }
    });
    window.addEventListener("mouseup", () => { dragging = false; });
  });

  document.getElementById("btnSaveLayout")?.addEventListener("click", async () => {
    const elements = [];
    document.querySelectorAll(".idcard-drag-el").forEach(el => {
      elements.push({
        id: Number(el.dataset.id),
        pos_x: Number(el.dataset.x),
        pos_y: Number(el.dataset.y),
        width: Number(el.dataset.w),
        height: Number(el.dataset.h),
        font_size: Number(el.dataset.fs),
        font_weight: el.dataset.fw,
        text_align: el.dataset.ta,
        color: el.dataset.col,
        is_visible: Number(el.dataset.vis)
      });
    });
    try {
      const res = await SimPmi.apiFetch("' . e(url('/idcard/template/' . $tplIdVal . '/elements')) . '", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ elements })
      });
      SimPmi.toast(res.message);
    } catch (e) {
      SimPmi.toast(e.message, "error");
    }
  });
});
</script>';
?>
