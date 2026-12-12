<div class="about-gallery" data-about-gallery aria-label="ARTEMIS photo gallery" aria-roledescription="carousel">
  <div class="about-gallery-viewport">
    <button type="button" class="about-gallery-image-button" data-gallery-next aria-label="View next photo" <?= count($aboutGalleryPhotos) < 2 ? 'disabled' : '' ?>>
      @foreach ($aboutGalleryPhotos as $index => $photo)
        <img class="about-gallery-photo {{ $index === 0 ? 'is-active' : '' }}"
          src="{{ $photo['url'] ?? $landingGallery->url($photo) }}" alt="{{ $photo['alt'] ?? $photo['caption'] }}" loading="lazy"
          aria-hidden="{{ $index === 0 ? 'false' : 'true' }}">
      @endforeach
    </button>
    <span class="about-gallery-count" data-gallery-count>1 / <?= count($aboutGalleryPhotos) ?></span>
  </div>
  <div class="about-gallery-footer">
    <div class="about-gallery-caption">
      @foreach ($aboutGalleryPhotos as $index => $photo)
        <div class="about-gallery-caption-panel" data-gallery-caption aria-hidden="{{ $index === 0 ? 'false' : 'true' }}">
          <p>{{ $photo['caption'] }}</p>
          @if (!empty($photo['source_url']))
            <a href="{{ $photo['source_url'] }}" target="_blank" rel="noopener noreferrer">{{ $photo['source_label'] }}</a>
          @endif
        </div>
      @endforeach
    </div>
    <div class="about-gallery-tools">
      <div class="about-gallery-dots" aria-label="Choose photo"><?php foreach ($aboutGalleryPhotos as $index => $photo): ?><button type="button" data-gallery-dot="<?= $index ?>" aria-label="Photo <?= $index + 1 ?>" aria-current="<?= $index === 0 ? 'true' : 'false' ?>"></button><?php endforeach; ?></div>
      <?php if (count($aboutGalleryPhotos) > 1): ?><div class="about-gallery-arrows"><button type="button" data-gallery-prev aria-label="Previous photo"><i data-lucide="chevron-left" aria-hidden="true"></i></button><button type="button" data-gallery-next aria-label="Next photo"><i data-lucide="chevron-right" aria-hidden="true"></i></button></div><?php endif; ?>
    </div>
  </div>
  <span class="sr-only" data-gallery-announcement aria-live="polite"></span>
  <?php if (($sessionUser['role'] ?? '') === 'admin'): ?><a class="about-gallery-manage" href="{{ route('admin.dashboard', ['section' => 'settings', 'focus' => 'gallery']) }}"><i data-lucide="images" aria-hidden="true"></i>Manage photos</a><?php endif; ?>
</div>
