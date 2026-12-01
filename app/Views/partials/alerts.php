<?php // File: app/Views/partials/alerts.php

helper('form');

$success = session()->getFlashdata('success');
$error   = session()->getFlashdata('error');
$errors  = session()->getFlashdata('errors'); // fallback bila backend mengirim array manual
?>
<?php if ($success): ?>
    <div class="alert alert-success" role="alert"><?= esc($success) ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger" role="alert"><?= esc($error) ?></div>
<?php endif; ?>

<?php if (! empty($errors) && is_array($errors)): ?>
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0 ps-3">
            <?php foreach ($errors as $msg): ?>
                <li><?= esc($msg) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php elseif (empty($errors) && function_exists('validation_list_errors') && validation_list_errors()): ?>
    <div class="alert alert-danger" role="alert">
        <?= validation_list_errors() ?>
    </div>
<?php endif; ?>