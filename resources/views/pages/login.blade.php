<!DOCTYPE html>
<html lang="en" class="login-document">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?> &middot; <?= e(APP_NAME) ?></title>
<link rel="manifest" href="<?= APP_URL ?>/manifest.json">
<link rel="apple-touch-icon" href="<?= APP_URL ?>/assets/images/bsulogo.jpg">
<meta name="theme-color" content="#B11226">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/tailwind.css">
<script src="<?= APP_URL ?>/assets/js/lucide.js"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/modern.css">
<?php if (recaptcha_enabled()): ?>
<script src="https://www.google.com/recaptcha/api.js" async defer></script>
<?php endif; ?>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/login-polish.css?v=<?= filemtime(public_path('assets/css/login-polish.css')) ?>">
</head>

<body class="login-page">
@include('partials.loading_screen')

<div class="login-viewport">
  <aside class="login-brand-pane">
    <img src="<?= APP_URL ?>/assets/images/familypic.jpg" alt="BatStateU performers and staff at the investiture ceremony" class="login-brand-image" loading="lazy">
    <div class="login-brand-content">
      <div class="login-brand-mark">
        <img src="<?= APP_URL ?>/assets/images/bsulogo.jpg" alt="" width="48" height="48">
        <div><strong>ARTEMIS</strong><span>Culture &amp; Arts Office</span></div>
      </div>
      <div class="login-brand-copy">
        <p class="login-campus-name">BatStateU ARASOF-Nasugbu</p>
        <p class="login-brand-title">Office of<br>Culture and Arts <span>Online Portal</span></p>
        <p class="login-brand-description">Apply for OCA services, follow your requests, and read official updates.</p>
      </div>
      <ul class="login-brand-features" aria-label="Portal features">
        <li><i data-lucide="files" aria-hidden="true"></i><div><strong>Apply Online</strong><span>Submit forms and requirements</span></div></li>
        <li><i data-lucide="route" aria-hidden="true"></i><div><strong>Track Status</strong><span>Follow each review stage</span></div></li>
        <li><i data-lucide="bell-ring" aria-hidden="true"></i><div><strong>Get Updates</strong><span>Read official notices</span></div></li>
      </ul>
    </div>
  </aside>

  <main class="login-auth-pane">
      <div class="login-shell-card">

        <a href="<?= e(APP_URL) ?>" class="login-back-link">
          <i data-lucide="arrow-left" class="w-4 h-4" aria-hidden="true"></i> Back to home
        </a>

        <div class="login-brand-mark login-mobile-brand">
          <img src="<?= APP_URL ?>/assets/images/bsulogo.jpg" alt="" width="40" height="40">
          <div><strong>ARTEMIS</strong><span>Culture &amp; Arts Office</span></div>
        </div>

        <div class="login-form-heading">
          <h1>Sign in to ARTEMIS</h1>
          <p>Use the email registered with OCA.</p>
        </div>

        <?php if ($success): ?>
          <div class="mb-5 rounded-xl p-4 border flex items-center gap-2" role="status" style="background:#F0FDF4; border-color:#BBE8CB;">
            <i data-lucide="check-circle" class="w-4 h-4 flex-shrink-0" style="color:#22C55E;"></i>
            <p class="text-xs font-medium" style="color:#15803D;"><?= e($success) ?></p>
          </div>
        <?php endif; ?>

        <?php if ($error): ?>
          <div class="mb-5 rounded-xl p-4 border flex items-start gap-2" role="alert" style="background:#FEF2F2; border-color:#F2C8CE;">
            <i data-lucide="circle-alert" class="w-4 h-4 flex-shrink-0 mt-0.5" style="color:#B11226;"></i><p class="text-xs font-medium leading-relaxed" style="color:#B11226;"><?= e($error) ?></p>
          </div>
        <?php endif; ?>




        <form method="POST" action="<?= e(APP_URL) ?>/login{{ request()->query('section') === 'auditions' ? '?section=auditions' : '' }}" id="loginForm" class="flex flex-col gap-4" novalidate>
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <div>
            <label for="email" class="mb-1.5 block">Email address</label>
            <div class="login-field-control">
              <input type="email" id="email" name="email" value="<?= e($oldEmail) ?>" placeholder="23-75900@g.batstate-u.edu.ph"
                class="login-input modern-input w-full focus:outline-none transition-colors" required autocomplete="username" inputmode="email" spellcheck="false">
            </div>
          </div>

          <div>
            <label for="password" class="mb-1.5 block">Password</label>
            <div class="login-field-control">
              <input type="password" id="password" name="password" placeholder="Enter your password"
                class="login-input modern-input w-full focus:outline-none transition-colors" required autocomplete="current-password">
              <button type="button" id="togglePasswordBtn" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600" aria-label="Show password" aria-pressed="false">
                <i data-lucide="eye" class="w-4 h-4"></i>
              </button>
            </div>
            <div id="capsLockWarning" class="login-caps-warning" aria-live="polite"><i data-lucide="circle-alert"></i><span>Caps Lock is on</span></div>
          </div>

          <div class="login-form-options">
            <label>
              <input type="checkbox" name="remember" value="1" <?= $rememberChecked ? 'checked' : '' ?> class="w-3.5 h-3.5 rounded accent-red-700">
              <span>Remember my email</span>
            </label>
            <button type="button" id="forgotBtn">Forgot password?</button>
          </div>

          <?php if (recaptcha_enabled()): ?>
            <div class="g-recaptcha" data-sitekey="<?= e(RECAPTCHA_SITE_KEY) ?>"></div>
          <?php endif; ?>

          <button type="submit" id="submitBtn"
            class="login-primary-button modern-btn w-full py-3.5 text-sm font-semibold text-white mt-1 flex items-center justify-center gap-2 transition-all">
            <span id="submitLabel">Sign in</span>
            <i data-lucide="arrow-right" class="w-4 h-4" id="submitIcon" aria-hidden="true"></i>
          </button>
        </form>

        <nav class="login-public-links" aria-label="Application services">
          <a href="<?= e(APP_URL) ?>/track">Track application <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
          <a href="<?= e(APP_URL) ?>/appeal/apply">Prospective appeal <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
        </nav>
        <div class="login-help-row"><button type="button" id="applyInfoBtn">View application options</button></div>

        @if (app()->environment(['local', 'testing']))
          @include('partials.login_account_shortcuts')
        @endif
      </div>
  </main>
