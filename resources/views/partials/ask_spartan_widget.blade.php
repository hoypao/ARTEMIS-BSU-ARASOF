<!-- Source-based OCA guide. Shared panel also powers /ask-spartan. -->
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/spartan.css?v=<?= filemtime(public_path('assets/css/spartan.css')) ?>">
<div class="ask-spartan-root" data-csrf="<?= e(csrf_token()) ?>">
  <button type="button" class="spartan-fab spartan-pet-launcher" aria-label="Open Ask Spartan chat" aria-expanded="false" aria-controls="spartanChatPanel"><span class="spartan-pet-figure">@include('partials.spartan_mascot')</span><span class="spartan-pet-label"><span aria-hidden="true"></span>Ask Spartan</span></button>
  <div class="spartan-backdrop hidden" aria-hidden="true"></div>
  @include('partials.spartan_chat_panel', ['spartanStatic' => false])
</div>
<script src="<?= APP_URL ?>/assets/js/ask-spartan.js?v=<?= filemtime(public_path('assets/js/ask-spartan.js')) ?>"></script>
