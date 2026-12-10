<?php // File: app/Views/layouts/auth.php ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'Login') ?> | Toko Maju Jaya</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,500..800&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>
    <div class="auth-shell">
        <aside class="auth-panel">
            <div class="auth-brand">
                <span class="auth-mark"><i data-lucide="package"></i></span>
                <span>Toko Maju Jaya</span>
            </div>

            <div>
                <svg class="scene" viewBox="0 0 440 290" fill="none" role="img" aria-label="Ilustrasi rak gudang dengan satu slot kosong">
                    <defs>
                        <linearGradient id="scene-blue" x1="0" y1="0" x2="0.35" y2="1">
                            <stop offset="0" stop-color="#7DB4FF"/><stop offset="0.5" stop-color="#2F6BEA"/><stop offset="1" stop-color="#1A47C0"/>
                        </linearGradient>
                        <linearGradient id="scene-steel" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0" stop-color="#CBD5E1" stop-opacity="0.16"/><stop offset="1" stop-color="#64748B" stop-opacity="0.05"/>
                        </linearGradient>
                    </defs>
                  <rect x="40" y="36" width="6" height="226" rx="2" fill="rgba(255,255,255,.22)"/>
                  <rect x="394" y="36" width="6" height="226" rx="2" fill="rgba(255,255,255,.22)"/>
                  <rect x="40" y="96" width="360" height="6" rx="2" fill="rgba(255,255,255,.3)"/>
                  <rect x="40" y="176" width="360" height="6" rx="2" fill="rgba(255,255,255,.3)"/>
                  <rect x="40" y="256" width="360" height="6" rx="2" fill="rgba(255,255,255,.3)"/>
                  <rect x="24" y="262" width="392" height="3" rx="1.5" fill="rgba(255,255,255,.14)"/>
                  <g class="bx" style="--d:0.35s">
                    <rect x="60" y="202" width="66" height="54" rx="3" fill="url(#scene-steel)" stroke="rgba(255,255,255,.3)" stroke-width="1"/>
                    <rect x="90.0" y="202" width="6" height="23" fill="rgba(255,255,255,.16)"/>
                  </g>
                  <g class="bx" style="--d:0.42s">
                    <rect x="134" y="218" width="48" height="38" rx="3" fill="url(#scene-steel)" stroke="rgba(255,255,255,.3)" stroke-width="1"/>
                    <rect x="155.0" y="218" width="6" height="16" fill="rgba(255,255,255,.16)"/>
                  </g>
                  <g class="bx" style="--d:0.49s">
                    <rect x="190" y="194" width="78" height="62" rx="3" fill="url(#scene-blue)" stroke="rgba(147,197,253,.9)" stroke-width="1"/>
                    <rect x="226.0" y="194" width="6" height="26" fill="rgba(255,255,255,.16)"/>
                  </g>
                  <g class="bx" style="--d:0.56s">
                    <rect x="276" y="222" width="42" height="34" rx="3" fill="url(#scene-steel)" stroke="rgba(255,255,255,.3)" stroke-width="1"/>
                    <rect x="294.0" y="222" width="6" height="14" fill="rgba(255,255,255,.16)"/>
                  </g>
                  <g class="bx" style="--d:0.63s">
                    <rect x="326" y="206" width="40" height="50" rx="3" fill="url(#scene-steel)" stroke="rgba(255,255,255,.3)" stroke-width="1"/>
                    <rect x="343.0" y="206" width="6" height="21" fill="rgba(255,255,255,.16)"/>
                  </g>
                  <g class="bx" style="--d:0.7s">
                    <rect x="58" y="130" width="54" height="46" rx="3" fill="url(#scene-steel)" stroke="rgba(255,255,255,.3)" stroke-width="1"/>
                    <rect x="82.0" y="130" width="6" height="19" fill="rgba(255,255,255,.16)"/>
                  </g>
                  <g class="bx" style="--d:0.77s">
                    <rect x="120" y="138" width="74" height="38" rx="3" fill="url(#scene-steel)" stroke="rgba(255,255,255,.3)" stroke-width="1"/>
                    <rect x="154.0" y="138" width="6" height="16" fill="rgba(255,255,255,.16)"/>
                  </g>
                  <g class="bx" style="--d:0.84s">
                    <rect x="202" y="120" width="46" height="56" rx="3" fill="url(#scene-steel)" stroke="rgba(255,255,255,.3)" stroke-width="1"/>
                    <rect x="222.0" y="120" width="6" height="24" fill="rgba(255,255,255,.16)"/>
                  </g>
                  <g class="bx" style="--d:0.91s">
                    <rect x="256" y="134" width="68" height="42" rx="3" fill="url(#scene-blue)" stroke="rgba(147,197,253,.9)" stroke-width="1"/>
                    <rect x="287.0" y="134" width="6" height="18" fill="rgba(255,255,255,.16)"/>
                  </g>
                  <g class="bx" style="--d:0.98s">
                    <rect x="334" y="142" width="34" height="34" rx="3" fill="url(#scene-steel)" stroke="rgba(255,255,255,.3)" stroke-width="1"/>
                    <rect x="348.0" y="142" width="6" height="14" fill="rgba(255,255,255,.16)"/>
                  </g>
                  <g class="bx" style="--d:1.05s">
                    <rect x="62" y="54" width="58" height="42" rx="3" fill="url(#scene-steel)" stroke="rgba(255,255,255,.3)" stroke-width="1"/>
                    <rect x="88.0" y="54" width="6" height="18" fill="rgba(255,255,255,.16)"/>
                  </g>
                  <g class="bx" style="--d:1.12s">
                    <rect x="128" y="64" width="40" height="32" rx="3" fill="url(#scene-steel)" stroke="rgba(255,255,255,.3)" stroke-width="1"/>
                    <rect x="145.0" y="64" width="6" height="13" fill="rgba(255,255,255,.16)"/>
                  </g>
                  <g class="bx" style="--d:1.19s">
                    <rect x="176" y="48" width="84" height="48" rx="3" fill="url(#scene-steel)" stroke="rgba(255,255,255,.3)" stroke-width="1"/>
                    <rect x="215.0" y="48" width="6" height="20" fill="rgba(255,255,255,.16)"/>
                  </g>
                  <g class="bx" style="--d:1.26s">
                    <rect x="270" y="60" width="48" height="36" rx="3" fill="url(#scene-steel)" stroke="rgba(255,255,255,.3)" stroke-width="1"/>
                    <rect x="291.0" y="60" width="6" height="15" fill="rgba(255,255,255,.16)"/>
                  </g>
                  <rect class="slot" x="330" y="56" width="58" height="40" rx="3" stroke="#F5A800" stroke-width="1.5" stroke-dasharray="5 5" fill="rgba(245,168,0,.08)"/>
                </svg>
                <h2 class="auth-headline" data-splitting>Stok gudang yang selalu tercatat rapi.</h2>
                <p class="auth-lead">Catat barang masuk dan keluar, lalu terima peringatan sebelum persediaan habis.</p>
            </div>

            <ul class="auth-points">
                <li><i data-lucide="bell-ring"></i> Peringatan stok menipis</li>
                <li><i data-lucide="arrow-left-right"></i> Barang masuk dan keluar terintegrasi</li>
                <li><i data-lucide="shield-check"></i> Hak akses Admin dan Staff Gudang</li>
            </ul>
        </aside>

        <main class="auth-main">
            <svg class="auth-silhouette" viewBox="0 0 1440 400" preserveAspectRatio="xMidYMax slice" aria-hidden="true" focusable="false">
                <defs>
                    <mask id="sil-cut">
                        <rect width="1440" height="400" fill="#fff"/>
                        <!-- pintu gulung gudang kiri -->
                        <rect x="100" y="312" width="72" height="88" fill="#000"/>
                        <rect x="230" y="312" width="72" height="88" fill="#000"/>
                        <rect x="360" y="312" width="72" height="88" fill="#000"/>
                        <rect x="490" y="312" width="72" height="88" fill="#000"/>
                        <!-- jendela strip -->
                        <rect x="84" y="266" width="34" height="14" fill="#000"/>
                        <rect x="142" y="266" width="34" height="14" fill="#000"/>
                        <rect x="200" y="266" width="34" height="14" fill="#000"/>
                        <rect x="258" y="266" width="34" height="14" fill="#000"/>
                        <rect x="316" y="266" width="34" height="14" fill="#000"/>
                        <rect x="374" y="266" width="34" height="14" fill="#000"/>
                        <rect x="432" y="266" width="34" height="14" fill="#000"/>
                        <rect x="490" y="266" width="34" height="14" fill="#000"/>
                        <rect x="548" y="266" width="34" height="14" fill="#000"/>
                        <!-- pintu dock gedung kanan + papan nama -->
                        <rect x="932" y="332" width="54" height="68" fill="#000"/>
                        <rect x="1010" y="332" width="54" height="68" fill="#000"/>
                        <rect x="1088" y="332" width="54" height="68" fill="#000"/>
                        <rect x="1166" y="332" width="54" height="68" fill="#000"/>
                        <rect x="1244" y="332" width="54" height="68" fill="#000"/>
                        <rect x="1322" y="332" width="54" height="68" fill="#000"/>
                        <rect x="940" y="252" width="410" height="20" fill="#000"/>
                    </mask>
                </defs>
                <g fill="currentColor">
                    <g mask="url(#sil-cut)">
                        <path d="M60 250 L60 200 L172 250 L172 200 L284 250 L284 200 L396 250 L396 200 L508 250 L508 200 L620 250 L620 400 L60 400 Z"/>
                        <rect x="900" y="232" width="500" height="168"/>
                        <rect x="890" y="222" width="520" height="12"/>
                        <rect x="880" y="318" width="540" height="8"/>
                        <rect x="930" y="200" width="44" height="22"/>
                        <rect x="1110" y="194" width="58" height="28"/>
                        <rect x="1260" y="204" width="36" height="18"/>
                    </g>
                    <!-- cerobong & silo -->
                    <rect x="540" y="150" width="16" height="100"/>
                    <rect x="535" y="144" width="26" height="8"/>
                    <path d="M1412 400 V240 a22 22 0 0 1 44 0 V400 Z"/>
                    <!-- rak palet -->
                    <rect x="650" y="236" width="6" height="164"/>
                    <rect x="706" y="236" width="6" height="164"/>
                    <rect x="762" y="236" width="6" height="164"/>
                    <rect x="650" y="284" width="118" height="6"/>
                    <rect x="650" y="334" width="118" height="6"/>
                    <rect x="650" y="384" width="118" height="6"/>
                    <rect x="660" y="252" width="34" height="32"/>
                    <rect x="700" y="264" width="28" height="20"/>
                    <rect x="712" y="300" width="40" height="34"/>
                    <rect x="660" y="306" width="40" height="28"/>
                    <rect x="666" y="352" width="30" height="32"/>
                    <rect x="716" y="356" width="42" height="28"/>
                    <rect x="734" y="258" width="26" height="26"/>
                    <!-- forklift -->
                    <circle cx="808" cy="391" r="9"/>
                    <circle cx="846" cy="391" r="9"/>
                    <rect x="796" y="364" width="62" height="22" rx="3"/>
                    <rect x="800" y="336" width="4" height="30"/>
                    <rect x="838" y="336" width="4" height="30"/>
                    <rect x="798" y="332" width="48" height="6"/>
                    <rect x="862" y="318" width="5" height="82"/>
                    <rect x="867" y="394" width="26" height="4"/>
                    <rect x="858" y="372" width="9" height="6"/>
                    <!-- krat -->
                    <rect x="14" y="364" width="46" height="36"/>
                    <rect x="24" y="332" width="30" height="32"/>
                    <rect x="0" y="388" width="70" height="12"/>
                </g>
            </svg>
            <div class="auth-wrap">
                <div class="auth-brand-mobile">
                    <span class="brand-mark"><i data-lucide="package"></i></span>
                    <span>Toko Maju Jaya</span>
                </div>
                <?= $this->renderSection('content') ?>
            </div>
        </main>
    </div>

    <script src="https://unpkg.com/lucide@0.462.0/dist/umd/lucide.min.js"></script>
    <script src="https://unpkg.com/splitting@1.0.6/dist/splitting.min.js"></script>
    <script src="<?= base_url('assets/js/ui.js') ?>" defer></script>
    <script>
        document.querySelectorAll('[data-api-auth]').forEach((form) => {
            const feedback = form.querySelector('[data-form-feedback]');
            const submit = form.querySelector('button[type="submit"]');

            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                feedback.className = 'alert d-none';
                feedback.textContent = '';
                submit.disabled = true;

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        body: new FormData(form),
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                    });
                    const result = await response.json();

                    if (!response.ok || result.status !== 'success') {
                        const errors = result.errors && typeof result.errors === 'object'
                            ? Object.values(result.errors)
                            : [];
                        feedback.className = 'alert alert-danger';
                        feedback.textContent = [result.message, ...errors].filter(Boolean).join(' ');
                        return;
                    }

                    if (form.dataset.successRedirect) {
                        window.location.assign(form.dataset.successRedirect);
                        return;
                    }

                    feedback.className = 'alert alert-success';
                    feedback.textContent = result.message || 'Berhasil.';
                    form.reset();
                } catch {
                    feedback.className = 'alert alert-danger';
                    feedback.textContent = 'Tidak dapat menghubungi server. Silakan coba lagi.';
                } finally {
                    submit.disabled = false;
                }
            });
        });
    </script>
    <script>
        // Tampilan saja: tombol lihat/sembunyikan password. Tidak menyentuh pengiriman form.
        document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
            const input = document.getElementById(btn.dataset.togglePassword);
            if (!input) return;
            btn.addEventListener('click', () => {
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.setAttribute('aria-pressed', show ? 'true' : 'false');
                btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
            });
        });
    </script>
</body>
</html>
