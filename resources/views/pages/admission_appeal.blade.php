<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?> &middot; <?= e(APP_NAME) ?></title>
<link rel="manifest" href="<?= APP_URL ?>/manifest.json">
<link rel="apple-touch-icon" href="<?= APP_URL ?>/assets/images/bsulogo.jpg">
<meta name="theme-color" content="#B11226">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/tailwind.css">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/modern.css?v=<?= filemtime(public_path('assets/css/modern.css')) ?>">
<link rel="stylesheet" href="{{ asset('assets/css/admission-appeal.css') }}?v={{ filemtime(public_path('assets/css/admission-appeal.css')) }}">
<script src="<?= APP_URL ?>/assets/js/lucide.js"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="appeal-page">

<div id="scrollProgressBar" aria-hidden="true"></div>
<header class="appeal-header">
  <nav class="appeal-header-inner" aria-label="Admission appeal navigation">
    <a href="{{ route('home') }}" class="appeal-back-link" aria-label="Back to ARTEMIS home"><i data-lucide="chevron-left" aria-hidden="true"></i><span>Back</span></a>
    <span class="appeal-nav-divider" aria-hidden="true"></span>
    <a href="{{ route('home') }}" class="appeal-brand" aria-label="ARTEMIS home">
      <img class="appeal-brand-logo" src="{{ asset('assets/images/bsulogo.jpg') }}" width="52" height="52" alt="">
      <span class="appeal-brand-copy"><strong>ARTEMIS</strong><small>Admission Appeal</small></span>
    </a>
    <a href="{{ $portalUrl }}" class="appeal-portal-link"><i data-lucide="log-in" aria-hidden="true"></i><span>{{ $user ? 'Go to Dashboard' : 'Login to Portal' }}</span></a>
  </nav>
</header>

