<?php
$loginShortcuts = [
    ['label' => "OCA Admin", 'icon' => "shield-check", 'email' => "admin@batstate-u.edu.ph", 'password' => "admin123"],
    ['label' => "Student", 'icon' => "graduation-cap", 'email' => "23-75900@g.batstate-u.edu.ph", 'password' => "student123"],
    ['label' => "Trainer", 'icon' => "users-round", 'email' => "trainer@batstate-u.edu.ph", 'password' => "trainer123"],
];
?>

<details id="demoBox" class="login-demo-panel">
  <summary><span>Demo accounts</span><i data-lucide="chevron-down" aria-hidden="true"></i></summary>
  <div class="demo-account-grid">
    <?php foreach ($loginShortcuts as $shortcut): ?>
      <button type="button" class="demo-fill-btn"
        data-demo-email="<?= e($shortcut['email']) ?>"
        data-demo-password="<?= e($shortcut['password']) ?>" aria-pressed="false">
        <i data-lucide="<?= e($shortcut['icon']) ?>" aria-hidden="true"></i>
        <span><?= e($shortcut['label']) ?></span>
      </button>
    <?php endforeach; ?>
  </div>
</details>
