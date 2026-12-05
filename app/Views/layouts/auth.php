<?php // File: app/Views/layouts/auth.php ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'Login') ?> | Toko Maju Jaya</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>
    <div class="auth-wrapper">
        <div class="card-ui auth-card">
            <?= $this->renderSection('content') ?>
        </div>
    </div>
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