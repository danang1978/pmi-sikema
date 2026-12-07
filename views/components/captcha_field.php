<?php
$ns = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($captchaNs ?? 'default')) ?: 'default';
$captchaUri = \App\Core\Captcha::dataUri($ns);
$imgId = 'captchaImg_' . $ns;
$inId = 'captchaInput_' . $ns;
?>
<div class="border rounded-3 p-3 bg-light-subtle mb-3">
  <div style="position:absolute;left:-9999px;top:-9999px;height:0;width:0;overflow:hidden;" aria-hidden="true">
    <label>Jangan isi kolom ini</label>
    <input type="text" name="website_hp" tabindex="-1" autocomplete="off" value="">
  </div>
  <label for="<?= e($inId) ?>" class="form-label small fw-bold mb-2">
    <i class="bi bi-shield-lock text-pmi me-1"></i>Verifikasi Keamanan (CAPTCHA) *
  </label>
  <div class="d-flex flex-wrap align-items-center gap-2">
    <img src="<?= e($captchaUri) ?>" id="<?= e($imgId) ?>" alt="Kode CAPTCHA" class="border rounded bg-white" width="176" height="50">
    <button type="button" class="btn btn-outline-secondary btn-sm" title="Muat ulang kode CAPTCHA" onclick="refreshSimCaptcha('<?= e($imgId) ?>', '<?= e($ns) ?>')">
      <i class="bi bi-arrow-clockwise"></i> Ganti Kode
    </button>
    <div class="flex-grow-1" style="min-width:170px;">
      <input type="text" id="<?= e($inId) ?>" name="captcha_code" class="form-control form-control-sm text-uppercase fw-bold" maxlength="6" placeholder="Ketik 5 karakter di gambar" autocomplete="off" required>
    </div>
  </div>
  <div class="form-text small">Masukkan 5 huruf/angka yang terlihat pada gambar (tidak peka huruf besar/kecil).</div>
</div>
<?php if (empty($GLOBALS['_sim_captcha_js_loaded'])): $GLOBALS['_sim_captcha_js_loaded'] = true; ?>
<script>
window.refreshSimCaptcha = function(imgId, ns) {
  const img = document.getElementById(imgId);
  if (img) {
    img.src = <?= json_encode(url('/captcha/image')) ?> + '?ns=' + encodeURIComponent(ns) + '&t=' + Date.now();
  }
};
</script>
<?php endif; ?>