<main class="appeal-content">
  <section class="appeal-hero" aria-labelledby="appealPageTitle">
    <div class="appeal-hero-icon" aria-hidden="true"><i data-lucide="user-round-plus"></i></div>
    <h1 id="appealPageTitle">Prospective Student Admission Appeal</h1>
    @unless ($success)
      <p class="appeal-intro">For prospective students only. Apply if you have arts achievements and missed the admission cutoff. No ARTEMIS account needed.</p>
    @endunless
  </section>

  <?php if ($success): ?>
    <section class="appeal-feedback appeal-success" aria-live="polite">
      <div class="appeal-feedback-icon" aria-hidden="true"><i data-lucide="check-circle-2"></i></div>
      <h2>Appeal submitted</h2>
      <p>OCA will review your evidence, decide your appeal, and send the result by email. You can also check your result using your appeal reference below.</p>
      <?php if ($referenceId): ?>
        <div class="appeal-reference">
          <span>Appeal reference</span>
          <strong><?= e($referenceId) ?></strong>
        </div>
        <p class="appeal-reference-note">Save this reference and use it with your email to check your status.</p>
        <a class="appeal-submit-button" href="{{ route('track') }}">Track your appeal</a>
      <?php endif; ?>
    </section>
  <?php else: ?>

    <?php if ($error): ?>
      <div class="appeal-alert" role="alert">
        <i data-lucide="circle-alert" aria-hidden="true"></i>
        <div><strong>We could not submit the appeal.</strong><span><?= e($error) ?></span></div>
      </div>
    <?php endif; ?>

    <form method="POST" action="<?= e(APP_URL) ?>/appeal/apply" enctype="multipart/form-data" class="appeal-form-card" aria-label="Prospective student admission appeal form">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

      <section class="appeal-form-section">
        <div class="appeal-section-heading"><span class="appeal-step" aria-hidden="true">01</span><span class="appeal-section-icon"><i data-lucide="contact" aria-hidden="true"></i></span><h2>Applicant information</h2></div>
        <div class="appeal-form-grid">
          <div class="appeal-field">
            <label for="full_name">Full name <span aria-hidden="true">*</span></label>
            <div class="appeal-control"><i data-lucide="user-round" aria-hidden="true"></i><input id="full_name" name="full_name" value="<?= e($_POST['full_name'] ?? '') ?>" autocomplete="name" required></div>
          </div>
          <div class="appeal-field">
            <label for="email">Email address <span aria-hidden="true">*</span></label>
            <div class="appeal-control"><i data-lucide="mail" aria-hidden="true"></i><input type="email" id="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" autocomplete="email" required placeholder="name@example.com"></div>
          </div>
          <div class="appeal-field">
            <label for="contact_number">Contact number <em>Optional</em></label>
            <div class="appeal-control"><i data-lucide="phone" aria-hidden="true"></i><input id="contact_number" name="contact_number" value="<?= e($_POST['contact_number'] ?? '') ?>" autocomplete="tel" inputmode="tel"></div>
          </div>
          <div class="appeal-field">
            <label for="secondary_school">Secondary school <span aria-hidden="true">*</span></label>
            <div class="appeal-control"><i data-lucide="school" aria-hidden="true"></i><input id="secondary_school" name="secondary_school" value="<?= e($_POST['secondary_school'] ?? '') ?>" autocomplete="organization" required></div>
          </div>
        </div>
      </section>

      <section class="appeal-form-section">
        <div class="appeal-section-heading"><span class="appeal-step" aria-hidden="true">02</span><span class="appeal-section-icon"><i data-lucide="award" aria-hidden="true"></i></span><h2>Culture and arts profile</h2></div>
        <div class="appeal-form-stack">
          <div class="appeal-field">
            <label for="achievements_summary">Arts achievements <span aria-hidden="true">*</span></label>
            <textarea id="achievements_summary" name="achievements_summary" rows="3" required placeholder="List your competitions, awards, or arts group memberships."><?= e($_POST['achievements_summary'] ?? '') ?></textarea>
          </div>
          <div class="appeal-form-grid">
            <div class="appeal-field">
              <label for="discipline">Arts discipline <span aria-hidden="true">*</span></label>
                <select id="discipline" name="discipline" required>
                  <option value="" disabled <?= empty($_POST['discipline']) ? 'selected' : '' ?>>Select a discipline</option>
                  <?php foreach (ARTEMIS_APPEAL_DISCIPLINES as $d): ?>
                    <option value="<?= e($d) ?>" <?= (($_POST['discipline'] ?? '') === $d) ? 'selected' : '' ?>><?= e($d) ?></option>
                  <?php endforeach; ?>
                </select>
            </div>
            <div class="appeal-field">
              <label for="academic_standing_note">Academic standing <em>Optional</em></label>
              <textarea id="academic_standing_note" name="academic_standing_note" rows="2" placeholder="General average or class rank"><?= e($_POST['academic_standing_note'] ?? '') ?></textarea>
            </div>
          </div>
        </div>
      </section>

      <section class="appeal-form-section">
        <div class="appeal-section-heading"><span class="appeal-step" aria-hidden="true">03</span><span class="appeal-section-icon"><i data-lucide="files" aria-hidden="true"></i></span><h2>Required documents</h2></div>
        <div class="appeal-upload-grid">
          <label for="certificates" id="certificates-btn" class="appeal-upload-card">
            <span class="appeal-upload-icon"><i data-lucide="trophy" aria-hidden="true"></i></span>
            <strong>Certificates and awards</strong>
            <span class="appeal-upload-action"><i data-lucide="upload" aria-hidden="true"></i><span id="certificates-name">Choose a file</span></span>
          </label>
          <input type="file" id="certificates" name="certificates" accept=".pdf,.jpg,.jpeg,.png" required class="appeal-file-input" aria-describedby="appealFileRules">

          <label for="recommendation_letter" id="recommendation_letter-btn" class="appeal-upload-card">
            <span class="appeal-upload-icon"><i data-lucide="badge-check" aria-hidden="true"></i></span>
            <strong>Trainer recommendation letter</strong>
            <span class="appeal-upload-action"><i data-lucide="upload" aria-hidden="true"></i><span id="recommendation_letter-name">Choose a file</span></span>
          </label>
          <input type="file" id="recommendation_letter" name="recommendation_letter" accept=".pdf,.jpg,.jpeg,.png" required class="appeal-file-input" aria-describedby="appealFileRules">

          <label for="school_statement" id="school_statement-btn" class="appeal-upload-card">
            <span class="appeal-upload-icon"><i data-lucide="landmark" aria-hidden="true"></i></span>
            <strong>School arts department statement</strong>
            <span class="appeal-upload-action"><i data-lucide="upload" aria-hidden="true"></i><span id="school_statement-name">Choose a file</span></span>
          </label>
          <input type="file" id="school_statement" name="school_statement" accept=".pdf,.jpg,.jpeg,.png" required class="appeal-file-input" aria-describedby="appealFileRules">
        </div>
        <p id="appealFileRules" class="appeal-upload-note"><i data-lucide="info" aria-hidden="true"></i> PDF, JPG, or PNG. Maximum 10 MB per file.</p>
      </section>

      <div class="appeal-submit-bar">
        <small class="appeal-policy-ref">Art. IV, Sec. 11 · BOR Resolution No. 44, s. 2024</small>
        <button type="submit" class="appeal-submit-button">
          <span>Submit appeal</span><i data-lucide="arrow-right" aria-hidden="true"></i>
        </button>
      </div>
    </form>
  <?php endif; ?>
</main>

<footer class="appeal-footer">
  <span>&copy; <?= date('Y') ?> Batangas State University ARASOF-Nasugbu</span>
  <span>Office of Culture and Arts</span>
</footer>

<script>
lucide.createIcons();
const appealScrollProgress = document.getElementById('scrollProgressBar');
function updateAppealScrollProgress() {
  const distance = document.documentElement.scrollHeight - window.innerHeight;
  appealScrollProgress.style.width = distance > 0 ? Math.min(100, Math.max(0, window.scrollY / distance * 100)) + '%' : '0%';
}
window.addEventListener('scroll', updateAppealScrollProgress, {passive: true});
window.addEventListener('resize', updateAppealScrollProgress);
['certificates', 'recommendation_letter', 'school_statement'].forEach(function (id) {
  var input = document.getElementById(id);
  var nameEl = document.getElementById(id + '-name');
  var card = document.getElementById(id + '-btn');
  if (!input || !nameEl || !card) return;
  input.addEventListener('change', function () {
    var file = input.files && input.files[0];
    nameEl.textContent = file ? file.name : 'Choose a file';
    card.classList.toggle('has-file', Boolean(file));
    card.title = file ? file.name : '';
  });
});
</script>
</body>
</html>
