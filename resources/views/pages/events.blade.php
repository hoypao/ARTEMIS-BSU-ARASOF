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
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/modern.css">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/public-floating-nav.css?v=<?= filemtime(public_path('assets/css/public-floating-nav.css')) ?>">
<script src="<?= APP_URL ?>/assets/js/public-nav-glass.js?v=<?= filemtime(public_path('assets/js/public-nav-glass.js')) ?>" defer></script>
<script src="<?= APP_URL ?>/assets/js/lucide.js"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
  body { font-family: 'Inter', system-ui, sans-serif; }
  html { scroll-behavior:smooth; }
  body.events-public { overflow-x:clip; color:#252734; background:linear-gradient(180deg,#f8f6f4 0%,#f4f2ef 100%) !important; }
  .events-hero { min-height:530px; background:#1d0a0f; }
  .events-hero-image { position:absolute; inset:0; width:100%; height:100%; object-fit:cover; object-position:center 32%; filter:saturate(.82) contrast(1.04); }
  .events-hero-overlay { position:absolute; inset:0; background:linear-gradient(90deg,rgba(34,5,11,.95) 0%,rgba(67,7,18,.9) 48%,rgba(89,10,25,.66) 100%),linear-gradient(180deg,rgba(10,5,7,.12),rgba(10,5,7,.55)); }
  .events-hero-content { position:relative; z-index:1; display:grid; min-height:530px; grid-template-columns:minmax(0,1.25fr) minmax(320px,.75fr); align-items:center; gap:3rem; padding-top:7.4rem; padding-bottom:3.8rem; }
  .events-hero-badge { display:inline-flex; align-items:center; gap:.45rem; padding:.38rem .68rem; border:1px solid rgba(229,196,84,.3); border-radius:999px; color:#f0cf62; background:rgba(212,175,55,.12); font-size:.62rem; font-weight:750; letter-spacing:.05em; }
  .events-hero-badge svg { width:13px; height:13px; }
  .events-hero-copy h1 { max-width:720px; margin-top:1.05rem; color:#fff; font-size:clamp(2.8rem,5vw,4.7rem); font-weight:780; letter-spacing:-.048em; line-height:.98; }
  .events-hero-copy p { max-width:610px; margin-top:1.25rem; color:rgba(255,255,255,.74); font-size:.9rem; line-height:1.7; }
  .events-hero-actions { display:flex; flex-wrap:wrap; gap:.7rem; margin-top:1.6rem; }
  .events-hero-actions a { display:inline-flex; min-height:44px; align-items:center; justify-content:center; gap:.45rem; padding:0 1rem; border-radius:12px; font-size:.7rem; font-weight:750; }
  .events-hero-actions .events-primary-action { color:#2b1b00; background:#e5c454; box-shadow:0 12px 25px -18px rgba(229,196,84,.9); }
  .events-hero-actions svg { width:14px; height:14px; }
  .events-hero-panel { padding:1.15rem; border:1px solid rgba(255,255,255,.18); border-radius:22px; background:linear-gradient(135deg,rgba(255,255,255,.13),rgba(255,255,255,.055)); box-shadow:inset 0 1px 0 rgba(255,255,255,.12),0 22px 50px -30px rgba(0,0,0,.75); backdrop-filter:blur(22px) saturate(145%); -webkit-backdrop-filter:blur(22px) saturate(145%); }
  .events-hero-panel-head { display:flex; align-items:center; justify-content:space-between; gap:.75rem; padding:.2rem .15rem .85rem; color:#fff; }
  .events-hero-panel-head strong { font-size:.76rem; }
  .events-hero-panel-head span { color:rgba(255,255,255,.58); font-size:.6rem; }
  .events-hero-stats { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:.55rem; }
  .events-hero-stats > div { padding:.85rem .7rem; border:1px solid rgba(255,255,255,.09); border-radius:14px; background:rgba(18,5,8,.28); }
  .events-hero-stats strong { display:block; color:#fff; font-size:1.35rem; }
  .events-hero-stats small { display:block; margin-top:.16rem; color:rgba(255,255,255,.58); font-size:.58rem; }
  .events-hero-note { display:flex; align-items:flex-start; gap:.55rem; margin-top:.65rem; padding:.7rem .75rem; border-radius:13px; color:#f0d981; background:rgba(212,175,55,.1); font-size:.62rem; line-height:1.4; }
  .events-hero-note svg { width:14px; height:14px; flex:0 0 14px; }
  @keyframes ev-blob { 0%,100% { transform: scale(1); opacity: .08; } 50% { transform: scale(1.15); opacity: .15; } }

  /* Entrance animation for JS-rendered event cards — staggered via inline animation-delay */
  @keyframes ev-card-in { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: translateY(0); } }
  .event-card { animation: ev-card-in 0.5s var(--ease-out-soft, ease-out) both; }
  .event-card .view-details-arrow { transition: transform 0.25s var(--ease-out-soft, ease-out); }
  .event-card:hover .view-details-arrow { transform: translateX(3px); }

  .event-card-modern { position:relative; border:1px solid rgba(91,76,80,.1) !important; border-radius:18px !important; background:#fff; box-shadow:0 16px 34px -30px rgba(30,22,24,.72) !important; transition:transform .25s cubic-bezier(.16,1,.3,1),box-shadow .25s ease,border-color .25s ease; }
  .event-card-modern:hover { transform:translateY(-4px); border-color:rgba(177,18,38,.18) !important; box-shadow:0 24px 44px -30px rgba(80,20,31,.5) !important; }
  .event-card-media { position:relative; height:176px; overflow:hidden; background:#ece7e5; }
  .event-card-media img { width:100%; height:100%; object-fit:cover; transition:transform .55s cubic-bezier(.16,1,.3,1); }
  .event-card-modern:hover .event-card-media img { transform:scale(1.045); }
  .event-card-media::after { content:''; position:absolute; inset:0; background:linear-gradient(180deg,rgba(16,8,10,.05),rgba(16,8,10,.52)); pointer-events:none; }
  .event-date-tile { position:absolute; z-index:1; bottom:.75rem; left:.75rem; display:grid; width:48px; min-height:52px; place-items:center; padding:.35rem; border:1px solid rgba(255,255,255,.28); border-radius:13px; color:#fff; background:rgba(38,12,17,.72); backdrop-filter:blur(10px); }
  .event-date-tile strong { font-size:1.05rem; line-height:1; }
  .event-date-tile small { margin-top:.1rem; font-size:.55rem; letter-spacing:.08em; }
  .event-status-pill { position:absolute; z-index:1; top:.75rem; right:.75rem; display:inline-flex; align-items:center; gap:.35rem; padding:.36rem .58rem; border-radius:999px; font-size:.59rem; font-weight:750; box-shadow:0 8px 16px -13px rgba(0,0,0,.8); }
  .event-card-body { display:flex; min-height:225px; flex-direction:column; padding:1rem; }
  .event-card-kicker { display:flex; align-items:center; justify-content:space-between; gap:.5rem; min-height:23px; }
  .event-card-kicker > span:first-child { overflow:hidden; color:#a21125; font-size:.59rem; font-weight:800; letter-spacing:.06em; text-overflow:ellipsis; text-transform:uppercase; white-space:nowrap; }
  .event-card-body h3 { min-height:40px; margin-top:.45rem; color:#252734; font-size:.88rem; font-weight:750; line-height:1.4; }
  .event-card-meta { display:grid; gap:.48rem; margin-top:.8rem; }
  .event-card-meta > div { display:flex; min-width:0; align-items:center; gap:.48rem; color:#69717f; font-size:.65rem; }
  .event-card-meta svg { width:14px; height:14px; flex:0 0 14px; color:#a21125; }
  .event-card-meta span { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
  .event-card-flags { display:flex; flex-wrap:wrap; gap:.35rem; margin-top:.75rem; margin-bottom:.8rem; }
  .event-card-footer { display:flex; align-items:center; justify-content:space-between; gap:.75rem; margin-top:auto; padding-top:.8rem; border-top:1px solid #f0edef; }
  .event-card-footer small { color:#7b8390; font-size:.61rem; }
  .event-card-footer strong { display:flex; align-items:center; gap:.35rem; color:#a21125; font-size:.64rem; }
  .event-card-footer svg { width:13px; height:13px; }
  .event-list-modern { border:1px solid rgba(91,76,80,.1) !important; border-radius:16px !important; box-shadow:0 14px 32px -30px rgba(30,22,24,.7) !important; }

  /* Event details: distinct image and information panels inside one dialog. */
  #eventModal { background:rgba(20,12,15,.58) !important; backdrop-filter:blur(12px); -webkit-backdrop-filter:blur(12px); }
  #eventModal .event-detail-dialog { isolation:isolate; display:grid; grid-template-columns:minmax(0,.92fr) minmax(0,1.08fr); gap:.75rem; width:min(980px,calc(100vw - 2rem)); height:min(650px,calc(100dvh - 2rem)); max-height:calc(100dvh - 2rem); overflow:visible; border:0; border-radius:28px !important; background:transparent; box-shadow:0 38px 110px -30px rgba(18,8,12,.78) !important; }
  .event-detail-visual { position:relative; min-width:0; overflow:hidden; border:1px solid rgba(255,255,255,.45); border-radius:27px; background:linear-gradient(135deg,#2b1118,#12090c); box-shadow:0 20px 45px -28px rgba(0,0,0,.88); }
  .event-detail-visual > img { position:absolute; inset:0; width:100%; height:100%; object-fit:cover; transform:scale(1.01); filter:saturate(.92) contrast(1.04); }
  .event-detail-visual::after { content:''; position:absolute; inset:0; background:linear-gradient(180deg,rgba(12,5,8,.04) 0%,rgba(18,7,11,.2) 50%,rgba(18,7,11,.9) 100%); pointer-events:none; }
  .event-detail-close { position:absolute; z-index:4; top:1rem; right:1rem; display:inline-flex; width:40px; height:40px; align-items:center; justify-content:center; border:1px solid rgba(177,18,38,.13); border-radius:50%; color:#8d1425; background:rgba(255,255,255,.88); box-shadow:0 12px 26px -18px rgba(41,13,20,.72); backdrop-filter:blur(14px); -webkit-backdrop-filter:blur(14px); cursor:pointer; transition:background .18s ease,transform .18s ease; }
  .event-detail-close:hover { background:#fff; transform:rotate(3deg); }
  .event-detail-close svg { width:15px; height:15px; }
  .event-detail-heading { position:absolute; z-index:2; right:0; bottom:0; left:0; padding:1.4rem; text-shadow:0 5px 22px rgba(0,0,0,.45); }
  .event-detail-heading > div { display:flex; align-items:flex-end; justify-content:space-between; gap:1rem; }
  .event-detail-heading h2 { max-width:540px; margin:0; color:#fff; font-size:1.35rem; font-weight:820; line-height:1.28; letter-spacing:-.022em; }
  .event-detail-status { display:inline-flex; flex:0 0 auto; align-items:center; padding:.42rem .64rem; border:1px solid rgba(255,255,255,.32); border-radius:999px; font-size:.61rem; font-weight:760; box-shadow:0 8px 22px -16px rgba(0,0,0,.7); }
  .event-detail-surface { display:flex; min-width:0; min-height:0; flex-direction:column; overflow:hidden; border:1px solid rgba(255,255,255,.72); border-radius:27px; background:rgba(250,249,250,.96); box-shadow:inset 0 1px 0 rgba(255,255,255,.8),0 22px 48px -34px rgba(0,0,0,.75); backdrop-filter:blur(24px) saturate(135%); -webkit-backdrop-filter:blur(24px) saturate(135%); }
  .event-detail-body { min-height:0; overflow-y:auto; padding:4.25rem 1.25rem 1.1rem; scrollbar-width:thin; scrollbar-color:rgba(153,52,69,.32) transparent; }
  .event-detail-tags { display:flex; flex-wrap:wrap; gap:.4rem; margin-bottom:.8rem; }
  .event-detail-tag { display:inline-flex; align-items:center; gap:.3rem; padding:.35rem .58rem; border:1px solid rgba(255,255,255,.56); border-radius:999px; font-size:.6rem; font-weight:720; }
  .event-detail-tag.hidden { display:none; }
  .event-detail-tag svg { width:12px; height:12px; }
  .event-detail-meta-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.55rem; }
  .event-detail-meta-item { display:flex; min-width:0; align-items:center; gap:.65rem; padding:.7rem .75rem; border:1px solid rgba(82,71,75,.075); border-radius:13px; background:rgba(255,255,255,.76); box-shadow:inset 0 1px 0 rgba(255,255,255,.74); }
  .event-detail-meta-icon { display:inline-flex; width:32px; height:32px; flex:0 0 32px; align-items:center; justify-content:center; border-radius:10px; }
  .event-detail-meta-icon svg { width:14px; height:14px; }
  .event-detail-meta-copy { min-width:0; }
  .event-detail-meta-copy small { display:block; color:#9297a0; font-size:.52rem; font-weight:700; letter-spacing:.055em; text-transform:uppercase; }
  .event-detail-meta-copy strong { display:block; margin-top:.12rem; overflow:hidden; color:#30343f; font-size:.66rem; line-height:1.35; text-overflow:ellipsis; white-space:nowrap; }
  .event-detail-about { margin-top:.7rem; padding:.85rem .9rem; border:1px solid rgba(82,71,75,.075); border-radius:14px; background:rgba(255,255,255,.72); }
  .event-detail-about h3 { color:#a21125; font-size:.56rem; font-weight:800; letter-spacing:.075em; text-transform:uppercase; }
  .event-detail-about p { margin-top:.4rem; color:#666e7b; font-size:.7rem; line-height:1.55; }
  .event-detail-result { margin-top:.7rem; padding:.8rem .9rem; border:1px solid #f1d888; border-radius:14px; background:#fff9df; }
  .event-detail-footer { display:flex; flex:0 0 auto; align-items:center; justify-content:flex-end; gap:.6rem; padding:.75rem .9rem; border-top:1px solid rgba(82,71,75,.08); background:rgba(255,255,255,.46); }
  .event-detail-footer button { display:inline-flex; min-height:40px; align-items:center; justify-content:center; gap:.42rem; padding:0 1rem; border-radius:11px; font-size:.68rem; font-weight:720; cursor:pointer; }
  .event-detail-footer .event-detail-primary { min-width:210px; border:0; color:#fff; background:linear-gradient(135deg,#bd142b,#861022); box-shadow:0 14px 28px -18px rgba(177,18,38,.82); }
  .event-detail-footer button svg { width:14px; height:14px; }

  /* Modal + travel-ack pop transition */
  #eventModal .modal-panel, #travelAckModal .modal-panel {
    transition: transform 0.32s var(--ease-out-soft, ease-out), opacity 0.32s var(--ease-out-soft, ease-out);
    transform: translateY(24px) scale(0.98);
    opacity: 0;
  }
  #eventModal.is-open .modal-panel, #travelAckModal.is-open .modal-panel { transform: translateY(0) scale(1); opacity: 1; }
  #eventModal, #travelAckBackdrop, #travelAckModal { transition: opacity 0.25s var(--ease-out-soft, ease-out); }

  /* Toast slide + fade */
  #toast { transition: opacity 0.3s var(--ease-out-soft, ease-out), transform 0.3s var(--ease-out-soft, ease-out); opacity: 0; transform: translateX(-50%) translateY(10px); }
  #toast.is-open { opacity: 1; transform: translateX(-50%) translateY(0); }

  /* Active-filter checkmark */
  .filter-opt .filter-opt-check { opacity: 0; transition: opacity 0.15s var(--ease-out-soft, ease-out); }
  .filter-opt.is-active { font-weight: 600; color: #B11226; background: rgba(177,18,38,0.06); }
  .filter-opt.is-active .filter-opt-check { opacity: 1; }

  @media (prefers-reduced-motion: reduce) {
    .event-card, #eventModal .modal-panel, #travelAckModal .modal-panel, #toast { animation: none !important; transition: none !important; }
    html { scroll-behavior:auto; }
  }
  @media (max-width:899px) {
    .events-hero,.events-hero-content { min-height:auto; }
    .events-hero-content { grid-template-columns:minmax(0,1fr); gap:1.5rem; padding-top:8.25rem; padding-bottom:3.25rem; }
    .events-hero-panel { max-width:560px; }
  }
  @media (max-width:639px) {
    .events-hero-copy h1 { font-size:2.55rem; }
    .events-hero-copy p { font-size:.78rem; }
    .events-hero-stats > div { padding:.72rem .5rem; }
    #eventModal .event-detail-dialog { grid-template-columns:minmax(0,1fr); grid-template-rows:minmax(190px,.72fr) minmax(0,1.28fr); gap:.55rem; width:100%; height:94dvh; max-height:94dvh; padding:.55rem; border-radius:24px 24px 0 0 !important; background:rgba(245,241,242,.94); }
    .event-detail-visual { border-radius:19px; }
    .event-detail-heading { padding:1rem; }
    .event-detail-heading > div { align-items:flex-start; flex-direction:column; gap:.55rem; }
    .event-detail-heading h2 { font-size:1.05rem; }
    .event-detail-meta-grid { grid-template-columns:minmax(0,1fr); }
    .event-detail-surface { border-radius:17px; }
    .event-detail-body { padding:3.75rem 1rem 1rem; }
    .event-detail-body { padding:.82rem; }
    .event-detail-footer { align-items:stretch; }
    .event-detail-footer button { width:100%; }
  }

  /* Scroll progress bar — sits above the sticky nav, fills with scroll depth */
  #scrollProgressBar { position: fixed; top: 0; left: 0; height: 6px; width: 0%; z-index: 40; background: #B11226; transition: width 0.1s linear; pointer-events: none; }
  @media (prefers-reduced-motion: reduce) { #scrollProgressBar { transition: none; } }

  /* Hide the native page scrollbar — the progress bar above is the scroll indicator */
  html, body { scrollbar-width: none; -ms-overflow-style: none; }
  html::-webkit-scrollbar, body::-webkit-scrollbar { display: none; width: 0; height: 0; }

  /* Separate image and information panels with an independently scrolling details area. */
  #eventModal .event-detail-dialog { display:grid; grid-template-columns:minmax(0,.82fr) minmax(0,1.18fr); grid-template-rows:minmax(0,1fr); gap:14px; width:min(1120px,calc(100vw - 2rem)); height:min(720px,calc(100dvh - 2rem)); max-height:calc(100dvh - 2rem); padding:0; overflow:visible; border-radius:22px !important; background:transparent; }
  #eventModal .event-detail-visual { min-height:0; border:1px solid rgba(255,255,255,.2); border-radius:22px; box-shadow:none; }
  #eventModal .event-detail-visual > img { object-position:center 45%; }
  #eventModal .event-detail-visual::after { background:linear-gradient(180deg,rgba(18,7,11,.1),rgba(18,7,11,.85)); }
  #eventModal .event-detail-heading { padding:1.1rem 1.35rem; }
  #eventModal .event-detail-heading > div { flex-direction:column; align-items:flex-start; gap:.8rem; }
  #eventModal .event-detail-heading h2 { font-size:1.5rem; max-width:100%; overflow-wrap:anywhere; }
  #eventModal .event-detail-close { top:.75rem; right:.75rem; width:34px; height:34px; }
  #eventModal .event-detail-surface { border:1px solid #eee8e9; border-radius:22px; background:#fff; box-shadow:none; backdrop-filter:none; }
  #eventModal .event-detail-body { padding:3.4rem 1.25rem 1.1rem; overscroll-behavior:contain; }
  #eventModal .event-detail-meta-grid { grid-template-columns:repeat(2,minmax(0,1fr)); gap:.65rem; }
  #eventModal .event-detail-meta-item { padding:.65rem; border:1px solid #eeeaeb; border-radius:10px; background:#faf9f9; box-shadow:none; align-items:flex-start; }
  #eventModal .event-detail-meta-copy small { font-size:.61rem; }
  #eventModal .event-detail-meta-copy strong { font-size:.78rem; white-space:normal; overflow-wrap:anywhere; }
  #eventModal .event-detail-about { padding:0; border:0; border-radius:0; margin-top:1rem; background:none; }
  #eventModal .event-detail-about h3 { font-size:.72rem; letter-spacing:0; text-transform:none; color:#252b36; }
  #eventModal .event-detail-about p { font-size:.78rem; line-height:1.6; }
  .event-detail-benefits { margin-top:1.1rem; padding:1rem; border:1px solid #e3ece6; border-radius:14px; background:#f7fbf8; }
  .event-benefits-heading { display:flex; align-items:center; gap:.6rem; }
  .event-benefits-heading > svg { width:21px; height:21px; color:#277653; flex-shrink:0; }
  .event-benefits-heading h3 { margin:0; color:#244e3a; font-size:.88rem; font-weight:750; }
  .event-benefits-heading p { margin-top:.15rem; color:#66776e; font-size:.72rem; }
  .event-support-list article { padding-top:.75rem; }
  .event-support-list strong { color:#33483c; font-size:.77rem; }
  .event-support-list p,.event-benefits-more dd { margin-top:.2rem; color:#626d66; font-size:.75rem; line-height:1.55; }
  .event-support-list small,.event-benefits-more dd small { display:block; margin-top:.25rem; color:#758378; font-size:.65rem; }
  .event-benefits-note { margin-top:.8rem; font-size:.7rem; line-height:1.5; color:#53695b; }
  .event-benefits-more { margin-top:.8rem; border-top:1px solid #dfE8e1; }
  .event-benefits-more summary { display:flex; align-items:center; justify-content:space-between; padding-top:.75rem; font-size:.75rem; font-weight:700; color:#236343; cursor:pointer; list-style:none; }
  .event-benefits-more summary::-webkit-details-marker { display:none; }
  .event-benefits-more summary svg { width:15px; height:15px; }
  .event-benefits-more[open] summary svg { transform:rotate(180deg); }
  .event-benefits-more dl > div { margin-top:.75rem; }
  .event-benefits-more dt { font-size:.77rem; color:#33483c; font-weight:700; }
  #eventModal .event-detail-footer { padding:.85rem 1.25rem; background:#fff; justify-content:space-between; flex-wrap:wrap; }
  .event-detail-support-link { color:#8d1425; font-size:.75rem; font-weight:650; }
  #eventModal .event-detail-footer .event-detail-primary { min-width:0; font-size:.78rem; }
  .event-join-requirements { margin-top:1rem; padding:.85rem 1rem; border:1px solid #eadbdf; border-radius:12px; background:#faf5f6; }
  .event-join-requirements h3 { color:#382329; font-size:.9rem; font-weight:750; }
  .event-join-requirements ul { margin-top:.45rem; padding-inline-start:1.15rem; list-style:disc; color:#51444a; font-size:.8rem; line-height:1.5; }
  .event-join-requirements li + li { margin-top:.28rem; }
  .event-rsvp-practice { margin:1rem 0; padding:.9rem 1rem; border:1px solid #eadbdf; border-radius:12px; background:#faf5f6; }
  .event-rsvp-practice h3 { color:#382329; font-size:.92rem; font-weight:750; }
  .event-rsvp-practice p { margin-top:.3rem; color:#51444a; font-size:.82rem; line-height:1.45; }
  .event-rsvp-practice [role="status"]:empty { display:none; }
  #eventModal :is(button,a,summary):focus-visible { outline:2px solid #b11226 !important; outline-offset:3px; }
  @media (max-width:767px) {
    #eventModal .event-detail-dialog { width:calc(100vw - 1rem); height:94dvh; max-height:94dvh; grid-template-columns:minmax(0,1fr); grid-template-rows:170px minmax(0,1fr); gap:8px; background:transparent; border-radius:18px !important; }
    #eventModal .event-detail-visual, #eventModal .event-detail-surface { border-radius:18px; }
    #eventModal .event-detail-heading { padding:1rem; }
    #eventModal .event-detail-heading h2 { font-size:1.1rem; }
    #eventModal .event-detail-heading > div { gap:.6rem; }
    #eventModal .event-detail-body { padding:1rem; }
    #eventModal .event-detail-close { position:absolute; top:.65rem; right:.65rem; }
    #eventModal .event-detail-meta-grid { grid-template-columns:1fr; }
    #eventModal .event-detail-footer { padding:.8rem 1rem; gap:.6rem; flex-wrap:wrap; }
    #eventModal .event-detail-footer button { width:auto; flex:1; }
  }
</style>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/events-editorial.css?v=<?= filemtime(public_path('assets/css/events-editorial.css')) ?>">
@include('partials.section_navigation')
<link rel="stylesheet" href="<?= e(APP_URL) ?>/assets/css/cultural-programs.css?v=<?= filemtime(public_path('assets/css/cultural-programs.css')) ?>">
</head>
<body class="events-public min-h-screen">
<div id="scrollProgressBar"></div>

<nav id="eventsNav" class="public-float-nav fixed top-3 sm:top-4 left-0 right-0 z-40 px-3 sm:px-6" aria-label="Public navigation">
  <div id="eventsNavPill" class="public-nav-shell max-w-6xl mx-auto">
    <a href="<?= e(APP_URL) ?>" class="public-nav-brand" aria-label="ARTEMIS home">
      <span class="public-nav-logo"><img src="<?= APP_URL ?>/assets/images/bsulogo.jpg" alt="BatStateU OCA Logo"></span>
      <span class="public-nav-brand-copy"><strong>ARTEMIS</strong><small>Culture &amp; Arts Office</small></span>
    </a>
    <div class="public-nav-links" aria-label="Public pages"><a href="<?= e(APP_URL) ?>">Home</a><span class="is-active" aria-current="page">Events</span></div>
    <?php if ($isStudent): ?>
      <div class="public-nav-account">
        <button type="button" id="eventsNavProfileBtn" class="public-nav-profile-button" aria-label="Open student menu" aria-expanded="false" aria-controls="eventsNavProfileDropdown">
          <?php if ($navPhotoUrl): ?>
            <img src="<?= e($navPhotoUrl) ?>" alt="<?= e($navFullName) ?>" class="public-nav-avatar">
          <?php else: ?>
            <span class="public-nav-avatar public-nav-avatar-initials"><?= e($navInitials) ?></span>
          <?php endif; ?>
          <span class="public-nav-student-name"><?= e($navFirstName) ?></span>
          <i data-lucide="chevron-down"></i>
        </button>
        <div id="eventsNavProfileDropdown" class="public-nav-profile-dropdown hidden">
          <div class="public-nav-profile-summary"><strong><?= e($navFullName) ?></strong><span><?= e($user['email']) ?></span></div>
          <a href="<?= e($portalUrl) ?>"><i data-lucide="layout-dashboard"></i>Student dashboard</a>
          <a href="<?= e(APP_URL) ?>/logout" class="is-danger"><i data-lucide="log-out"></i>Sign out</a>
        </div>
      </div>
    <?php else: ?>
      <a href="<?= e($portalUrl) ?>" class="public-nav-portal"><i data-lucide="<?= $user ? 'layout-dashboard' : 'log-in' ?>"></i><span><?= $user ? 'Go to Dashboard' : 'Login to Portal' ?></span></a>
    <?php endif; ?>
  </div>
</nav>

<section data-nav-tone="dark" class="events-hero events-editorial">
  <div class="events-editorial-inner">
    <div class="events-editorial-copy">
      <p class="events-editorial-label">CULTURE &amp; ARTS · <?= date('Y') ?></p>
      <h1>Find your people.<br><span>Take the stage.</span></h1>
      <p>Discover verified events and creative activities for BatStateU ARASOF–Nasugbu and Pablo Borbon.</p>
      <div class="events-hero-actions">
        <a class="events-primary-action" href="{{ route('events', ['focus' => 'calendar']) }}" data-scroll-to="calendar">Explore events <i data-lucide="arrow-down" aria-hidden="true"></i></a>
        <a class="events-benefits-action" href="{{ route('events', ['focus' => 'benefits']) }}" data-scroll-to="benefits">Discover the benefits <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
      </div>
      <div class="events-live-summary"><span><?= count(array_filter($eventsData, fn($e) => $e['status'] === 'Ongoing')) ?> ongoing</span><span><?= count(array_filter($eventsData, fn($e) => $e['status'] === 'Upcoming')) ?> upcoming</span><span>ARASOF–Nasugbu · Pablo Borbon</span></div>
    </div>
  </div>
</section>
<section class="events-value-strip" aria-label="What you can gain">
  <div>
    <article><i data-lucide="sparkles" aria-hidden="true"></i><div><h2>Grow your craft.</h2><p>Learn through creative practice and performance.</p></div></article>
    <article><i data-lucide="users" aria-hidden="true"></i><div><h2>Find your community.</h2><p>Connect with students who share your interests.</p></div></article>
    <article><i data-lucide="hand-heart" aria-hidden="true"></i><div><h2>Know your support.</h2><p>Explore benefits for qualified student artists.</p></div></article>
  </div>
</section>

<div id="eventExplorer" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

  <h2 class="events-calendar-title">Event Calendar</h2>

  <div id="filterBar" class="events-filter-shell">
    <div class="relative">
      <label for="searchInput" class="sr-only">Search events by name or venue</label>
      <i data-lucide="search" class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-600" aria-hidden="true"></i>
      <input id="searchInput" placeholder="Search events&hellip;" class="ev-input modern-input w-full pl-10 pr-4 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none transition-colors">
    </div>

    <div class="events-toolbar-controls">
      <div class="events-toolbar-filters">
        <div class="relative flex-1" id="typeDropdownWrap">
          <button type="button" id="typeDropdownBtn" class="filter-dropdown-btn modern-btn w-full flex items-center justify-between gap-1 px-3 py-2 rounded-xl border text-xs font-medium transition-all" style="background:#F9FAFB; border-color:#E5E7EB; color:#374151;">
            <span class="truncate">Type</span><i data-lucide="chevron-down" class="w-3 h-3 flex-shrink-0" style="color:#9CA3AF;"></i>
          </button>
          <div id="typeDropdown" class="hidden absolute top-full mt-2 left-0 z-50 bg-white rounded-2xl border border-gray-100 py-1.5 min-w-[140px]" style="box-shadow: 0 8px 32px rgba(0,0,0,0.12);">
            <button type="button" class="filter-opt is-active w-full text-left px-4 py-2.5 text-xs flex items-center justify-between gap-2" data-group="type" data-value="All">All<i data-lucide="check" class="filter-opt-check w-3 h-3 flex-shrink-0"></i></button>
            <?php foreach ($eventTypes as $t): ?><button type="button" class="filter-opt w-full text-left px-4 py-2.5 text-xs flex items-center justify-between gap-2" data-group="type" data-value="<?= e($t) ?>"><?= e($t) ?><i data-lucide="check" class="filter-opt-check w-3 h-3 flex-shrink-0"></i></button><?php endforeach; ?>
          </div>
        </div>
        <div class="relative flex-1" id="monthDropdownWrap">
          <button type="button" id="monthDropdownBtn" class="filter-dropdown-btn modern-btn w-full flex items-center justify-between gap-1 px-3 py-2 rounded-xl border text-xs font-medium transition-all" style="background:#F9FAFB; border-color:#E5E7EB; color:#374151;">
            <span class="truncate">Month</span><i data-lucide="chevron-down" class="w-3 h-3 flex-shrink-0" style="color:#9CA3AF;"></i>
          </button>
          <div id="monthDropdown" class="hidden absolute top-full mt-2 left-0 z-50 bg-white rounded-2xl border border-gray-100 py-1.5 min-w-[140px]" style="box-shadow: 0 8px 32px rgba(0,0,0,0.12);">
            <button type="button" class="filter-opt is-active w-full text-left px-4 py-2.5 text-xs flex items-center justify-between gap-2" data-group="month" data-value="All Months">All Months<i data-lucide="check" class="filter-opt-check w-3 h-3 flex-shrink-0"></i></button>
            <?php foreach ($months as $m): ?><button type="button" class="filter-opt w-full text-left px-4 py-2.5 text-xs flex items-center justify-between gap-2" data-group="month" data-value="<?= e($m) ?>"><?= e($m) ?><i data-lucide="check" class="filter-opt-check w-3 h-3 flex-shrink-0"></i></button><?php endforeach; ?>
          </div>
        </div>
        <div class="relative flex-1" id="statusDropdownWrap">
          <button type="button" id="statusDropdownBtn" class="filter-dropdown-btn modern-btn w-full flex items-center justify-between gap-1 px-3 py-2 rounded-xl border text-xs font-medium transition-all" style="background:#F9FAFB; border-color:#E5E7EB; color:#374151;">
            <span class="truncate">Status</span><i data-lucide="chevron-down" class="w-3 h-3 flex-shrink-0" style="color:#9CA3AF;"></i>
          </button>
          <div id="statusDropdown" class="hidden absolute top-full mt-2 left-0 z-50 bg-white rounded-2xl border border-gray-100 py-1.5 min-w-[140px]" style="box-shadow: 0 8px 32px rgba(0,0,0,0.12);">
            <?php foreach (['All','Upcoming','Planning','Ongoing','Completed','Cancelled'] as $s): ?><button type="button" class="filter-opt<?= $s === 'All' ? ' is-active' : '' ?> w-full text-left px-4 py-2.5 text-xs flex items-center justify-between gap-2" data-group="status" data-value="<?= e($s) ?>"><?= e($s) ?><i data-lucide="check" class="filter-opt-check w-3 h-3 flex-shrink-0"></i></button><?php endforeach; ?>
          </div>
        </div>
      </div>
      <div class="events-toolbar-view">
        <label class="events-toolbar-sort" for="eventSortOrder">
          <span>Sort</span>
          <select id="eventSortOrder" class="ev-input">
            <option value="schedule">Event schedule</option>
            <option value="newest">Newest event date</option>
            <option value="oldest">Oldest event date</option>
          </select>
          <i data-lucide="chevron-down" aria-hidden="true"></i>
        </label>
        <div id="viewToggleWrap" class="flex items-center gap-0.5 bg-gray-100 rounded-xl p-1 flex-shrink-0">
          <button type="button" id="gridViewBtn" class="modern-btn w-9 h-9 rounded-lg flex items-center justify-center transition-all" style="background:#B11226; color:#fff;" aria-label="Grid view" aria-pressed="true">
            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 16 16"><rect x="1" y="1" width="6" height="6" rx="1.5"></rect><rect x="9" y="1" width="6" height="6" rx="1.5"></rect><rect x="1" y="9" width="6" height="6" rx="1.5"></rect><rect x="9" y="9" width="6" height="6" rx="1.5"></rect></svg>
          </button>
          <button type="button" id="listViewBtn" class="modern-btn w-9 h-9 rounded-lg flex items-center justify-center transition-all" style="color:#6B7280;" aria-label="List view" aria-pressed="false">
            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 16 16"><rect x="1" y="2" width="14" height="2.5" rx="1.25"></rect><rect x="1" y="6.75" width="14" height="2.5" rx="1.25"></rect><rect x="1" y="11.5" width="14" height="2.5" rx="1.25"></rect></svg>
          </button>
        </div>
      </div>
    </div>
  </div>

  <div class="events-results">
    <p role="status" aria-atomic="true"><strong id="resultCount"><?= count($eventsData) ?></strong> of <?= count($eventsData) ?> events</p>
    <button type="button" id="clearFiltersLink" class="hidden text-xs font-medium hover:opacity-70 transition-opacity" style="color:#B11226;">Clear filters</button>
  </div>

  <div id="emptyState" class="hidden bg-white rounded-2xl p-16 text-center border border-gray-100" style="box-shadow: 0 2px 12px rgba(0,0,0,0.06);">
    <i data-lucide="calendar" class="w-12 h-12 text-gray-200 mx-auto mb-3"></i>
    <p class="text-gray-600 text-sm"><?= $eventsData ? 'No events match your filters.' : 'No confirmed event schedules have been published yet.' ?></p>
    <button type="button" id="clearFiltersEmptyBtn" class="mt-3 text-sm font-medium hover:opacity-80" style="color:#B11226;">Clear all filters</button>
  </div>

  <div id="gridView" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5"></div>
  <div id="listView" class="hidden flex-col gap-3"></div>

  @include('partials.cultural_programs')

  <section id="studentBenefits" class="events-benefits-overview" aria-labelledby="student-benefits-title">
    <div class="events-benefits-intro"><div><span>MORE THAN A PERFORMANCE</span><h2 id="student-benefits-title">Your talent can take you further.</h2></div><p>Explore the support available to qualified RPAG members. Event registration does not automatically grant a benefit.</p></div>
    <div class="events-benefit-options">
      <article><i data-lucide="activity" aria-hidden="true"></i><h3>PATHFit exemption</h3><p>Qualifying RPAG training may support an exemption request. Active membership, complete evidence, and OCA review are required.</p></article>
      <article><i data-lucide="wallet" aria-hidden="true"></i><h3>Student stipend</h3><p>Support for qualifying training and performances. Requires two consecutive active RPAG semesters, academic eligibility, approval, and available funds.</p></article>
      <article><i data-lucide="award" aria-hidden="true"></i><h3>BANTOG recognition</h3><p>Put your artistic achievements forward for evaluation. University residency, RPAG participation, academic standing, and documented achievements apply.</p></article>
    </div>
    <a href="<?= e($isStudent ? route('student.dashboard', ['tab' => 'support']) : route('login')) ?>" class="events-benefit-link">Review benefit requirements <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
    <p class="events-benefit-disclaimer">Benefits require verified participation, qualification and approval.</p>
  </section>
  <section data-nav-tone="dark" class="events-join-invitation">
    <div><h2>Make your next campus<br>memory a creative one.</h2><p>Sign in to check your eligibility and register for an available event.</p></div>
    <a href="<?= e($portalUrl) ?>"><?= $user ? 'Go to dashboard' : 'Sign in to join' ?> <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
  </section>

  <div class="pb-4"></div>
</div>

<!-- Event Detail Modal -->
<div id="eventModal" class="hidden fixed inset-0 z-50 items-end sm:items-center justify-center sm:p-4 bg-black/60 backdrop-blur-sm">
  <div class="modal-panel event-detail-dialog relative" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
    <section class="event-detail-visual" aria-label="Event cover">
      <div id="modalCoverPlaceholder" class="event-cover-placeholder" aria-hidden="true"><i data-lucide="calendar-days"></i></div>
      <img id="modalImage" alt="" hidden>
      <div class="event-detail-heading">
        <div>

          <span class="event-detail-status" id="modalStatusBadge"></span>
        </div>
      </div>
    </section>
    <button type="button" id="modalCloseBtn" class="event-detail-close" aria-label="Close event details"><i data-lucide="x"></i></button>
    <section class="event-detail-surface" aria-label="Event details">
        <div class="event-detail-body"><h2 id="modalTitle" class="event-detail-title"></h2><a id="modalPhotoCredit" class="event-photo-credit" target="_blank" rel="noopener noreferrer"></a>
          <div class="event-detail-tags">
            <span class="event-detail-tag" id="modalTypeTag"></span>
            <span class="event-detail-tag hidden" id="modalTravelBadge" style="background:#FFF4D8;color:#8A5D08;"><i data-lucide="plane"></i> Off-campus travel</span>
            <span class="event-detail-tag hidden" id="modalRestrictedBadge" style="background:#F1ECFC;color:#6741A5;"><i data-lucide="shield-check"></i><span id="modalRestrictedBadgeText"></span></span>
          </div>
          <div class="event-detail-meta-grid" id="modalMetaGrid"></div>
          <section class="event-detail-about">
            <h3>About the event</h3>
            <p id="modalDescription"></p>
            <div id="modalOfficialSource" class="event-official-source hidden"><a id="modalOfficialSourceLink" target="_blank" rel="noopener noreferrer">View official source <i data-lucide="arrow-up-right" aria-hidden="true"></i></a><p id="modalOfficialSourceNote"></p></div>
            <p id="modalRegistrationReason" class="event-registration-note hidden"></p>
          </section>
          <section id="eventJoinRequirements" class="event-join-requirements" aria-labelledby="eventJoinRequirementsTitle" hidden>
            <h3 id="eventJoinRequirementsTitle">Requirements to join</h3>
            <ul id="eventJoinRequirementsList"></ul>
          </section>
          @if ($isStudent && \App\Services\EventRegistration::practiceWindowIsOpen())
            <section id="modalRsvpPractice" class="event-rsvp-practice hidden" aria-labelledby="modalRsvpPracticeTitle">
              <h3 id="modalRsvpPracticeTitle">RSVP practice</h3>
              <p id="modalPracticeNote"></p>
              <p id="modalPracticeStatus" role="status"></p>
            </section>
          @endif
          <details class="event-detail-benefits" aria-labelledby="eventBenefitsTitle">
            <summary class="event-benefits-heading"><i data-lucide="hand-heart"></i><div><h3 id="eventBenefitsTitle">Why join?</h3><p>Explore support for qualified student artists.</p></div><i data-lucide="chevron-down"></i></summary>
            <div id="modalStudentSupport" class="event-support-list"></div>
            <p class="event-benefits-note">Benefits require verified participation, qualification and approval.</p>
            <details class="event-benefits-more">
              <summary>Explore student benefits <i data-lucide="chevron-down"></i></summary>
              <dl>
                <div><dt>PATHFit exemption</dt><dd>For active RPAG members in good standing, with equivalent training and complete evidence. Apply for OCA review.</dd></div>
                <div><dt>Stipend · ₱60/hour</dt><dd>Requires two consecutive active RPAG semesters, qualifying performances and no failing grades in those semesters. Subject to approval and funds; starts the school year after application.</dd></div>
                <div><dt>BANTOG recognition</dt><dd>Recognition for qualified student artists with at least two years of university residency, RPAG participation, no failing grades and documented achievements. Subject to evaluation.</dd></div>
                <div><dt>Academic mentoring</dt><dd>Need help balancing classes and performances? Request academic guidance through OCA.</dd></div>
              </dl>
            </details>
          </details>
          <div class="event-detail-result hidden" id="modalResultBox">
            <div class="flex items-center gap-1.5 text-[10px] uppercase tracking-wide font-semibold" style="color:#92400E;"><i data-lucide="trophy" class="w-3.5 h-3.5"></i> Recorded result</div>
            <p class="mt-2 text-sm leading-relaxed" style="color:#78350F;" id="modalResultText"></p>
          </div>
        </div>
        <footer class="event-detail-footer">
          <a class="event-detail-support-link" href="<?= e($isStudent ? route('student.dashboard', ['tab' => 'support']) : route('login')) ?>">View my benefits</a>
          @if ($isStudent)
            <a id="modalCheckinQrLink" class="event-detail-support-link hidden" href="{{ route('student.dashboard', ['tab' => 'rpag', 'focus' => 'event-check-in']) }}">Show check-in QR</a>
          @endif
          <button type="button" id="modalCtaBtn" class="event-detail-primary"><i data-lucide="calendar"></i><span id="modalCtaLabel">Add to calendar</span></button>
        </footer>
    </section>
  </div>
</div>

<!-- TRAVEL ACKNOWLEDGMENT (off-campus event RSVP gate) -->
<div id="travelAckBackdrop" class="hidden fixed inset-0" style="background: rgba(0,0,0,0.45); z-index:60;"></div>
<div id="travelAckModal" class="hidden fixed inset-0 items-center justify-center p-4" style="z-index:70;">
  <div class="modal-panel bg-white w-full rounded-2xl overflow-hidden" style="max-width:420px; box-shadow: 0 24px 60px rgba(0,0,0,0.25);">
    <div class="px-5 pt-5 pb-4" style="background: linear-gradient(135deg, #92400E, #B45309);">
      <div class="flex items-start justify-between gap-3">
        <div class="flex items-center gap-2.5">
          <div class="w-9 h-9 rounded-full flex items-center justify-center flex-shrink-0" style="background: rgba(255,255,255,0.2);"><i data-lucide="plane" class="w-4 h-4 text-white"></i></div>
          <h3 class="text-white font-bold text-sm">Off-Campus Travel Notice</h3>
        </div>
        <button type="button" id="travelAckCloseBtn" class="w-9 h-9 rounded-full flex items-center justify-center flex-shrink-0 transition-colors" style="background: rgba(255,255,255,0.2);" aria-label="Close travel notice">
          <i data-lucide="x" class="w-4 h-4 text-white"></i>
        </button>
      </div>
    </div>
    <div class="px-5 py-4">
      <p class="text-sm text-gray-700 leading-relaxed mb-3"><span id="travelAckEventTitle" class="font-semibold"></span> is held at <span id="travelAckLocation" class="font-semibold"></span> — a different campus or off-site venue. By registering, you confirm you will coordinate transportation and logistics with the OCA and comply with applicable off-campus activity requirements.</p>
      <label class="flex items-start gap-2.5 mb-4 cursor-pointer">
        <input type="checkbox" id="travelAckCheckbox" class="mt-0.5">
        <span class="text-xs text-gray-600">I understand and accept these terms.</span>
      </label>
      <div class="flex gap-3">
        <button type="button" id="travelAckCancelBtn" class="flex-1 py-2.5 rounded-xl text-sm font-medium border border-gray-200 text-gray-600 hover:bg-gray-50">Cancel</button>
        <button type="button" id="travelAckConfirmBtn" disabled class="flex-1 py-2.5 rounded-xl text-sm font-semibold text-white disabled:opacity-40 transition-opacity hover:opacity-90" style="background:#B11226;">Acknowledge &amp; Register</button>
      </div>
    </div>
  </div>
</div>

<!-- COMPETITION CODE OF CONDUCT (competition-type event RSVP gate, Art. XII Sec. 47/49) -->
<div id="conductAckBackdrop" class="hidden fixed inset-0" style="background: rgba(0,0,0,0.45); z-index:60;"></div>
<div id="conductAckModal" class="hidden fixed inset-0 items-center justify-center p-4" style="z-index:70;">
  <div class="modal-panel bg-white w-full rounded-2xl overflow-hidden" style="max-width:440px; box-shadow: 0 24px 60px rgba(0,0,0,0.25);">
    <div class="px-5 pt-5 pb-4" style="background: linear-gradient(135deg, #B11226, #7a0d1a);">
      <div class="flex items-start justify-between gap-3">
        <div class="flex items-center gap-2.5">
          <div class="w-9 h-9 rounded-full flex items-center justify-center flex-shrink-0" style="background: rgba(255,255,255,0.2);"><i data-lucide="shield-check" class="w-4 h-4 text-white"></i></div>
          <h3 class="text-white font-bold text-sm">Competition Representation &amp; Conduct</h3>
        </div>
        <button type="button" id="conductAckCloseBtn" class="w-9 h-9 rounded-full flex items-center justify-center flex-shrink-0 transition-colors" style="background: rgba(255,255,255,0.2);" aria-label="Close notice">
          <i data-lucide="x" class="w-4 h-4 text-white"></i>
        </button>
      </div>
    </div>
    <div class="px-5 py-4">
      <p class="text-sm text-gray-700 leading-relaxed mb-2">By registering for <span id="conductAckEventTitle" class="font-semibold"></span>, you agree to:</p>
      <ul class="text-xs text-gray-600 leading-relaxed mb-3 flex flex-col gap-1.5 list-disc pl-4">
        <li>Conduct yourself with professionalism and integrity, on and off the competition venue.</li>
        <li>Respect cultural diversity and avoid cultural appropriation, offensive content, or misrepresentation of indigenous traditions.</li>
        <li>Represent BatStateU ARASOF-Nasugbu using only OCA-approved logos, banners, or identifying symbols.</li>
        <li>Understand that plagiarism, disrespect towards other participants/organizers, or unethical behavior leads to disqualification and possible disciplinary action.</li>
      </ul>
      <label class="flex items-start gap-2.5 mb-4 cursor-pointer">
        <input type="checkbox" id="conductAckCheckbox" class="mt-0.5">
        <span class="text-xs text-gray-600">I have read and agree to the Representation Guidelines and Code of Conduct.</span>
      </label>
      <div class="flex gap-3">
        <button type="button" id="conductAckCancelBtn" class="flex-1 py-2.5 rounded-xl text-sm font-medium border border-gray-200 text-gray-600 hover:bg-gray-50">Cancel</button>
        <button type="button" id="conductAckConfirmBtn" disabled class="flex-1 py-2.5 rounded-xl text-sm font-semibold text-white disabled:opacity-40 transition-opacity hover:opacity-90" style="background:#B11226;">Agree &amp; Register</button>
      </div>
    </div>
  </div>
</div>

<div id="toast" class="hidden fixed bottom-6 left-1/2 z-[100] px-5 py-3 rounded-xl text-white text-sm font-medium items-center gap-2" style="transform: translateX(-50%); box-shadow: 0 8px 24px rgba(0,0,0,0.18);">
  <i data-lucide="check-circle" id="toastIcon" class="w-4 h-4"></i>
  <span id="toastMsg"></span>
</div>

<script>
var EVENTS = <?= json_encode($eventsData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
var CSRF_TOKEN = <?= json_encode(csrf_token()) ?>;
var APP_URL = <?= json_encode(APP_URL) ?>;
var IS_STUDENT = <?= $user && $user['role'] === 'student' ? 'true' : 'false' ?>;
var IS_LOGGED_IN = <?= $user ? 'true' : 'false' ?>;
var BANTOG_PRACTICE_LOGIN_URL = @json(route('login', ['section' => 'bantog-rsvp']));
var EVENT_LOGIN_URL = @json(route('login'));
var STATUS_COLORS = { Upcoming: { bg: '#DBEAFE', text: '#1D4ED8' }, Planning: { bg: '#FEF9C3', text: '#92400E' }, Ongoing: { bg: '#DCFCE7', text: '#15803D' }, Completed: { bg: '#F3F4F6', text: '#6B7280' }, Cancelled: { bg: '#F3F4F6', text: '#6B7280' } };

lucide.createIcons();

var state = { search: '', type: 'All', month: 'All Months', status: 'All', listView: false };

function escapeHtml(value) {
  return String(value === null || value === undefined ? '' : value).replace(/[&<>'"]/g, function (character) {
    return { '&':'&amp;', '<':'&lt;', '>':'&gt;', "'":'&#039;', '"':'&quot;' }[character];
  });
}

function hasFilters() { return state.search || state.type !== 'All' || state.month !== 'All Months' || state.status !== 'All'; }
function filteredEvents() {
  var q = state.search.toLowerCase();
  var matches = EVENTS.filter(function (ev) {
    var matchSearch = !q || ev.title.toLowerCase().indexOf(q) !== -1 || ev.location.toLowerCase().indexOf(q) !== -1;
    var matchType = state.type === 'All' || ev.type === state.type;
    var matchMonth = state.month === 'All Months' || ev.month === state.month;
    var matchStatus = state.status === 'All' || ev.status === state.status;
    return matchSearch && matchType && matchMonth && matchStatus;
  });
  var order = document.getElementById('eventSortOrder').value;
  if (order !== 'schedule') {
    var direction = order === 'oldest' ? 1 : -1;
    matches.sort(function (a, b) {
      var dateOrder = a.startDate.localeCompare(b.startDate);
      if (dateOrder) return direction * dateOrder;
      if (Boolean(a.startTime) !== Boolean(b.startTime)) return a.startTime ? -1 : 1;
      return direction * (a.startTime.localeCompare(b.startTime) || a.id - b.id);
    });
  }
  return matches;
}
document.getElementById('eventSortOrder').addEventListener('change', render);

function statusExtraBadge(ev) {
  if (ev.practiceAvailable) return '';
  var registered = ev.myStatus === 'Registered' || ev.myStatus === 'Attended';
  if (registered) return '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold" style="background:#BBF7D0;color:#166534;"><i data-lucide="check" class="w-2.5 h-2.5"></i> Registered</span>';
  if (ev.closingSoon) return '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold" style="background:#FEF3C7;color:#92400E;"><i data-lucide="alarm-clock" class="w-2.5 h-2.5"></i> Closing soon</span>';
  return '';
}
function eventRegistrationSummary(ev, separator) {
  if (ev.practiceAvailable) return ev.practiceRegistered ? 'Practice RSVP confirmed' : 'Practice RSVP open';
  if (ev.practiceRpagOnly) return 'Practice RSVP open to active RPAG';
  if (ev.practiceOpen) return 'Practice RSVP open';
  if (ev.externalJoinUrl) return 'Join on organizer’s site';
  if (ev.registrationReason) return 'Registration closed';
  return ev.registered + (ev.expectedAttendees ? separator + ev.expectedAttendees : '') + ' registered';
}
function eventCardAction(ev) {
  if (ev.practiceAvailable) return ev.practiceRegistered ? 'Manage practice RSVP' : 'Join practice RSVP';
  if (ev.practiceRpagOnly && !IS_LOGGED_IN) return 'Sign in to RSVP';
  if (ev.practiceOpen && !IS_LOGGED_IN) return 'View practice RSVP';
  if (!ev.registrationReason && ev.status === 'Upcoming') {
    if (!IS_LOGGED_IN) return 'View registration';
    if (IS_STUDENT && ev.myStatus === 'Registered') return 'Manage RSVP';
    if (IS_STUDENT && ev.eligible && ev.myStatus !== 'Attended' && ev.myStatus !== 'Absent') return 'Join event';
  }
  return 'View details';
}
function eventCardHtml(ev, idx) {
  var sc = STATUS_COLORS[ev.status] || STATUS_COLORS.Upcoming;
  var delay = Math.min(idx, 8) * 0.05;
  var title = escapeHtml(ev.title), type = escapeHtml(ev.type + (ev.isSampleSchedule ? ' · Sample schedule' : '')), date = escapeHtml(ev.date + (ev.endDate ? ' – ' + ev.endDate : '')), time = escapeHtml(ev.time), location = escapeHtml(ev.location), status = escapeHtml(ev.status === 'Completed' && ev.sourceUrl ? 'Past event' : ev.status);
  var cover = ev.image
    ? '<img src="' + escapeHtml(ev.image) + '" alt="' + escapeHtml(ev.imageAlt || ev.title) + '" decoding="async" loading="' + (idx < 24 ? 'eager' : 'lazy') + '">'
    : '<div class="event-cover-placeholder" aria-hidden="true"><i data-lucide="calendar-days"></i></div>';
  var flags = (ev.requiresTravel ? '<span class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[10px] font-semibold" style="background:#FEF3C7;color:#92400E;"><i data-lucide="plane" class="w-2.5 h-2.5"></i> Travel notice</span>' : '')
    + (ev.requiresTypeName ? '<span class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[10px] font-semibold" style="background:#EDE9FE;color:#6D28D9;"><i data-lucide="shield-check" class="w-2.5 h-2.5"></i> Eligibility required</span>' : '');
  var action = eventCardAction(ev);
  return '<article class="event-card event-card-modern overflow-hidden cursor-pointer group" tabindex="0" role="button" aria-label="' + action + ' for ' + title + '" style="animation-delay:' + delay + 's;" data-id="' + ev.id + '">'
    + '<div class="event-card-media' + (ev.imageIsPoster ? ' event-card-media-poster' : '') + '">' + cover + '<div class="event-date-tile"><strong>' + escapeHtml(ev.day) + '</strong><small>' + escapeHtml(ev.month.slice(0, 3).toUpperCase()) + '</small></div><span class="event-status-pill" style="background:' + sc.bg + ';color:' + sc.text + ';"><span class="w-1.5 h-1.5 rounded-full" style="background:' + sc.text + ';"></span>' + status + '</span></div>'
    + '<div class="event-card-body"><div class="event-card-kicker"><span>' + type + '</span>' + statusExtraBadge(ev) + '</div><h3>' + title + '</h3>'
    + '<div class="event-card-meta"><div><i data-lucide="calendar-clock"></i><span>' + date + (time ? ' &middot; ' + time : '') + '</span></div><div><i data-lucide="map-pin"></i><span>' + (location || (ev.sourceUrl ? 'Venue not published' : 'Venue to be announced')) + '</span></div></div>'
    + '<p class="event-card-invitation">' + escapeHtml(ev.invitation) + '</p>'
    + (flags ? '<div class="event-card-flags">' + flags + '</div>' : '')
    + '<footer class="event-card-footer"><small>' + eventRegistrationSummary(ev, ' of ') + '</small><strong>' + action + ' <i data-lucide="arrow-up-right" class="view-details-arrow" aria-hidden="true"></i></strong></footer></div></article>';
}
function eventListItemHtml(ev, idx) {
  var sc = STATUS_COLORS[ev.status] || STATUS_COLORS.Upcoming;
  var delay = Math.min(idx, 8) * 0.05;
  var title = escapeHtml(ev.title), type = escapeHtml(ev.type + (ev.isSampleSchedule ? ' · Sample schedule' : '')), time = escapeHtml(ev.time), location = escapeHtml(ev.location), status = escapeHtml(ev.status === 'Completed' && ev.sourceUrl ? 'Past event' : ev.status);
  var action = eventCardAction(ev);
  return '<article class="event-card event-list-modern bg-white overflow-hidden cursor-pointer group" tabindex="0" role="button" aria-label="' + action + ' for ' + title + '" style="animation-delay:' + delay + 's;" data-id="' + ev.id + '">'
    + '<div class="flex items-stretch"><div class="w-1 flex-shrink-0" style="background:' + ev.color + ';"></div>'
    + '<div class="w-16 sm:w-20 flex flex-col items-center justify-center py-4 flex-shrink-0 border-r border-gray-50" style="background:#fff7f8;"><span class="text-xl sm:text-2xl font-bold leading-none" style="color:#a21125;">' + escapeHtml(ev.day) + '</span><span class="text-[10px] uppercase tracking-wide text-gray-600 mt-1">' + escapeHtml(ev.month.slice(0, 3)) + '</span></div>'
    + '<div class="flex-1 p-3 sm:p-4 flex flex-col gap-2 min-w-0"><div class="flex items-start justify-between gap-2"><div class="min-w-0 flex-1"><h3 class="font-bold text-sm group-hover:text-red-700 transition-colors truncate" style="color:#1a1a2e;">' + title + '</h3>'
    + '<div class="flex items-center gap-1.5 mt-1 flex-wrap"><span class="text-xs px-2 py-0.5 rounded-full font-medium" style="background:' + sc.bg + ';color:' + sc.text + ';">' + status + '</span><span class="text-xs px-2 py-0.5 rounded-full hidden sm:inline-flex font-medium" style="background:#fff0f2;color:#a21125;">' + type + '</span>'
    + statusExtraBadge(ev)
    + (ev.requiresTravel ? '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold" style="background:#FEF3C7;color:#92400E;"><i data-lucide="plane" class="w-2.5 h-2.5"></i> Off-campus</span>' : '')
    + (ev.requiresTypeName ? '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold" style="background:#EDE9FE;color:#6D28D9;"><i data-lucide="shield-check" class="w-2.5 h-2.5"></i> Restricted</span>' : '') + '</div></div>'
    + '<span class="flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-semibold flex-shrink-0" style="background:#fff0f2;color:#a21125;"><span class="hidden sm:inline">' + (action === 'View details' ? 'View' : action) + '</span><i data-lucide="arrow-up-right" class="view-details-arrow w-3.5 h-3.5" aria-hidden="true"></i></span></div>'
    + '<div class="flex flex-col sm:flex-row sm:flex-wrap gap-y-1 sm:gap-x-4"><span class="flex items-center gap-1 text-xs text-gray-500"><i data-lucide="clock" class="w-3 h-3 flex-shrink-0"></i>' + (time || 'Time not published') + '</span><span class="flex items-center gap-1 text-xs text-gray-500 truncate"><i data-lucide="map-pin" class="w-3 h-3 flex-shrink-0"></i><span class="truncate">' + (location || 'Venue not published') + '</span></span><span class="flex items-center gap-1 text-xs text-gray-500"><i data-lucide="users" class="w-3 h-3 flex-shrink-0"></i>' + eventRegistrationSummary(ev, '/') + '</span></div></div></div></article>';
}

function activateEventCard(id) {
  var event = EVENTS.find(function (item) { return item.id === id; });
  if (!IS_LOGGED_IN && event?.practiceRpagOnly) {
    window.location.assign(BANTOG_PRACTICE_LOGIN_URL);
    return;
  }
  openEventModal(id);
}

function signInForEvent(eventId) {
  var loginUrl = new URL(EVENT_LOGIN_URL, window.location.href);
  loginUrl.searchParams.set('event', eventId);
  window.location.assign(loginUrl);
}

function render() {
  var list = filteredEvents();
  document.getElementById('resultCount').textContent = list.length;
  document.getElementById('clearFiltersLink').classList.toggle('hidden', !hasFilters());

  var gridView = document.getElementById('gridView');
  var listView = document.getElementById('listView');
  var emptyState = document.getElementById('emptyState');

  if (!list.length) {
    emptyState.classList.remove('hidden'); gridView.classList.add('hidden'); listView.classList.add('hidden');
  } else {
    emptyState.classList.add('hidden');
    if (state.listView) {
      gridView.classList.add('hidden'); listView.classList.remove('hidden'); listView.classList.add('flex');
      listView.innerHTML = list.map(eventListItemHtml).join('');
    } else {
      listView.classList.add('hidden'); listView.classList.remove('flex'); gridView.classList.remove('hidden');
      gridView.innerHTML = list.map(eventCardHtml).join('');
    }
  }
  lucide.createIcons();
  document.querySelectorAll('.event-card').forEach(function (card) {
    card.addEventListener('click', function () { activateEventCard(parseInt(card.dataset.id, 10)); });
    card.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); activateEventCard(parseInt(card.dataset.id, 10)); }
    });
  });
}

// Search
document.getElementById('searchInput').addEventListener('input', function () { state.search = this.value; render(); });

// Dropdown filters
function setupDropdown(btnId, dropId, group) {
  var btn = document.getElementById(btnId), drop = document.getElementById(dropId);
  btn.addEventListener('click', function (e) {
    e.stopPropagation();
    document.querySelectorAll('[id$="Dropdown"]').forEach(function (d) { if (d !== drop) d.classList.add('hidden'); });
    drop.classList.toggle('hidden');
  });
}
setupDropdown('typeDropdownBtn', 'typeDropdown', 'type');
setupDropdown('monthDropdownBtn', 'monthDropdown', 'month');
setupDropdown('statusDropdownBtn', 'statusDropdown', 'status');
document.addEventListener('click', function () { document.querySelectorAll('[id$="Dropdown"]').forEach(function (d) { d.classList.add('hidden'); }); });

document.querySelectorAll('.filter-opt').forEach(function (btn) {
  btn.addEventListener('click', function (e) {
    e.stopPropagation();
    state[btn.dataset.group] = btn.dataset.value;
    var btnLabelEl = document.getElementById(btn.dataset.group + 'DropdownBtn').querySelector('span');
    var isActive = btn.dataset.value !== 'All' && btn.dataset.value !== 'All Months';
    btnLabelEl.textContent = isActive ? btn.dataset.value : (btn.dataset.group === 'month' ? 'Month' : btn.dataset.group.charAt(0).toUpperCase() + btn.dataset.group.slice(1));
    var dropdownBtn = document.getElementById(btn.dataset.group + 'DropdownBtn');
    dropdownBtn.style.background = isActive ? '#B11226' : '#F9FAFB';
    dropdownBtn.style.borderColor = isActive ? '#B11226' : '#E5E7EB';
    dropdownBtn.style.color = isActive ? '#fff' : '#374151';
    var dropdownIcon = dropdownBtn.querySelector('svg, i');
    if (dropdownIcon) dropdownIcon.style.color = isActive ? '#fff' : '#9CA3AF';
    document.querySelectorAll('#' + btn.dataset.group + 'Dropdown .filter-opt').forEach(function (opt) {
      opt.classList.toggle('is-active', opt === btn);
    });
    document.getElementById(btn.dataset.group + 'Dropdown').classList.add('hidden');
    render();
  });
});

function clearFilters() {
  state = { search: '', type: 'All', month: 'All Months', status: 'All', listView: state.listView };
  document.getElementById('searchInput').value = '';
  ['type', 'month', 'status'].forEach(function (g) {
    var btn = document.getElementById(g + 'DropdownBtn');
    btn.querySelector('span').textContent = g === 'month' ? 'Month' : g.charAt(0).toUpperCase() + g.slice(1);
    btn.style.background = '#F9FAFB'; btn.style.borderColor = '#E5E7EB'; btn.style.color = '#374151';
    var clearIcon = btn.querySelector('svg, i');
    if (clearIcon) clearIcon.style.color = '#9CA3AF';
    document.querySelectorAll('#' + g + 'Dropdown .filter-opt').forEach(function (opt) {
      opt.classList.toggle('is-active', opt.dataset.value === 'All' || opt.dataset.value === 'All Months');
    });
  });
  render();
}
document.getElementById('clearFiltersLink').addEventListener('click', clearFilters);
document.getElementById('clearFiltersEmptyBtn').addEventListener('click', clearFilters);

// View toggle
document.getElementById('gridViewBtn').addEventListener('click', function () {
  state.listView = false;
  this.style.background = '#B11226'; this.style.color = '#fff';
  var lb = document.getElementById('listViewBtn'); lb.style.background = ''; lb.style.color = '#6B7280';
  render();
});
document.getElementById('listViewBtn').addEventListener('click', function () {
  state.listView = true;
  this.style.background = '#B11226'; this.style.color = '#fff';
  var gb = document.getElementById('gridViewBtn'); gb.style.background = ''; gb.style.color = '#6B7280';
  render();
});

// ---------- Event detail modal ----------
var eventModal = document.getElementById('eventModal');
var currentEventId = null;
var eventModalReturnFocus = null;
var eventModalPreviousOverflow = "";
function openEventModal(id) {
  var ev = EVENTS.find(function (e) { return e.id === id; });
  if (!ev) return;
  currentEventId = id;
  if (eventModal.classList.contains("hidden")) {
    eventModalReturnFocus = document.activeElement;
    eventModalPreviousOverflow = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    document.body.classList.add("event-dialog-open");
  }
  var sc = STATUS_COLORS[ev.status] || STATUS_COLORS.Upcoming;
  var modalImage = document.getElementById('modalImage');
  modalImage.hidden = !ev.image;
  document.getElementById('modalCoverPlaceholder').hidden = !!ev.image;
  if (ev.image) {
    modalImage.src = ev.image;
    modalImage.alt = ev.imageAlt || ev.title;
  } else {
    modalImage.removeAttribute('src');
    modalImage.alt = '';
  }
  var photoCredit = document.getElementById('modalPhotoCredit');
  photoCredit.textContent = ev.imageCredit || '';
  if (ev.imageSource) photoCredit.href = ev.imageSource;
  else photoCredit.removeAttribute('href');
  photoCredit.hidden = !ev.imageCredit;
  document.getElementById('modalTitle').textContent = ev.title;
  document.getElementById('modalStatusBadge').innerHTML = '<span class="w-1.5 h-1.5 rounded-full inline-block mr-1.5" style="background:' + sc.text + ';"></span>' + (ev.status === 'Completed' && ev.sourceUrl ? 'Past event' : ev.status);
  document.getElementById('modalStatusBadge').style.background = sc.bg;
  document.getElementById('modalStatusBadge').style.color = sc.text;
  document.getElementById('modalTypeTag').textContent = ev.type + (ev.isSampleSchedule ? ' · Sample schedule' : '');
  document.getElementById('modalTypeTag').style.background = ev.color + '18';
  document.getElementById('modalTypeTag').style.color = ev.color;
  document.getElementById('modalTravelBadge').classList.toggle('hidden', !ev.requiresTravel);
  document.getElementById('modalTravelBadge').classList.toggle('flex', !!ev.requiresTravel);
  document.getElementById('modalRestrictedBadge').classList.toggle('hidden', !ev.requiresTypeName);
  document.getElementById('modalRestrictedBadge').classList.toggle('flex', !!ev.requiresTypeName);
  document.getElementById('modalRestrictedBadgeText').textContent = ev.requiresTypeName ? ('Approved ' + ev.requiresTypeName + ' only') : '';
  document.getElementById('modalDescription').textContent = ev.description;
  var officialSource = document.getElementById('modalOfficialSource');
  var hasOfficialSource = !!ev.sourceUrl && /^https?:\/\//i.test(ev.sourceUrl);
  officialSource.classList.toggle('hidden', !hasOfficialSource);
  var officialSourceLink = document.getElementById('modalOfficialSourceLink');
  if (hasOfficialSource) officialSourceLink.href = ev.sourceUrl;
  else officialSourceLink.removeAttribute('href');
  document.getElementById('modalOfficialSourceNote').textContent = ev.sourceNote || '';
  var registrationNote = document.getElementById('modalRegistrationReason');
  registrationNote.textContent = ev.registrationDeadline
    ? (ev.practiceOpen ? 'Practice RSVP' : 'RSVP') + ' closes on ' + ev.registrationDeadline + ' at 11:59 PM (Philippine time).'
    : ev.registrationReason || '';
  registrationNote.classList.toggle('hidden', !registrationNote.textContent);
  document.querySelector('.event-benefits-more').open = false;
  document.querySelector('.event-detail-benefits').open = false;
  document.getElementById('modalStudentSupport').innerHTML = (ev.studentSupport || []).map(function (item) {
    return '<article><strong>' + escapeHtml(item.title) + '</strong><p>' + escapeHtml(item.text) + '</p></article>';
  }).join('');
  document.querySelector('.event-detail-body').scrollTop = 0;
  var hasResult = ev.status === 'Completed' && !!ev.competitionResult;
  document.getElementById('modalResultBox').classList.toggle('hidden', !hasResult);
  if (hasResult) document.getElementById('modalResultText').textContent = ev.competitionResult;
  lucide.createIcons();

  var metaFields = [
    ['calendar', 'Date', ev.date + (ev.endDate ? ' – ' + ev.endDate : '')],
    ['clock', 'Time', ev.time || 'Not published'],
    ['map-pin', 'Venue', ev.location || 'Not published'],
    ['users', 'Participation', ev.practiceOpen ? 'Practice RSVP' : ev.externalJoinUrl ? 'Through the organizer' : (ev.registrationReason ? 'Closed' : ev.registered + ' registered' + (ev.expectedAttendees > 0 ? ' · ' + ev.expectedAttendees + ' expected' : ''))],
    ['tag', 'Audience', ev.audience],
  ];
  document.getElementById('modalMetaGrid').innerHTML = metaFields.map(function (f) {
    return '<div class="event-detail-meta-item">'
      + '<span class="event-detail-meta-icon" style="background:' + ev.color + '15;"><i data-lucide="' + f[0] + '" style="color:' + ev.color + ';"></i></span>'
      + '<span class="event-detail-meta-copy"><small>' + escapeHtml(f[1]) + '</small><strong>' + escapeHtml(f[2] || 'Not specified') + '</strong></span>'
      + '</div>';
  }).join('');

  eventModal.dataset.eventId = String(ev.id);
  updateModalCta(ev);
  updatePracticeRsvp(ev);
  eventModal.classList.remove('hidden'); eventModal.classList.add('flex');
  requestAnimationFrame(function () { eventModal.classList.add('is-open'); document.getElementById('modalCloseBtn').focus({preventScroll:true}); });
  lucide.createIcons();
}
function closeEventModal() {
  eventModal.classList.remove('is-open');
  setTimeout(function () { eventModal.classList.add('hidden'); eventModal.classList.remove('flex'); document.body.style.overflow = eventModalPreviousOverflow; document.body.classList.remove("event-dialog-open"); if(eventModalReturnFocus && eventModalReturnFocus.isConnected) eventModalReturnFocus.focus({preventScroll:true}); }, 300);
}
function updateJoinRequirements(ev, rsvpOpen) {
  var requirements = [];
  if (ev.practiceOpen) {
    requirements.push('Use your student account for Practice RSVP.');
    if (ev.practiceRpagOnly) requirements.push('Have an active RPAG membership for BANTOG Practice RSVP.');
  } else if (ev.externalJoinUrl) {
    requirements.push('Follow the registration requirements on the organizer’s site.');
  } else if (rsvpOpen) {
    requirements.push('Sign in with an active student account.');
    if (ev.requiresTypeName) requirements.push('Have an approved ' + ev.requiresTypeName + ' application.');
    if (ev.isCompetition) requirements.push('Acknowledge the Representation Guidelines and Code of Conduct.');
    if (ev.requiresTravel) requirements.push('Confirm the off-campus travel acknowledgment.');
  }

  var items = requirements.map(function (requirement) {
    var item = document.createElement('li');
    item.textContent = requirement;
    return item;
  });
  document.getElementById('eventJoinRequirementsList').replaceChildren(...items);
  document.getElementById('eventJoinRequirements').hidden = items.length === 0;
}
function updateModalCta(ev) {
  var btn = document.getElementById('modalCtaBtn');
  var label = document.getElementById('modalCtaLabel');
  var rsvpOpen = ev.status === 'Upcoming' && !ev.registrationReason;
  updateJoinRequirements(ev, rsvpOpen);
  var qrLink = document.getElementById('modalCheckinQrLink');
  if (qrLink) {
    var checkinOpen = ev.status === 'Upcoming' || ev.status === 'Ongoing';
    qrLink.classList.toggle('hidden', !checkinOpen || ev.myStatus !== 'Registered');
  }
  btn.disabled = false;
  btn.style.opacity = '1';
  btn.onclick = null;
  if (ev.practiceAvailable) {
    label.textContent = ev.practiceRegistered ? 'Cancel practice RSVP' : 'Join practice RSVP';
    btn.onclick = function () { doRsvp(ev.id, ev.practiceRegistered ? 'cancel' : 'register', false, false, true); };
  } else if (ev.practiceRpagOnly) {
    label.textContent = IS_LOGGED_IN ? 'Active RPAG members only' : 'Sign in for RPAG practice';
    btn.disabled = IS_LOGGED_IN;
    btn.style.opacity = IS_LOGGED_IN ? '0.65' : '1';
    if (!IS_LOGGED_IN) btn.onclick = function () { window.location.assign(BANTOG_PRACTICE_LOGIN_URL); };
  } else if (ev.practiceOpen && !IS_LOGGED_IN) {
    label.textContent = 'Sign in for Practice RSVP';
    btn.onclick = function () {
      var loginUrl = new URL(EVENT_LOGIN_URL, window.location.href);
      loginUrl.searchParams.set('practice', ev.practiceSource);
      window.location.assign(loginUrl);
    };
  } else if (ev.externalJoinUrl) {
    label.textContent = 'Join on organizer’s site';
    btn.onclick = function () { window.open(ev.externalJoinUrl, '_blank', 'noopener,noreferrer'); };
  } else if (ev.practiceOpen) {
    label.textContent = 'Student practice RSVP only';
    btn.disabled = true;
  } else if (!rsvpOpen) {
    label.textContent = ev.status === 'Planning' ? 'RSVP Not Yet Open' : 'Registration closed';
    btn.disabled = true; btn.style.opacity = '0.65';
  } else if (!IS_LOGGED_IN) {
    label.textContent = 'Sign in to RSVP';
    btn.onclick = function () { signInForEvent(ev.id); };
  } else if (!IS_STUDENT) {
    label.textContent = 'Add to calendar';
  } else if (ev.myStatus === 'Attended' || ev.myStatus === 'Absent') {
    label.textContent = 'Attendance Finalized';
    btn.disabled = true; btn.style.opacity = '0.5';
  } else if (ev.myStatus === 'Registered' && rsvpOpen) {
    label.textContent = "You're Registered — Cancel";
    btn.onclick = function () { doRsvp(ev.id, 'cancel', false); };
  } else if (!ev.eligible) {
    label.textContent = 'Approved ' + ev.requiresTypeName + ' applicants only';
    btn.disabled = true; btn.style.opacity = '0.5';
  } else if (ev.isCompetition) {
    // Competition conduct acknowledgment gates first; if the event is also
    // off-campus, the travel acknowledgment follows once conduct is agreed to.
    label.textContent = 'Join this event';
    btn.onclick = function () { openConductAck(ev); };
  } else if (ev.requiresTravel) {
    label.textContent = 'Join this event';
    btn.onclick = function () { openTravelAck(ev); };
  } else {
    label.textContent = 'Join this event';
    btn.onclick = function () { doRsvp(ev.id, 'register', false, false); };
  }
}

function updatePracticeRsvp(ev) {
  var panel = document.getElementById('modalRsvpPractice');
  if (!panel) return;
  panel.classList.toggle('hidden', !ev.practiceAvailable);
  if (!ev.practiceAvailable) return;

  document.getElementById('modalPracticeNote').textContent = ev.practiceRpagOnly
    ? 'Practice RSVP does not change your attendance.'
    : 'Practice RSVP is saved for this session only. It does not change your attendance.';
  document.getElementById('modalPracticeStatus').textContent = ev.practiceRegistered ? 'Practice RSVP confirmed.' : '';
}

var toastTimer = null;
var toastHideTimer = null;
function showToast(message, type) {
  var el = document.getElementById('toast');
  var colors = { success: '#22C55E', error: '#EF4444', info: '#3B82F6' };
  var icons = { success: 'check-circle', error: 'x-circle', info: 'alert-circle' };
  el.style.background = colors[type || 'success'];
  document.getElementById('toastIcon').setAttribute('data-lucide', icons[type || 'success']);
  document.getElementById('toastMsg').textContent = message;
  if (toastTimer) clearTimeout(toastTimer);
  if (toastHideTimer) clearTimeout(toastHideTimer);
  el.classList.remove('hidden'); el.classList.add('flex');
  lucide.createIcons();
  requestAnimationFrame(function () { el.classList.add('is-open'); });
  toastTimer = setTimeout(function () {
    el.classList.remove('is-open');
    toastHideTimer = setTimeout(function () { el.classList.add('hidden'); el.classList.remove('flex'); }, 300);
  }, 3000);
}
function doRsvp(eventId, action, travelAcknowledged, conductAcknowledged, practice) {
  var btn = document.getElementById('modalCtaBtn');
  var label = document.getElementById('modalCtaLabel');
  var originalLabel = label.textContent;
  btn.disabled = true;
  label.textContent = action === 'register' ? 'Registering…' : 'Cancelling…';
  fetch(APP_URL + '/events/rsvp', {
    method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
    body: JSON.stringify({ csrf_token: CSRF_TOKEN, event_id: eventId, action: action, travel_acknowledged: !!travelAcknowledged, conduct_acknowledged: !!conductAcknowledged, practice: !!practice }),
  }).then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); })
    .then(function (res) {
      if (!res.ok) {
        showToast(res.data.error || 'Something went wrong.', 'error');
        if (eventModal.dataset.eventId === String(eventId)) {
          btn.disabled = false; label.textContent = originalLabel;
        }
        return;
      }
      var ev = EVENTS.find(function (e) { return e.id === eventId; });
      if (practice) {
        ev.practiceRegistered = res.data.registered;
        if (eventModal.dataset.eventId === String(eventId)) {
          updateModalCta(ev);
          updatePracticeRsvp(ev);
        }
        showToast(ev.practiceRegistered ? 'Practice RSVP confirmed.' : 'Practice RSVP cancelled.', 'success');
        render();
        return;
      }
      if (action === 'register') { ev.myStatus = 'Registered'; ev.registered += 1; showToast("You're registered for this event.", 'success'); }
      else { if (ev.myStatus === 'Registered' || ev.myStatus === 'Attended') ev.registered = Math.max(0, ev.registered - 1); ev.myStatus = null; showToast('Your RSVP has been cancelled.', 'info'); }
      updateModalCta(ev);
      render();
    })
    .catch(function () {
      showToast('Network error. Please try again.', 'error');
      if (eventModal.dataset.eventId === String(eventId)) {
        btn.disabled = false; label.textContent = originalLabel;
      }
    });
}

// Off-campus/inter-campus events route through this acknowledgment step
// instead of registering immediately (server-side gate lives in rsvp_action.php).
var travelAckModal = document.getElementById('travelAckModal');
var travelAckBackdrop = document.getElementById('travelAckBackdrop');
var travelAckCheckbox = document.getElementById('travelAckCheckbox');
var travelAckConfirmBtn = document.getElementById('travelAckConfirmBtn');
var pendingTravelEvent = null;
function openTravelAck(ev) {
  pendingTravelEvent = ev;
  document.getElementById('travelAckEventTitle').textContent = ev.title;
  document.getElementById('travelAckLocation').textContent = ev.location || 'an off-site venue';
  travelAckCheckbox.checked = false;
  travelAckConfirmBtn.disabled = true;
  travelAckModal.classList.remove('hidden'); travelAckModal.classList.add('flex');
  travelAckBackdrop.classList.remove('hidden');
  requestAnimationFrame(function () { travelAckModal.classList.add('is-open'); travelAckBackdrop.classList.add('is-open'); });
}
function closeTravelAck() {
  pendingTravelEvent = null;
  travelAckModal.classList.remove('is-open'); travelAckBackdrop.classList.remove('is-open');
  setTimeout(function () {
    travelAckModal.classList.add('hidden'); travelAckModal.classList.remove('flex');
    travelAckBackdrop.classList.add('hidden');
  }, 250);
}
travelAckCheckbox.addEventListener('change', function () { travelAckConfirmBtn.disabled = !travelAckCheckbox.checked; });
document.getElementById('travelAckCancelBtn').addEventListener('click', closeTravelAck);
document.getElementById('travelAckCloseBtn').addEventListener('click', closeTravelAck);
travelAckBackdrop.addEventListener('click', closeTravelAck);
travelAckConfirmBtn.addEventListener('click', function () {
  var ev = pendingTravelEvent;
  closeTravelAck();
  if (ev) doRsvp(ev.id, 'register', true, !!ev.isCompetition);
});

// Competition events route through this acknowledgment first (Art. XII Sec.
// 47/49); off-campus competitions then chain into the travel acknowledgment.
var conductAckModal = document.getElementById('conductAckModal');
var conductAckBackdrop = document.getElementById('conductAckBackdrop');
var conductAckCheckbox = document.getElementById('conductAckCheckbox');
var conductAckConfirmBtn = document.getElementById('conductAckConfirmBtn');
var pendingConductEvent = null;
function openConductAck(ev) {
  pendingConductEvent = ev;
  document.getElementById('conductAckEventTitle').textContent = ev.title;
  conductAckCheckbox.checked = false;
  conductAckConfirmBtn.disabled = true;
  conductAckModal.classList.remove('hidden'); conductAckModal.classList.add('flex');
  conductAckBackdrop.classList.remove('hidden');
  requestAnimationFrame(function () { conductAckModal.classList.add('is-open'); conductAckBackdrop.classList.add('is-open'); });
}
function closeConductAck() {
  pendingConductEvent = null;
  conductAckModal.classList.remove('is-open'); conductAckBackdrop.classList.remove('is-open');
  setTimeout(function () {
    conductAckModal.classList.add('hidden'); conductAckModal.classList.remove('flex');
    conductAckBackdrop.classList.add('hidden');
  }, 250);
}
conductAckCheckbox.addEventListener('change', function () { conductAckConfirmBtn.disabled = !conductAckCheckbox.checked; });
document.getElementById('conductAckCancelBtn').addEventListener('click', closeConductAck);
document.getElementById('conductAckCloseBtn').addEventListener('click', closeConductAck);
conductAckBackdrop.addEventListener('click', closeConductAck);
conductAckConfirmBtn.addEventListener('click', function () {
  var ev = pendingConductEvent;
  closeConductAck();
  if (!ev) return;
  if (ev.requiresTravel) { openTravelAck(ev); } else { doRsvp(ev.id, 'register', false, true); }
});

document.getElementById('modalCloseBtn').addEventListener('click', closeEventModal);
document.addEventListener('keydown', function (event) {
  if (!eventModal.classList.contains('is-open')) return;
  if (!document.getElementById('travelAckModal').classList.contains('hidden') || !document.getElementById('conductAckModal').classList.contains('hidden')) return;
  if (event.key === 'Escape') { event.preventDefault(); closeEventModal(); return; }
  if (event.key !== 'Tab') return;
  var items = Array.from(eventModal.querySelectorAll('a[href],button:not([disabled]),summary')).filter(function(el){return el.getClientRects().length;});
  var first = items[0], last = items[items.length - 1];
  if (event.shiftKey && (document.activeElement === first || !eventModal.contains(document.activeElement))) {event.preventDefault(); last.focus();}
  else if (!event.shiftKey && (document.activeElement === last || !eventModal.contains(document.activeElement))) {event.preventDefault(); first.focus();}
});
eventModal.addEventListener('click', function (e) { if (e.target === eventModal) closeEventModal(); });

document.querySelectorAll('.ev-input').forEach(function (el) {
  el.addEventListener('focus', function () { el.style.borderColor = '#B11226'; });
  el.addEventListener('blur', function () { el.style.borderColor = '#e5e7eb'; });
});

// Keep public navigation visible while browsing the calendar.
var scrollProgressBar = document.getElementById('scrollProgressBar');
var eventsNav = document.getElementById('eventsNav');
var eventsNavPill = document.getElementById('eventsNavPill');
var progressTicking = false;
function updateScrollProgress() {
  var scrollTop = window.scrollY || document.documentElement.scrollTop;
  var docHeight = document.documentElement.scrollHeight - window.innerHeight;
  var pct = docHeight > 0 ? Math.min(100, Math.max(0, (scrollTop / docHeight) * 100)) : 0;
  scrollProgressBar.style.width = pct + '%';
  if (eventsNavPill) eventsNavPill.classList.toggle('is-scrolled', scrollTop > 40);
  if (eventsNav) eventsNav.classList.remove('nav-hidden');
  progressTicking = false;
}
window.addEventListener('scroll', function () {
  if (!progressTicking) {
    requestAnimationFrame(updateScrollProgress);
    progressTicking = true;
  }
}, { passive: true });
updateScrollProgress();

var eventsNavProfileBtn = document.getElementById('eventsNavProfileBtn');
var eventsNavProfileDropdown = document.getElementById('eventsNavProfileDropdown');
if (eventsNavProfileBtn && eventsNavProfileDropdown) {
  function closeEventsProfileMenu() {
    eventsNavProfileDropdown.classList.add('hidden');
    eventsNavProfileBtn.setAttribute('aria-expanded', 'false');
  }
  eventsNavProfileBtn.addEventListener('click', function (event) {
    event.stopPropagation();
    var willOpen = eventsNavProfileDropdown.classList.contains('hidden');
    eventsNavProfileDropdown.classList.toggle('hidden', !willOpen);
    eventsNavProfileBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    if (willOpen) lucide.createIcons();
  });
  eventsNavProfileDropdown.addEventListener('click', function (event) { event.stopPropagation(); });
  document.addEventListener('click', closeEventsProfileMenu);
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      closeEventsProfileMenu();
      eventsNavProfileBtn.focus();
    }
  });
}

render();
var eventQuery = new URLSearchParams(window.location.search);
var practiceSource = eventQuery.get('practice');
if (practiceSource) {
  var featuredPracticeSource = @json(\App\Services\EventRegistration::DEFENSE_FEATURED_SOURCE);
  var practiceEvent = practiceSource === '1'
    ? EVENTS.find(function (event) { return event.practiceAvailable && event.practiceSource === featuredPracticeSource; })
      || EVENTS.find(function (event) { return event.practiceAvailable; })
    : EVENTS.find(function (event) { return event.practiceSource === practiceSource; });
  if (practiceEvent) openEventModal(practiceEvent.id);
} else if (eventQuery.has('event')) {
  var linkedEvent = EVENTS.find(function (event) { return String(event.id) === eventQuery.get('event'); });
  if (linkedEvent) openEventModal(linkedEvent.id);
}
</script>

@include('partials.ask_spartan_widget')

</body>
</html>
