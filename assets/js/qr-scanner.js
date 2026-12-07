// Reusable Camera QR Scanner (ZXing) + Hardware Barcode/QR Scanner Helper
window.SimQrScanner = {
  codeReader: null,
  active: false,

  async start(videoElementId, onDecoded) {
    if (typeof ZXing === 'undefined') {
      SimPmi.toast('Library ZXing belum termuat. Gunakan alat scanner atau input manual.', 'warning');
      return;
    }
    try {
      this.stop();
      this.codeReader = new ZXing.BrowserQRCodeReader();
      const devices = await this.codeReader.listVideoInputDevices();
      const deviceId = devices.length > 0
        ? (devices.find(d => /back|rear|environment/i.test(d.label))?.deviceId || devices[0].deviceId)
        : undefined;
      this.active = true;
      let lastToken = '';
      let lastTime = 0;

      this.codeReader.decodeFromVideoDevice(deviceId, videoElementId, (result, err) => {
        if (result) {
          const text = result.getText().trim();
          const now = Date.now();
          if (text && (text !== lastToken || now - lastTime > 3000)) {
            lastToken = text;
            lastTime = now;
            onDecoded(text);
          }
        }
      });
    } catch (e) {
      SimPmi.toast('Kamera tidak dapat diakses: ' + e.message, 'error');
    }
  },

  stop() {
    if (this.codeReader) {
      try { this.codeReader.reset(); } catch (_) {}
      this.codeReader = null;
    }
    this.active = false;
  },

  /**
   * Bind hardware QR/Barcode scanner + autofocus + live auto-search to an input field.
   * @param {HTMLInputElement} inputEl
   * @param {Object} opts { searchBtn, onScan(val, source), onAutoSearch(val), focusToggleEl, autoInputMinLen }
   */
  attachHardwareScanner(inputEl, opts = {}) {
    if (!inputEl) return;
    const minLen = opts.autoInputMinLen ?? 2;
    let debounceTimer = null;
    let lastKeyTime = 0;
    let burstCount = 0;

    const focusInput = () => {
      if (opts.focusToggleEl && !opts.focusToggleEl.checked) return;
      // Jangan curi fokus jika user sedang mengetik di input/select/textarea lain atau modal terbuka
      const active = document.activeElement;
      const modalOpen = document.querySelector('.modal.show');
      if (modalOpen) return;
      if (active && active !== inputEl && ['INPUT', 'SELECT', 'TEXTAREA', 'OPTION'].includes(active.tagName)) {
        return;
      }
      inputEl.focus({ preventScroll: true });
    };

    // Fokus langsung saat halaman dimuat
    setTimeout(() => {
      inputEl.focus();
      inputEl.select?.();
    }, 120);

    // Pertahankan fokus saat klik area kosong halaman (jika mode alat scanner aktif)
    document.addEventListener('click', (e) => {
      if (!opts.focusToggleEl || !opts.focusToggleEl.checked) return;
      if (e.target.closest('input, select, textarea, button, a, label, .modal, .swal2-container')) return;
      setTimeout(focusInput, 50);
    });

    // Tangkap pengetikan cepat dari alat scanner (keyboard wedge) & Enter
    inputEl.addEventListener('keydown', (e) => {
      const now = Date.now();
      if (now - lastKeyTime < 55) {
        burstCount++;
      } else {
        burstCount = 0;
      }
      lastKeyTime = now;

      if (e.key === 'Enter') {
        e.preventDefault();
        clearTimeout(debounceTimer);
        const val = inputEl.value.trim();
        if (val && opts.onScan) {
          opts.onScan(val, burstCount >= 5 ? 'scanner' : 'enter');
        }
      }
    });

    // Otomatis mencari saat mengetik / input masuk dari alat scanner tanpa Enter
    inputEl.addEventListener('input', () => {
      clearTimeout(debounceTimer);
      const val = inputEl.value.trim();
      if (!val) return;

      // Token QR standar aplikasi adalah 40 karakter hex (atau burst cepat >= 24 karakter)
      const isQrToken = /^[a-f0-9]{32,64}$/i.test(val);
      if (isQrToken) {
        debounceTimer = setTimeout(() => {
          if (opts.onScan) opts.onScan(val, 'scanner');
        }, 60);
        return;
      }

      if (val.length >= minLen && opts.onAutoSearch) {
        debounceTimer = setTimeout(() => {
          opts.onAutoSearch(val);
        }, 320);
      }
    });

    if (opts.searchBtn) {
      opts.searchBtn.addEventListener('click', () => {
        clearTimeout(debounceTimer);
        const val = inputEl.value.trim();
        if (val && opts.onScan) {
          opts.onScan(val, 'button');
        } else {
          inputEl.focus();
        }
      });
    }

    return {
      refocus(clear = false) {
        if (clear) inputEl.value = '';
        setTimeout(() => {
          inputEl.focus();
        }, 80);
      }
    };
  }
};
