(function () {
  'use strict';

  const sections = new Map([
    ['calendar', 'eventExplorer'],
    ['programs', 'programExplorer'],
    ['benefits', 'studentBenefits'],
    ['contact', 'siteFooter'],
    ['gallery', 'landingGalleryManager'],
  ]);
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

  function scrollToSection(name, animate) {
    const target = document.getElementById(sections.get(name) ?? name);
    if (!target || !target.getClientRects().length) return false;

    if (!target.hasAttribute('tabindex') && target.tabIndex < 0) target.tabIndex = -1;
    target.focus({ preventScroll: true });
    target.scrollIntoView({ block: 'start', behavior: animate && !reduceMotion.matches ? 'smooth' : 'instant' });
    return true;
  }

  function followPageTarget() {
    const url = new URL(window.location.href);
    const section = url.searchParams.get('focus');
    const fragment = url.hash.slice(1);
    if (!url.searchParams.has('focus') && !window.location.href.includes('#')) return;

    url.searchParams.delete('focus');
    url.hash = '';
    window.history.replaceState(window.history.state, '', url.href);
    const target = section || fragment;
    if (target) requestAnimationFrame(() => scrollToSection(target, false));
  }

  document.addEventListener('click', (event) => {
    if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    const control = event.target.closest('[data-scroll-to]');
    if (control && scrollToSection(control.dataset.scrollTo, true)) event.preventDefault();
  });

  window.addEventListener('hashchange', followPageTarget);
  window.addEventListener('popstate', followPageTarget);
  requestAnimationFrame(followPageTarget);
})();
