<?php // File: app/Views/partials/alerts.php

helper('form');

$success = session()->getFlashdata('success');
$error   = session()->getFlashdata('error');
$errors  = session()->getFlashdata('errors'); // fallback bila backend mengirim array manual
$validationErrors = '';

if (empty($errors) && function_exists('validation_list_errors')) {
    $validationErrors = validation_list_errors();
}

$hasFieldErrors = is_array($errors) && $errors !== [];
$hasValidationErrors = trim(strip_tags($validationErrors)) !== '';
$hasErrors = (bool) $error || $hasFieldErrors || $hasValidationErrors;
?>
<?php if ($success): ?>
    <div class="alert alert-success" role="alert"><?= esc($success) ?></div>
<?php elseif ($hasErrors): ?>
    <div class="alert alert-danger" role="alert">
        <?php if ($error): ?>
            <p class="<?= ($hasFieldErrors || $hasValidationErrors) ? 'mb-1' : 'mb-0' ?>">
                <?= esc($error) ?>
            </p>
        <?php endif; ?>

        <?php if ($hasFieldErrors): ?>
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $msg): ?>
                    <li><?= esc($msg) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php elseif ($hasValidationErrors): ?>
            <?= $validationErrors ?>
        <?php endif; ?>
    </div>
<?php endif; ?>