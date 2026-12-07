(function () {
  document.querySelectorAll('[data-about-gallery]').forEach(function (gallery) {
    var photos = Array.from(gallery.querySelectorAll('.about-gallery-photo'));
    var dots = Array.from(gallery.querySelectorAll('[data-gallery-dot]'));
    var captions = Array.from(gallery.querySelectorAll('[data-gallery-caption]'));
    var count = gallery.querySelector('[data-gallery-count]');
    var announcement = gallery.querySelector('[data-gallery-announcement]');
    var current = 0;
    function show(index) {
      current = (index + photos.length) % photos.length;
      photos.forEach(function (photo, position) {
        var active = position === current;
        photo.classList.toggle('is-active', active);
        photo.setAttribute('aria-hidden', String(!active));
        captions[position].setAttribute('aria-hidden', String(!active));
        dots[position].setAttribute('aria-current', String(active));
      });
      count.textContent = (current + 1) + ' / ' + photos.length;
      announcement.textContent = 'Photo ' + (current + 1) + ' of ' + photos.length + '. ' + captions[current].querySelector('p').textContent;
    }
    gallery.querySelectorAll('[data-gallery-next]').forEach(function (button) { button.addEventListener('click', function () { show(current + 1); }); });
    gallery.querySelectorAll('[data-gallery-prev]').forEach(function (button) { button.addEventListener('click', function () { show(current - 1); }); });
    dots.forEach(function (dot) { dot.addEventListener('click', function () { show(Number(dot.dataset.galleryDot)); }); });
    gallery.addEventListener('keydown', function (event) {
      if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') { event.preventDefault(); show(current + (event.key === 'ArrowRight' ? 1 : -1)); }
    });
  });
})();
