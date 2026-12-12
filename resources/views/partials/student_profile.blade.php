<div class="student-profile-layout">
<section class="student-profile-header student-brand-identity">
  <img class="student-welcome-seal" src="<?= e(APP_URL) ?>/assets/images/bsulogo.jpg" alt="" aria-hidden="true">
  <div class="student-profile-identity">
    <div class="student-profile-photo"><?php if ($profilePhotoUrl): ?><img src="<?= e($profilePhotoUrl) ?>" alt="<?= e($fullName) ?>"><?php else: ?><span><?= e($initials) ?></span><?php endif; ?></div>
    <div><small>MY PROFILE</small><h2><?= e($fullName) ?></h2><p><?= e($user['course'] ?? '') ?> &middot; <?= e($user['id_number'] ?? '') ?></p><span class="student-status-pill {{ $hasActiveRpagMembership ? 'is-verified' : '' }}">{{ $studentRoleLabel }}</span></div>
  </div>
  <form method="POST" action="<?= e(APP_URL) ?>/profile/photo" enctype="multipart/form-data" id="photoUploadForm">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="file" id="photoUploadInput" name="photo" accept="image/jpeg,image/png,image/webp" class="hidden">
    <button type="button" id="changeStudentPhoto" class="student-secondary-action"><i data-lucide="camera"></i> Change photo</button>
  </form>
</section>

<section class="student-surface-card student-profile-information">
  <header><div><small>ACCOUNT DETAILS</small><h3>Personal information</h3></div><span class="student-order-caption"><i data-lucide="lock-keyhole"></i> Read only</span></header>
  <dl class="student-profile-details">
    <?php foreach ([['Full name', $fullName], ['Student ID', $user['id_number'] ?? 'Not recorded'], ['Course & year', $user['course'] ?? 'Not recorded'], ['Email', $user['email'] ?? 'Not recorded'], ['Contact number', $user['contact_number'] ?? 'Not recorded'], ['GWA on profile', $profile && $profile['gwa'] !== null ? $profile['gwa'] : 'Not recorded']] as [$label, $value]): ?>
      <div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div>
    <?php endforeach; ?>
    @php($srCodeExpiry = \App\Support\StudentSrCode::expiryYear($user['id_number'] ?? null))
    @if ($srCodeExpiry !== null)
      <div>
        <dt>SR code validity</dt>
        <dd>{{ $srCodeExpiry <= now()->year ? 'Expired in' : 'Expires in' }} {{ $srCodeExpiry }}</dd>
      </div>
    @endif
  </dl>
  <footer>
    <p>Verified academic standing is in Support.</p>
    <button type="button" data-tab-link="rpag" class="student-text-action">View membership <i data-lucide="arrow-up-right"></i></button>
  </footer>
</section>

</div>
