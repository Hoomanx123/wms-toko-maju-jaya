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
                  <rect x="40" y="36" width="6" height="226" rx="2" fill="rgba(255,255,255,.22)"/>
                  <rect x="394" y="36" width="6" height="226" rx="2" fill="rgba(255,255,255,.22)"/>
                  <rect x="40" y="96" width="360" height="6" rx="2" fill="rgba(255,255,255,.3)"/>
                  <rect x="40" y="176" width="360" height="6" rx="2" fill="rgba(255,255,255,.3)"/>
                  <rect x="40" y="256" width="360" height="6" rx="2" fill="rgba(255,255,255,.3)"/>
                  <rect x="24" y="262" width="392" height="3" rx="1.5" fill="rgba(255,255,255,.14)"/>
                  <g class="bx" style="--d:0.35s">
                    <rect x="60" y="202" width="66" height="54" rx="3" fill="rgba(255,255,255,.07)" stroke="rgba(255,255,255,.3)" stroke-width="1"/>
                    <rect x="90.0" y="202" width="6" height="23" fill="rgba(255,255,255,.16)"/>
                  </g>
                  <g class="bx" style="--d:0.42s">
                    <rect x="134" y="218" width="48" height="38" rx="3" fill="rgba(255,255,255,.07)" stroke="rgba(255,255,255,.3)" stroke-width="1"/>
                    <rect x="155.0" y="218" width="6" height="16" fill="rgba(255,255,255,.16)"/>
                  </g>
                  <g class="bx" style="--d:0.49s">
                    <rect x="190" y="194" width="78" height="62" rx="3" fill="rgba(37,99,235,.78)" stroke="rgba(147,197,253,.9)" stroke-width="1"/>
                    <rect x="226.0" y="194" width="6" height="26" fill="rgba(255,255,255,.16)"/>
                  </g>
                  <g class="bx" style="--d:0.56s">
                    <rect x="276" y="222" width="42" height="34" rx="3" fill="rgba(255,255,255,.07)" stroke="rgba(255,255,255,.3)" stroke-width="1"/>
                    <rect x="294.0" y="222" width="6" height="14" fill="rgba(255,255,255,.16)"/>
                  </g>
                  <g class="bx" style="--d:0.63s">
                    <rect x="326" y="206" width="40" height="50" rx="3" fill="rgba(255,255,255,.07)" stroke="rgba(255,255,255,.3)" stroke-width="1"/>
                    <rect x="343.0" y="206" width="6" height="21" fill="rgba(255,255,255,.16)"/>
                  </g>
                  <g class="bx" style="--d:0.7s">
                    <rect x="58" y="130" width="54" height="46" rx="3" fill="rgba(255,255,255,.07)" stroke="rgba(255,255,255,.3)" stroke-width="1"/>
                    <rect x="82.0" y="130" width="6" height="19" fill="rgba(255,255,255,.16)"/>
                  </g>
                  <g class="bx" style="--d:0.77s">
                    <rect x="120" y="138" width="74" height="38" rx="3" fill="rgba(255,255,255,.07)" stroke="rgba(255,255,255,.3)" stroke-width="1"/>
                    <rect x="154.0" y="138" width="6" height="16" fill="rgba(255,255,255,.16)"/>
                  </g>
                  <g class="bx" style="--d:0.84s">
                    <rect x="202" y="120" width="46" height="56" rx="3" fill="rgba(255,255,255,.07)" stroke="rgba(255,255,255,.3)" stroke-width="1"/>
                    <rect x="222.0" y="120" width="6" height="24" fill="rgba(255,255,255,.16)"/>
                  </g>
                  <g class="bx" style="--d:0.91s">
                    <rect x="256" y="134" width="68" height="42" rx="3" fill="rgba(37,99,235,.78)" stroke="rgba(147,197,253,.9)" stroke-width="1"/>
                    <rect x="287.0" y="134" width="6" height="18" fill="rgba(255,255,255,.16)"/>
                  </g>
                  <g class="bx" style="--d:0.98s">
                    <rect x="334" y="142" width="34" height="34" rx="3" fill="rgba(255,255,255,.07)" stroke="rgba(255,255,255,.3)" stroke-width="1"/>
                    <rect x="348.0" y="142" width="6" height="14" fill="rgba(255,255,255,.16)"/>
                  </g>
                  <g class="bx" style="--d:1.05s">
                    <rect x="62" y="54" width="58" height="42" rx="3" fill="rgba(255,255,255,.07)" stroke="rgba(255,255,255,.3)" stroke-width="1"/>
                    <rect x="88.0" y="54" width="6" height="18" fill="rgba(255,255,255,.16)"/>
                  </g>
                  <g class="bx" style="--d:1.12s">
                    <rect x="128" y="64" width="40" height="32" rx="3" fill="rgba(255,255,255,.07)" stroke="rgba(255,255,255,.3)" stroke-width="1"/>
                    <rect x="145.0" y="64" width="6" height="13" fill="rgba(255,255,255,.16)"/>
                  </g>
                  <g class="bx" style="--d:1.19s">
                    <rect x="176" y="48" width="84" height="48" rx="3" fill="rgba(255,255,255,.07)" stroke="rgba(255,255,255,.3)" stroke-width="1"/>
                    <rect x="215.0" y="48" width="6" height="20" fill="rgba(255,255,255,.16)"/>
                  </g>
                  <g class="bx" style="--d:1.26s">
                    <rect x="270" y="60" width="48" height="36" rx="3" fill="rgba(255,255,255,.07)" stroke="rgba(255,255,255,.3)" stroke-width="1"/>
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