</div>

<!-- FORGOT PASSWORD MODAL -->
<div id="forgotModal" class="fixed inset-0 z-50 hidden items-end sm:items-center justify-center sm:p-4 bg-black/50 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="forgotTitle">
  <div class="login-modal-panel">
    <div class="sm:hidden flex justify-center pt-3 pb-1">
      <div class="w-10 h-1 bg-gray-200 rounded-full"></div>
    </div>
    <header class="login-modal-head">
      <div><span><i data-lucide="key-round"></i></span><div>
        <h3 id="forgotTitle">Reset your password</h3>
        <p>Request a secure, single-use reset link.</p>
      </div></div>
      <button type="button" class="modal-close-btn login-modal-close" data-target="forgotModal" aria-label="Close reset password dialog">
        <i data-lucide="x"></i>
      </button>
    </header>
    <div class="p-5 sm:p-6 flex flex-col gap-4" style="padding-bottom: calc(env(safe-area-inset-bottom) + 1.5rem);">
      <div id="forgotFormState" class="flex flex-col gap-4">
        <div class="rounded-xl p-3 flex items-start gap-2" style="background:#F5F8FA;color:#67717f;">
          <i data-lucide="shield-check" class="w-4 h-4 flex-shrink-0 mt-0.5" style="color:#36805f;"></i><p class="text-[11px] leading-relaxed">For account security, ARTEMIS shows the same result whether or not an email is registered.</p>
        </div>
        <div>
          <label for="forgotEmail" class="text-xs font-medium text-gray-600 block mb-1.5">Registered email address</label>
          <div class="login-field-control">
            <input type="email" id="forgotEmail" placeholder="yourname@batstate-u.edu.ph" required autocomplete="email" inputmode="email"
              class="login-input modern-input w-full focus:outline-none transition-colors">
          </div>
          <p id="forgotEmailError" class="hidden mt-1.5 text-[11px]" style="color:#B11226;">Enter a valid email address.</p>
        </div>
        <button type="button" id="sendResetBtn" disabled class="login-primary-button modern-btn w-full py-3 text-sm font-semibold text-white disabled:opacity-40 transition-opacity">Send reset link</button>
      </div>
      <div id="forgotSentState" class="hidden text-center py-3" role="status" aria-live="polite">
        <div class="w-14 h-14 rounded-full flex items-center justify-center mx-auto mb-3" style="background:#DCFCE7;">
          <i data-lucide="mail-check" class="w-7 h-7" style="color:#15803D;"></i>
        </div>
        <div class="font-semibold text-sm mb-1" style="color:#1a1a2e;">Request received</div>
        <div id="forgotSentMessage" class="text-xs text-gray-500 leading-relaxed">If <strong id="forgotSentEmail"></strong> is registered, a reset link will be sent.</div>
      </div>
      <button type="button" class="modal-close-btn text-xs text-gray-400 text-center hover:text-gray-600 transition-colors" data-target="forgotModal" id="forgotCancelBtn">Cancel</button>
    </div>
  </div>
