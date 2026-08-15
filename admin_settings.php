<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();
if (!hasRole('Super Administrator')) {
    redirect(BASE_URL . 'index.php', 'Access denied.', 'danger');
}

$pageTitle = 'Settings';
$msg = '';
$setting = $pdo->query("SELECT * FROM settings ORDER BY id DESC LIMIT 1")->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    $data = [
        'site_name' => trim($_POST['site_name'] ?? SITE_NAME),
        'logo_path' => trim($_POST['logo_path'] ?? ''),
        'contact_info' => trim($_POST['contact_info'] ?? ''),
        'email_settings' => trim($_POST['email_settings'] ?? ''),
        'map_settings' => trim($_POST['map_settings'] ?? ''),
    ];
    if ($setting) {
        $pdo->prepare("UPDATE settings SET site_name=:site_name, logo_path=:logo_path, contact_info=:contact_info, email_settings=:email_settings, map_settings=:map_settings WHERE id=:id")
            ->execute($data + ['id' => $setting['id']]);
    } else {
        $pdo->prepare("INSERT INTO settings (site_name, logo_path, contact_info, email_settings, map_settings) VALUES (:site_name, :logo_path, :contact_info, :email_settings, :map_settings)")
            ->execute($data);
    }
    $msg = 'Settings saved.';
    $setting = $pdo->query("SELECT * FROM settings ORDER BY id DESC LIMIT 1")->fetch();
}
?>
<div class="row">
  <div class="col-lg-3"><?php include __DIR__ . '/includes/sidebar.php'; ?></div>
  <div class="col-lg-9">
    <h2 class="text-success fw-bold mb-3">System Settings</h2>
    <?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
    <div class="card border-0 shadow-sm"><div class="card-body"><form method="post"><input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>"><div class="mb-3"><label class="form-label">Site Name</label><input class="form-control" name="site_name" value="<?= e($setting['site_name'] ?? SITE_NAME) ?>"></div><div class="mb-3"><label class="form-label">Logo Path</label><input class="form-control" name="logo_path" value="<?= e($setting['logo_path'] ?? '') ?>"></div><div class="mb-3"><label class="form-label">Contact Info</label><textarea class="form-control" name="contact_info" rows="3"><?= e($setting['contact_info'] ?? '') ?></textarea></div><div class="mb-3"><label class="form-label">Email Settings</label><textarea class="form-control" name="email_settings" rows="3"><?= e($setting['email_settings'] ?? '') ?></textarea></div><div class="mb-3"><label class="form-label">Map Settings</label><textarea class="form-control" name="map_settings" rows="3"><?= e($setting['map_settings'] ?? '') ?></textarea></div><button class="btn btn-success rounded-pill px-4">Save Settings</button></form></div></div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
