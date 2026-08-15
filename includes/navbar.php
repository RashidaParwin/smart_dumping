<?php
// includes/navbar.php
// Navigation bar with language switcher, roles links, and notifications indicator

require_once __DIR__ . '/auth.php';
$isUserLoggedIn = isLoggedIn();
$userRole = getUserRole();
$activeLang = $_SESSION['lang'] ?? 'en';

// Fetch unread notifications count if logged in
$unreadNotifCount = 0;
if ($isUserLoggedIn) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0");
    $stmt->execute(['uid' => $_SESSION['user_id']]);
    $unreadNotifCount = (int)$stmt->fetchColumn();
}
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-success shadow-sm sticky-top">
  <div class="container-fluid px-4">
    <a class="navbar-brand d-flex align-items-center fw-bold" href="<?= BASE_URL ?>index.php">
      <i class="bi bi-recycle me-2"></i>
      <span>Smart Dumping</span>
    </a>
    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarText" 
            aria-controls="navbarText" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarText">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item">
          <a class="nav-link" href="<?= BASE_URL ?>index.php"><?= $lang['nav_home'] ?></a>
        </li>
        <?php if ($isUserLoggedIn): ?>
          <li class="nav-item">
            <?php
            // Dashboard routing link
            $dashboardLink = BASE_URL . 'index.php';
            if ($userRole === 'Super Administrator') $dashboardLink = BASE_URL . 'admin/dashboard.php';
            elseif ($userRole === 'Environmental Officer') $dashboardLink = BASE_URL . 'officer_dashboard.php';
            elseif ($userRole === 'Citizen') $dashboardLink = BASE_URL . 'citizen/dashboard.php';
            elseif ($userRole === 'Cleanup Team Leader' || $userRole === 'Cleanup Team Member') $dashboardLink = BASE_URL . 'team_dashboard.php';
            ?>
            <a class="nav-link" href="<?= $dashboardLink ?>"><?= $lang['nav_dashboard'] ?></a>
          </li>
        <?php endif; ?>
      </ul>
      
      <ul class="navbar-nav ms-auto align-items-center">
        <!-- Language Switcher -->
        <li class="nav-item dropdown me-3">
          <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="langDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="bi bi-globe2 me-1"></i> <?= $lang['nav_language'] ?>
          </a>
          <ul class="dropdown-menu dropdown-menu-end border-0 shadow-sm" aria-labelledby="langDropdown">
            <li><a class="dropdown-item d-flex justify-content-between align-items-center <?= $activeLang === 'en' ? 'active bg-success' : '' ?>" href="?lang=en">English <span>EN</span></a></li>
            <li><a class="dropdown-item d-flex justify-content-between align-items-center <?= $activeLang === 'si' ? 'active bg-success' : '' ?>" href="?lang=si">සිංහල <span>SI</span></a></li>
            <li><a class="dropdown-item d-flex justify-content-between align-items-center <?= $activeLang === 'ta' ? 'active bg-success' : '' ?>" href="?lang=ta">தமிழ் <span>TA</span></a></li>
          </ul>
        </li>

        <?php if ($isUserLoggedIn): ?>
          <!-- Notifications Badge -->
          <li class="nav-item position-relative me-3">
            <a class="nav-link p-2" href="#" id="notificationBell" data-bs-toggle="modal" data-bs-target="#notificationModal">
              <i class="bi bi-bell-fill fs-5"></i>
              <?php if ($unreadNotifCount > 0): ?>
                <span class="position-absolute top-1 start-70 translate-middle badge rounded-pill bg-danger border border-light" style="font-size: 0.65rem;">
                  <?= $unreadNotifCount ?>
                </span>
              <?php endif; ?>
            </a>
          </li>
          
          <!-- User Dropdown Menu -->
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle d-flex align-items-center fw-semibold text-white" href="#" id="userMenuDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="bi bi-person-circle fs-5 me-1"></i> Account
            </a>
            <ul class="dropdown-menu dropdown-menu-end border-0 shadow-sm" aria-labelledby="userMenuDropdown">
              <li>
                <div class="px-3 py-2 text-muted" style="font-size: 0.85rem;">
                  <?= $lang['logged_in_as'] ?>:<br>
                  <strong class="text-success"><?= e($_SESSION['user_name'] ?? $userRole) ?></strong>
                </div>
              </li>
              <li><hr class="dropdown-divider"></li>
              <!-- Edit Profile -->
              <?php
              $profileEditLink = BASE_URL . 'register.php?edit=1';
              ?>
              <li><a class="dropdown-item" href="<?= $profileEditLink ?>"><i class="bi bi-person-gear me-2"></i>Edit Profile</a></li>
              <li><a class="dropdown-item" href="<?= BASE_URL ?>logout.php"><i class="bi bi-box-arrow-right me-2 text-danger"></i><?= $lang['nav_logout'] ?></a></li>
            </ul>
          </li>
        <?php else: ?>
          <li class="nav-item me-2">
            <a class="btn btn-outline-light btn-sm px-3 rounded-pill" href="<?= BASE_URL ?>login.php"><?= $lang['nav_login'] ?></a>
          </li>
          <li class="nav-item">
            <a class="btn btn-light btn-sm px-3 rounded-pill text-success fw-bold" href="<?= BASE_URL ?>register.php"><?= $lang['nav_register'] ?></a>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<!-- Notifications Modal -->
<?php if ($isUserLoggedIn): ?>
<div class="modal fade" id="notificationModal" tabindex="-1" aria-labelledby="notificationModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable">
    <div class="modal-content border-0 shadow-lg">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title fw-bold" id="notificationModalLabel"><i class="bi bi-bell-fill me-2"></i>Notifications</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-0">
        <div class="list-group list-group-flush" id="notificationList">
          <!-- Dynamically loaded via AJAX -->
          <div class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm text-success me-2" role="status"></div>Loading...</div>
        </div>
      </div>
      <div class="modal-footer justify-content-between">
        <button type="button" class="btn btn-sm btn-outline-success" onclick="markAllNotificationsRead()"><i class="bi bi-check2-all me-1"></i>Mark All Read</button>
        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>