</div>

<!-- APPLY NOW INFO MODAL -->
<div id="applyModal" class="fixed inset-0 z-50 hidden items-end sm:items-center justify-center sm:p-4 bg-black/50 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="applyTitle">
  <div class="login-modal-panel">
    <div class="sm:hidden flex justify-center pt-3 pb-1">
      <div class="w-10 h-1 bg-gray-200 rounded-full"></div>
    </div>
    <header class="login-modal-head">
      <div><span><i data-lucide="route"></i></span><div>
        <h3 id="applyTitle">Choose the correct application path</h3>
        <p>Use the option that matches your current status.</p>
      </div></div>
      <button type="button" class="modal-close-btn login-modal-close" data-target="applyModal" aria-label="Close application options dialog">
        <i data-lucide="x"></i>
      </button>
    </header>
    <div class="p-5 sm:p-6 flex flex-col gap-3" style="padding-bottom: calc(env(safe-area-inset-bottom) + 1.5rem);">
      <div class="login-application-option"><span><i data-lucide="graduation-cap"></i></span><div><strong>Current BatStateU student</strong><p>Sign in with the account registered by OCA, then select New application from your dashboard.</p></div><button type="button" class="modal-close-btn" data-target="applyModal">Continue to sign in</button></div>
      <div class="login-application-option"><span><i data-lucide="user-plus"></i></span><div><strong>Prospective student</strong><p>Use the public Cultural and Artistic Excellence admission appeal form. No ARTEMIS account is required.</p></div><a href="<?= e(APP_URL) ?>/appeal/apply">Open appeal form <i data-lucide="arrow-up-right"></i></a></div>
      <div class="login-application-option"><span><i data-lucide="scan-search"></i></span><div><strong>Already submitted?</strong><p>Track a student application or prospective appeal using its reference and matching identity.</p></div><a href="<?= e(APP_URL) ?>/track">Open tracker <i data-lucide="arrow-up-right"></i></a></div>
    </div>
  </div>
</div>

<script>
var APP_URL = <?= json_encode(APP_URL) ?>;
lucide.createIcons();

var loginForm = document.getElementById('loginForm');
var emailInput = document.getElementById('email');
var passwordInput = document.getElementById('password');
var submitBtn = document.getElementById('submitBtn');
var lastModalTrigger = null;

// Demo credential quick-fill
var demoAccounts = document.getElementById('demoBox');
var demoOptions = demoAccounts ? demoAccounts.querySelectorAll('.demo-fill-btn') : [];
demoOptions.forEach(function (btn) {
  btn.addEventListener('click', function () {
    demoOptions.forEach(function (item) {
      item.classList.remove('is-selected');
      item.setAttribute('aria-pressed', 'false');
    });
    btn.classList.add('is-selected');
    btn.setAttribute('aria-pressed', 'true');
    emailInput.value = btn.dataset.demoEmail;
    passwordInput.value = btn.dataset.demoPassword;
    emailInput.dispatchEvent(new Event('input', { bubbles: true }));
    passwordInput.dispatchEvent(new Event('input', { bubbles: true }));
    demoAccounts.open = false;
    submitBtn.focus();
  });
});
if (demoAccounts) {
  document.addEventListener('click', function (event) {
    if (demoAccounts.open && !demoAccounts.contains(event.target)) demoAccounts.open = false;
  });
  demoAccounts.addEventListener('focusout', function (event) {
    if (event.relatedTarget && !demoAccounts.contains(event.relatedTarget)) demoAccounts.open = false;
  });
}

// Password visibility toggle
var togglePasswordBtn = document.getElementById('togglePasswordBtn');
togglePasswordBtn.addEventListener('click', function () {
  var showing = passwordInput.type === 'text';
  passwordInput.type = showing ? 'password' : 'text';
  togglePasswordBtn.innerHTML = '<i data-lucide="' + (showing ? 'eye' : 'eye-off') + '" class="w-4 h-4"></i>';
  togglePasswordBtn.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
  togglePasswordBtn.setAttribute('aria-pressed', showing ? 'false' : 'true');
  lucide.createIcons();
});

// Warn before a Caps Lock typing mistake.
var capsLockWarning = document.getElementById('capsLockWarning');
function syncCapsLock(event) {
  var enabled = typeof event.getModifierState === 'function' && event.getModifierState('CapsLock');
  capsLockWarning.classList.toggle('is-visible', enabled);
}
passwordInput.addEventListener('keydown', syncCapsLock);
passwordInput.addEventListener('keyup', syncCapsLock);
passwordInput.addEventListener('blur', function () { capsLockWarning.classList.remove('is-visible'); });


