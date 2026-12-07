<?php
  $roleProfileId = preg_replace('/[^a-z0-9_-]/i', '', (string)($profileId ?? 'account')) ?: 'account';
  $roleProfileName = trim((string)($profileName ?? '')) ?: 'ARTEMIS User';
  $roleProfileEmail = trim((string)($profileEmail ?? ''));
  $roleProfileRole = trim((string)($profileRole ?? 'Authorized User'));
  $roleProfileShowRole = $roleProfileRole !== '' && strcasecmp($roleProfileName, $roleProfileRole) !== 0;
  $roleProfileInitials = trim((string)($profileInitials ?? ''));
  $roleProfilePhotoUrl = trim((string)($profilePhotoUrl ?? ''));
  if ($roleProfileInitials === '') {
      $roleProfileParts = preg_split('/\s+/', $roleProfileName) ?: [];
      $roleProfileInitials = strtoupper(substr((string)($roleProfileParts[0] ?? 'A'), 0, 1) . substr((string)($roleProfileParts[count($roleProfileParts) - 1] ?? 'U'), 0, 1));
  }
?>
<div class="role-profile-control" data-role-profile>
  <button type="button" class="role-profile-trigger" data-role-profile-trigger aria-haspopup="menu" aria-label="Open account menu for <?= e($roleProfileName) ?>" aria-expanded="false" aria-controls="<?= e($roleProfileId) ?>RoleProfileMenu">
    <span class="role-profile-avatar" aria-hidden="true"><?php if ($roleProfilePhotoUrl !== ''): ?><img src="<?= e($roleProfilePhotoUrl) ?>" alt=""><?php else: ?><?= e($roleProfileInitials) ?><?php endif; ?></span>
    <span class="role-profile-trigger-copy">
      <strong>{{ $roleProfileName }}</strong>
      @if ($roleProfileShowRole)<small>{{ $roleProfileRole }}</small>@endif
    </span>
    <i data-lucide="chevron-down" class="role-profile-chevron"></i>
  </button>
  <div id="<?= e($roleProfileId) ?>RoleProfileMenu" class="role-profile-menu hidden" data-role-profile-menu role="menu" aria-label="<?= e($roleProfileRole) ?> account menu">
    <div class="role-profile-menu-head">
      <span class="role-profile-avatar is-large" aria-hidden="true"><?php if ($roleProfilePhotoUrl !== ''): ?><img src="<?= e($roleProfilePhotoUrl) ?>" alt=""><?php else: ?><?= e($roleProfileInitials) ?><?php endif; ?></span>
      <div>
        <strong>{{ $roleProfileName }}</strong>
        @if ($roleProfileEmail !== '')<span>{{ $roleProfileEmail }}</span>@endif
        @if ($roleProfileShowRole)<small>{{ $roleProfileRole }}</small>@endif
      </div>
    </div>
    <?php if ($profileShowHome ?? false): ?>
    <a href="<?= e(APP_URL) ?>" class="role-profile-signout role-profile-home" role="menuitem"><i data-lucide="house"></i><span><strong>Home</strong><small>Visit ARTEMIS</small></span><i data-lucide="chevron-right"></i></a>
    <?php endif; ?>
    <a href="<?= e(APP_URL) ?>/logout" class="role-profile-signout" data-role-profile-signout role="menuitem"><i data-lucide="log-out"></i><span><strong>Sign out</strong><small>End this secure session</small></span><i data-lucide="chevron-right"></i></a>
  </div>
</div>
