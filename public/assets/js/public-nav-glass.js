// Match the glass text to the section beneath the navigation.
(function () {
  var nav = document.querySelector('.public-float-nav');
  var shell = nav && nav.querySelector('.public-nav-shell');
  if (!shell) return;
  var pending = false;
  function update() {
    pending = false;
    var top = parseFloat(getComputedStyle(nav).top) || 0;
    var midpoint = top + shell.offsetHeight / 2;
    var dark = Array.from(document.querySelectorAll('[data-nav-tone="dark"]')).some(function (section) {
      var rect = section.getBoundingClientRect();
      return rect.top <= midpoint && rect.bottom >= midpoint;
    });
    shell.classList.toggle('is-light', !dark);
  }
  function schedule() {
    if (pending) return;
    pending = true;
    requestAnimationFrame(update);
  }
  window.addEventListener('scroll', schedule, { passive: true });
  window.addEventListener('resize', schedule, { passive: true });
  window.addEventListener('load', schedule);
  update();
})();