// Loading state on submit (real POST navigates away on success)
loginForm.addEventListener('submit', function (event) {
  emailInput.value = emailInput.value.trim();
  if (!loginForm.checkValidity()) {
    event.preventDefault();
    loginForm.reportValidity();
    return;
  }
  submitBtn.setAttribute('disabled', 'disabled');
  submitBtn.setAttribute('aria-busy', 'true');
  document.getElementById('submitLabel').textContent = 'Signing in...';
  document.getElementById('submitIcon').outerHTML = '<div class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full spin" aria-hidden="true"></div>';
});

// Modal open/close helpers
function openModal(id, trigger, focusSelector) {
  var modal = document.getElementById(id);
  lastModalTrigger = trigger || document.activeElement;
  modal.classList.remove('hidden');
  modal.classList.add('flex');
  document.body.style.overflow = 'hidden';
  window.requestAnimationFrame(function () {
    var target = focusSelector ? modal.querySelector(focusSelector) : modal.querySelector('button, a, input');
    if (target) target.focus();
  });
}
function closeModal(id) {
  var modal = document.getElementById(id);
  modal.classList.add('hidden');
  modal.classList.remove('flex');
  if (!document.querySelector('#forgotModal.flex, #applyModal.flex')) document.body.style.overflow = '';
  if (lastModalTrigger) lastModalTrigger.focus();
}
document.querySelectorAll('.modal-close-btn').forEach(function (btn) {
  btn.addEventListener('click', function () { closeModal(btn.dataset.target); });
});
document.getElementById('forgotModal').addEventListener('click', function (e) {
  if (e.target === this) closeModal('forgotModal');
});
document.getElementById('applyModal').addEventListener('click', function (e) {
  if (e.target === this) closeModal('applyModal');
});
document.addEventListener('keydown', function (event) {
  if (event.key !== 'Escape') return;
  if (demoAccounts && demoAccounts.open) {
    demoAccounts.open = false;
    demoAccounts.querySelector('summary').focus();
  }
  ['forgotModal', 'applyModal'].forEach(function (id) {
    if (document.getElementById(id).classList.contains('flex')) closeModal(id);
  });
});

document.getElementById('forgotBtn').addEventListener('click', function () {
  var forgotEmail = document.getElementById('forgotEmail');
  forgotEmail.value = emailInput.value.trim();
  document.getElementById('forgotFormState').classList.remove('hidden');
  document.getElementById('forgotSentState').classList.add('hidden');
  document.getElementById('forgotCancelBtn').textContent = 'Cancel';
  document.getElementById('forgotEmailError').classList.add('hidden');
  syncForgotValidity();
  openModal('forgotModal', this, '#forgotEmail');
});
var forgotEmailInput = document.getElementById('forgotEmail');
var sendResetBtn = document.getElementById('sendResetBtn');
function syncForgotValidity() {
  var valid = forgotEmailInput.value.trim() !== '' && forgotEmailInput.checkValidity();
  sendResetBtn.disabled = !valid;
  if (valid) document.getElementById('forgotEmailError').classList.add('hidden');
}
forgotEmailInput.addEventListener('input', syncForgotValidity);
sendResetBtn.addEventListener('click', function () {
  var email = forgotEmailInput.value.trim();
  if (!forgotEmailInput.checkValidity() || email === '') {
    document.getElementById('forgotEmailError').classList.remove('hidden');
    forgotEmailInput.focus();
    return;
  }
  var btn = this;
  var originalLabel = btn.textContent;
  btn.disabled = true;
  btn.textContent = 'Sending securely...';
  var csrfToken = document.querySelector('#loginForm input[name="csrf_token"]').value;

  fetch(APP_URL + '/forgot-password', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    body: JSON.stringify({ csrf_token: csrfToken, email: email }),
  })
    .then(function (response) {
      return response.json().catch(function () { return {}; }).then(function (payload) {
        if (!response.ok) throw new Error(payload.message || 'Reset request failed');
        return payload;
      });
    })
    .then(function () {
      document.getElementById('forgotSentEmail').textContent = email;
      document.getElementById('forgotFormState').classList.add('hidden');
      document.getElementById('forgotSentState').classList.remove('hidden');
      document.getElementById('forgotCancelBtn').textContent = 'Close';
    })
    .catch(function () {
      btn.textContent = 'Unable to send - try again';
    })
    .finally(function () {
      btn.disabled = false;
      if (btn.textContent === 'Sending securely...') btn.textContent = originalLabel;
    });
});

document.getElementById('applyInfoBtn').addEventListener('click', function () { openModal('applyModal', this); });
</script>
<script src="<?= APP_URL ?>/assets/js/modern.js"></script>

</body>
</html>
