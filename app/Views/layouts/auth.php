<?php // File: app/Views/layouts/auth.php ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'Login') ?> | Toko Maju Jaya</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Newsreader:ital,wght@0,400;0,500;1,400&family=Space+Grotesk:wght@500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com/3.4.17"></script>
    <script>tailwind.config = { corePlugins: { preflight: false } };</script>
    <link href="<?= base_url('assets/css/style.css') ?>" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
</head>
<body class="m-0 bg-[#F8FAFC] font-['Plus_Jakarta_Sans',sans-serif]">
    <div class="grid min-h-screen lg:grid-cols-12">
        <aside class="auth-panel relative hidden flex-col justify-between bg-[#0B0D11] p-12 text-white lg:col-span-5 lg:flex">
            <div class="flex items-center gap-3">
                <span class="grid h-9 w-9 place-items-center rounded-lg border border-white/15 bg-white/5">
                    <i data-lucide="package" class="h-[18px] w-[18px]"></i>
                </span>
                <span class="text-[15px] font-medium">Toko Maju Jaya</span>
            </div>

            <div>
                <span class="mb-6 inline-flex items-center gap-2 rounded-full border border-white/15 px-3 py-1 text-xs text-zinc-300">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#2563EB]"></span> Sistem Informasi Manajemen Gudang
                </span>
                <h2 class="m-0 max-w-md font-['Newsreader',serif] text-[44px] font-normal leading-[1.1]" data-splitting>
                    Stok gudang yang selalu tercatat rapi.
                </h2>
                <p class="mt-5 max-w-sm text-sm leading-relaxed text-zinc-400">
                    Catat barang masuk dan keluar, lalu terima peringatan sebelum persediaan habis.
                </p>
            </div>

            <ul class="m-0 flex list-none flex-col gap-3 p-0 text-[13px] text-zinc-400">
                <li class="flex items-center gap-3"><i data-lucide="bell-ring" class="h-4 w-4"></i> Peringatan stok menipis</li>
                <li class="flex items-center gap-3"><i data-lucide="arrow-left-right" class="h-4 w-4"></i> Barang masuk dan keluar terintegrasi</li>
                <li class="flex items-center gap-3"><i data-lucide="shield-check" class="h-4 w-4"></i> Hak akses Admin dan Staff Gudang</li>
            </ul>
        </aside>

        <main class="flex items-center justify-center bg-[#F8FAFC] p-6 lg:col-span-7">
            <div class="w-full max-w-[400px]">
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
</body>
</html>