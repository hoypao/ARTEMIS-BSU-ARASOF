<?php $spartanLogoId = 'spartan-' . uniqid(); ?>
<svg class="spartan-mascot-art spartan-logo-emblem" viewBox="0 0 715 1024" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
  <defs>
    <clipPath id="<?= e($spartanLogoId) ?>-sword"><path d="M93 114L121 65L150 113V453L129 478L116 484H93Z"/></clipPath>
    <mask id="<?= e($spartanLogoId) ?>-body" maskUnits="userSpaceOnUse" x="0" y="0" width="715" height="1024">
      <rect width="715" height="1024" fill="white"/>
      <path d="M93 114L121 65L150 113V453L129 478L116 484H93Z" fill="black"/>
    </mask>
  </defs>
  <image href="<?= e(APP_URL) ?>/assets/images/batstateu-redspartan.png" width="715" height="1024" mask="url(#<?= e($spartanLogoId) ?>-body)"/>
  <g class="spartan-logo-sword"><g clip-path="url(#<?= e($spartanLogoId) ?>-sword)"><image href="<?= e(APP_URL) ?>/assets/images/batstateu-redspartan.png" width="715" height="1024"/></g></g>
</svg>
