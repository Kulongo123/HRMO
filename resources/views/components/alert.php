<?php
$flashKeys = ['success', 'error', 'warning', 'info'];
foreach ($flashKeys as $key) {
    $msg = get_flash($key);
    if ($msg):
        $type = $msg['type'] ?? $key;
        $bsType = match ($type) {
            'error'   => 'danger',
            'success' => 'success',
            'warning' => 'warning',
            default   => 'info',
        };
?>
<div class="alert alert-<?= $bsType ?> alert-dismissible fade show" role="alert">
    <?= e($msg['message']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php
    endif;
}
// Also check generic flash
$generic = get_flash('message');
if ($generic):
    $bsType = match ($generic['type'] ?? 'info') {
        'error'   => 'danger',
        'success' => 'success',
        'warning' => 'warning',
        default   => 'info',
    };
?>
<div class="alert alert-<?= $bsType ?> alert-dismissible fade show" role="alert">
    <?= e($generic['message']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>
