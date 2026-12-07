/* One-time, short entrances. Never hide content while waiting for script. */
(function () {
  'use strict';
  if (!document.body.classList.contains('landing-polished')) return;
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
  if (!('IntersectionObserver' in window) || !Element.prototype.animate || reduce.matches) return;
  var selector = '.hero-scroll-cue, #watch .campus-story-heading, #watch .campus-purpose-film, #about > div > div > div, #services .oca-services-heading, #services .oca-service, #announcements .home-updates-intro, #announcements .home-feed-column';
  var active = new Set();
  var ease = getComputedStyle(document.documentElement).getPropertyValue('--ease-out-soft').trim() || 'cubic-bezier(0.23, 1, 0.32, 1)';
  var observer = new IntersectionObserver(function (entries) {
    var order = 0;
    entries.forEach(function (entry) {
      if (!entry.isIntersecting) return;
      observer.unobserve(entry.target);
      if (reduce.matches) return;
      if (entry.target.matches('.hero-scroll-cue')) {
        entry.target.classList.add('is-in-view');
        return;
      }
      var animation = entry.target.animate([
        { opacity:0, transform:'translateY(12px)' },
        { opacity:1, transform:'translateY(0)' }
      ], { duration:320, delay:Math.min(order++ * 60,120), easing:ease, fill:'backwards' });
      active.add(animation);
      animation.finished.then(function () { active.delete(animation); }, function () { active.delete(animation); });
    });
  }, { threshold:0, rootMargin:'0px 0px -24px 0px' });
  document.querySelectorAll(selector).forEach(function (element) { observer.observe(element); });
  reduce.addEventListener('change', function () {
    if (!reduce.matches) return;
    observer.disconnect();
    active.forEach(function (animation) { animation.cancel(); });
    active.clear();
  });
})();
