/**
 * ICT MANZA — Adaptive Performance Gatekeeper
 * Menampilkan layar loading "ICT MANZA" sambil menguji kemampuan perangkat:
 *   - Preferensi Reduced Motion
 *   - Save-Data / Koneksi lambat (2G)
 *   - Jumlah core CPU & RAM (hardwareConcurrency / deviceMemory)
 *   - Dukungan CSS 3D / Canvas
 *   - Mini benchmark FPS (~18 frame requestAnimationFrame)
 * Jika mampu -> masuk mode penuh (index.php)
 * Jika terbatas -> otomatis dialihkan ke versi statis ringan (landing-statis.php)
 */
(function () {
  const loader = document.getElementById('adaptiveLoader');
  if (!loader) return;

  const STORAGE_KEY = 'ict_perf_mode';
  const params = new URLSearchParams(window.location.search);
  const forcedMode = params.get('mode');

  function hideLoader() {
    loader.classList.add('hidden');
    document.body.classList.remove('is-checking-perf');
    setTimeout(() => {
      loader.style.display = 'none';
    }, 520);
  }

  function goStatic() {
    try {
      sessionStorage.setItem(STORAGE_KEY, 'static');
    } catch (e) {}
    window.location.replace('landing-statis.php');
  }

  // Override manual dari query param (?mode=full atau ?mode=static)
  if (forcedMode === 'static') {
    goStatic();
    return;
  }
  if (forcedMode === 'full') {
    try {
      sessionStorage.setItem(STORAGE_KEY, 'full');
    } catch (e) {}
    hideLoader();
    return;
  }

  // Jika sudah pernah dites pada sesi ini (misal pindah halaman galeri), langsung lewati
  try {
    const cached = sessionStorage.getItem(STORAGE_KEY);
    if (cached === 'full') {
      loader.style.display = 'none';
      document.body.classList.remove('is-checking-perf');
      return;
    }
    if (cached === 'static') {
      window.location.replace('landing-statis.php');
      return;
    }
  } catch (e) {}

  // Tampilkan loader & mulai pemeriksaan
  document.body.classList.add('is-checking-perf');
  const startTime = performance.now();

  function evaluateStaticSpecs() {
    // 1. User memilih kurangi animasi
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      return { ok: false, reason: 'reduced-motion' };
    }

    // 2. Koneksi Save-Data atau 2G
    const conn = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
    if (conn) {
      if (conn.saveData) return { ok: false, reason: 'save-data' };
      if (conn.effectiveType === 'slow-2g' || conn.effectiveType === '2g') {
        return { ok: false, reason: 'slow-network' };
      }
    }

    // 3. Hardware sangat terbatas (CPU <= 2 core atau RAM <= 2 GB)
    if (typeof navigator.hardwareConcurrency === 'number' && navigator.hardwareConcurrency <= 2) {
      return { ok: false, reason: 'low-cpu' };
    }
    if (typeof navigator.deviceMemory === 'number' && navigator.deviceMemory <= 2) {
      return { ok: false, reason: 'low-ram' };
    }

    // 4. Dukungan Canvas & CSS 3D transform
    const testCanvas = document.createElement('canvas');
    if (!testCanvas.getContext || !testCanvas.getContext('2d')) {
      return { ok: false, reason: 'no-canvas' };
    }
    if (window.CSS && typeof window.CSS.supports === 'function') {
      const supports3D = window.CSS.supports('transform-style', 'preserve-3d');
      if (!supports3D) return { ok: false, reason: 'no-3d' };
    }

    return { ok: true, reason: 'specs-ok' };
  }

  function finish(isCapable) {
    const elapsed = performance.now() - startTime;
    const minDisplay = 850; // Durasi tampil halus agar transisi loader terasa rapi
    const wait = Math.max(0, minDisplay - elapsed);

    setTimeout(() => {
      if (isCapable) {
        try {
          sessionStorage.setItem(STORAGE_KEY, 'full');
        } catch (e) {}
        hideLoader();
      } else {
        goStatic();
      }
    }, wait);
  }

  const specResult = evaluateStaticSpecs();
  if (!specResult.ok) {
    finish(false);
    return;
  }

  // 5. Micro FPS benchmark (~18 frame) untuk mendeteksi lag GPU/CPU nyata
  let frames = 0;
  const maxFrames = 18;
  let lastTs = performance.now();
  const deltas = [];

  function sample(ts) {
    const dt = ts - lastTs;
    lastTs = ts;
    if (frames > 1) {
      deltas.push(dt);
    }
    frames++;

    if (frames < maxFrames) {
      requestAnimationFrame(sample);
      return;
    }

    if (deltas.length === 0) {
      finish(true);
      return;
    }

    const avgMs = deltas.reduce((a, b) => a + b, 0) / deltas.length;
    const avgFps = avgMs > 0 ? 1000 / avgMs : 60;
    const slowFrames = deltas.filter((d) => d > 48).length; // frame < ~21fps

    // Jika rata-rata FPS >= 30 dan tidak banyak frame macet, aktifkan versi penuh
    const capable = avgFps >= 30 && slowFrames <= 5;
    finish(capable);
  }

  if (typeof requestAnimationFrame === 'function') {
    requestAnimationFrame(sample);
  } else {
    finish(false);
  }
})();
