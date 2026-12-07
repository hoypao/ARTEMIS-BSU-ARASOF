<section id="spartanChatPanel" class="spartan-panel <?= !empty($spartanStatic) ? '' : 'hidden' ?>" role="<?= !empty($spartanStatic) ? 'region' : 'dialog' ?>" aria-label="Ask Spartan assistant">
  <header class="spartan-chat-header">
    <div class="spartan-chat-identity"><span class="spartan-pet-header" aria-hidden="true">@include('partials.spartan_mascot')</span><div><h2>Ask Spartan</h2><p><span aria-hidden="true"></span>OCA student guide</p></div></div>
    <div class="spartan-chat-tools"><button type="button" class="spartan-reset" aria-label="Start a new chat" title="Start a new chat"><i data-lucide="rotate-ccw" aria-hidden="true"></i></button><?php if (empty($spartanStatic)): ?><button type="button" class="spartan-close" aria-label="Close Ask Spartan"><i data-lucide="x" aria-hidden="true"></i></button><?php endif; ?></div>
  </header>
  <div class="spartan-messages" role="log" aria-live="polite" aria-relevant="additions" aria-label="Conversation" tabindex="0">
    <div class="spartan-typing hidden" role="status"><span></span><span></span><span></span><span class="sr-only">Looking up OCA guidance...</span></div><div class="spartan-end"></div>
  </div>
  <div class="spartan-topics" aria-label="Suggested questions">
    <?php foreach (['How do I apply?','Stipend requirements','PATHFit exemption','First-year benefits','What is BANTOG?','Track my application'] as $question): ?><button type="button" class="spartan-suggestion"><?= e($question) ?></button><?php endforeach; ?>
  </div>
  <form class="spartan-composer"><label for="spartanChatInput" class="sr-only">Your question</label><input id="spartanChatInput" class="spartan-input" type="text" placeholder="Ask in English or Filipino..." maxlength="2000" autocomplete="off"><button class="spartan-send" type="submit" disabled aria-label="Send message"><i data-lucide="arrow-up" aria-hidden="true"></i></button></form>
  <p class="spartan-chat-note">Guidance only. Authorized personnel confirm official decisions.</p>
</section>
