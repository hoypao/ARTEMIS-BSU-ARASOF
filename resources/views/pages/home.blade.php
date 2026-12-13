<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e(APP_NAME) ?> &middot; BatStateU ARASOF-Nasugbu OCA</title>
<link rel="manifest" href="<?= APP_URL ?>/manifest.json">
<link rel="apple-touch-icon" href="<?= APP_URL ?>/assets/images/bsulogo.jpg">
<meta name="theme-color" content="#B11226">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/tailwind.css">
<script src="<?= APP_URL ?>/assets/js/lucide.js"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/modern.css?v=<?= filemtime(public_path('assets/css/modern.css')) ?>">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/public-floating-nav.css?v=<?= filemtime(public_path('assets/css/public-floating-nav.css')) ?>">
<script src="<?= APP_URL ?>/assets/js/public-nav-glass.js?v=<?= filemtime(public_path('assets/js/public-nav-glass.js')) ?>" defer></script>
<style>
  #bsuHymnWrap iframe { position:absolute; inset:0; width:100%; height:100%; border:0; pointer-events:none; }
  body { font-family: 'Inter', system-ui, sans-serif; }
  h1, h2 { font-family: 'Inter', system-ui, sans-serif; letter-spacing: -0.01em; text-wrap: balance; }
  :is(#watch, #about, #services, #announcements, #siteFooter) { scroll-margin-top: 84px; }
  h2 { letter-spacing: -0.02em; }

  /* Hero slide crossfade — only the incoming slide ever fades (0→1), stacked on
     top via z-index. Outgoing slides stay at opacity:1 underneath and are simply
     covered, never fading themselves down — this keeps combined coverage at a
     constant 100% throughout the transition, so nothing bright behind the
     images (the decorative blur blobs) can flash through mid-fade. */
  /* Keep slideshow layers inside their own stacking context. Their increasing
     z-index must never overtake the hero copy and portal links. */
  #heroSection { isolation:isolate; }
  .hero-background { z-index:0; isolation:isolate; pointer-events:none; }
  .hero-slide { position: absolute; inset: 0; opacity: 0; z-index: 0; transition: opacity 1.6s var(--ease-out-soft); }
  .hero-slide.is-active { opacity: 1; z-index: 1; }
  /* Diagonal wash reads fine on a wide desktop hero (top-left and bottom-right
     are far apart); on a tall narrow mobile hero the same angle barely rotates
     across the viewport and leaves the photo too exposed behind the CTAs, so
     mobile gets a flatter top-to-bottom wash that stays dark all the way down. */
  .hero-overlay { background: linear-gradient(135deg, rgba(177,18,38,0.92) 0%, rgba(30,10,15,0.85) 60%, rgba(0,0,0,0.5) 100%); }
  @media (max-width: 767px) {
    .hero-overlay { background: linear-gradient(180deg, rgba(177,18,38,0.90) 0%, rgba(45,10,16,0.88) 45%, rgba(20,6,10,0.86) 100%); }
  }
  /* Grid-stack all copy slides in the same cell so container height is constant
     (max of all three) regardless of which one is active — prevents the
     buttons/dots below from jumping when slide text length changes. */
  .hero-copy-slides { display: grid; }
  .hero-copy-slide { grid-row: 1; grid-column: 1; opacity: 0; visibility: hidden; pointer-events: none; transition: opacity 0.5s var(--ease-out-soft); align-self: start; }
  .hero-copy-slide.is-active { opacity: 1; visibility: visible; pointer-events: auto; }
  .hero-dot { width: 6px; height: 6px; border-radius: 999px; background: rgba(255,255,255,0.35); transition: width 0.35s var(--ease-out-soft), background 0.35s var(--ease-out-soft); cursor: pointer; }
  .hero-dot.is-active { width: 22px; background: #D4AF37; }

  .service-card { position:relative; }

  /* Film-grain texture — adds a touch of editorial depth to the hero photography
     without darkening or muddying it (mix-blend-mode: overlay + very low opacity). */
  .grain-overlay {
    position: absolute; inset: 0; z-index: 3; opacity: 0.05; mix-blend-mode: overlay; pointer-events: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='180' height='180'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='2' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E");
  }

  /* Hide the native scrollbar while keeping scroll behavior */
  html, body { scrollbar-width: none; -ms-overflow-style: none; }
  html::-webkit-scrollbar, body::-webkit-scrollbar { display: none; width: 0; height: 0; }

  /* Scroll progress bar — sits above the floating nav, fills with scroll depth */
  #scrollProgressBar { position: fixed; top: 0; left: 0; height: 6px; width: 0%; z-index: 60; background: #B11226; transition: width 0.1s linear; pointer-events: none; }

  /* Bottom-sheet / drawer fade+rise */
  #eventPeekBackdrop { z-index: 90; transition: opacity 0.3s var(--ease-out-soft); opacity: 0; }
  #eventPeekBackdrop.is-open { opacity: 1; }
  #eventPeek { z-index: 91; transition: transform 0.35s var(--ease-out-soft), opacity 0.35s var(--ease-out-soft); transform: translateY(24px); opacity: 0; }
  #eventPeek.is-open { transform: translateY(0); opacity: 1; }
  html:has(#eventPeek.is-open) { overflow: hidden; }

  /* Keep the hero slideshow still for visitors who prefer reduced motion. */
  @media (prefers-reduced-motion: reduce) {
    .hero-slide, .hero-copy-slide { transition: none !important; }
  }

  /* Hero copy and actions only; existing photos, overlays and slide behavior remain. */
  #heroSection .hero-copy { max-width:760px; }
  #heroSection .hero-kicker { margin-bottom:22px; padding:8px 13px; border-radius:9px; font-size:.67rem; font-weight:600; letter-spacing:.015em; }
  #heroSection .hero-title { margin-bottom:17px; font-size:clamp(3.5rem,7.2vw,6rem); font-weight:800; line-height:.98; letter-spacing:-.055em; }
  #heroSection .hero-subtitle { max-width:620px; margin-bottom:13px; color:#fff !important; font-size:clamp(1.15rem,2.25vw,1.65rem); font-weight:600; line-height:1.35; letter-spacing:-.025em; }
  #heroSection .hero-description { max-width:520px; margin-bottom:0; color:rgba(255,255,255,.76); font-size:.9rem; line-height:1.8; }
  .hero-actions { display:flex; flex-wrap:wrap; gap:12px; margin-top:30px; }
  .hero-action { display:inline-flex; align-items:center; justify-content:center; gap:14px; min-height:48px; padding:13px 23px; border:1px solid transparent; border-radius:11px; font-size:.78rem; line-height:1.3; font-weight:700; transition:transform .2s ease,background .2s ease,box-shadow .2s ease; }
  .hero-action svg { width:16px; height:16px; }
  .hero-action-primary { color:#4b3317; background:linear-gradient(135deg,#f2d574,#ddba49); box-shadow:0 8px 22px -14px rgba(238,192,63,.65); }
  .hero-action-primary:hover { background:#f4da89; transform:translateY(-2px); }
  .hero-action-secondary { color:#fff; border-color:rgba(255,255,255,.34); background:rgba(255,255,255,.06); backdrop-filter:blur(10px); }
  .hero-action-secondary:hover { background:rgba(255,255,255,.14); transform:translateY(-2px); }
  .hero-track-link { display:flex; flex-wrap:wrap; align-items:center; gap:5px; margin-top:17px; color:rgba(255,255,255,.5); font-size:.68rem; line-height:1.6; }
  .hero-track-link a { display:inline-flex; align-items:center; gap:6px; color:rgba(255,255,255,.85); }
  .hero-track-link a:hover { color:#f2d574; }
  .hero-track-link svg { width:12px; height:12px; }
  #heroSection :is(.hero-action,.hero-track-link a):focus-visible { outline:2px solid #f2d574 !important; outline-offset:5px; }
  #heroDots { margin-top:24px; }
  @media (max-width:639px) { #heroSection .hero-kicker { max-width:100%; font-size:.58rem; padding:8px 10px; gap:6px; } #heroSection .hero-description { font-size:.82rem; } .hero-actions { gap:10px; margin-top:25px; } .hero-action { min-height:46px; padding:12px 17px; font-size:.72rem; } }
  @media (max-width:359px) { .hero-actions { flex-direction:column; } .hero-action { width:100%; } }
  @media (prefers-reduced-motion:reduce) { .hero-action { transition:none; } .hero-action:hover { transform:none; } }

  .campus-story { padding:42px 0 56px; }
  .campus-story-container { width:calc(100% - 48px); max-width:1152px; margin-inline:auto; }
  .campus-story-heading { max-width:850px; margin:0 auto 27px; text-align:center; }
  .campus-story-heading > span { display:block; color:#a41d35; font-size:.6rem; font-weight:750; letter-spacing:.12em; }
  .campus-story-heading h2 { margin:10px 0 14px; color:#242438; font-size:clamp(1.6rem,3vw,2.25rem); font-weight:750; line-height:1.2; letter-spacing:-.025em; }
  .campus-story-heading > p { max-width:720px; margin-inline:auto; color:#7c7b87; font-size:.84rem; line-height:1.85; }
  .campus-story #bsuHymnWrap { aspect-ratio:16/9; border:1px solid #eee3d2; border-radius:18px; background:#191623; box-shadow:0 18px 45px -28px rgba(35,26,33,.4); }
  .campus-story-info { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:30px; margin-top:28px; }
  .campus-story-info > div { display:flex; align-items:flex-start; gap:11px; }
  .campus-story-info > div > svg { width:19px; height:19px; flex:0 0 19px; margin-top:2px; color:#aa1b35; }
  .campus-story-info h3 { color:#3a3743; font-size:.79rem; font-weight:700; line-height:1.5; }
  .campus-story-info p { margin-top:5px; color:#8b8590; font-size:.73rem; line-height:1.75; }
  .campus-story-link { display:flex; align-items:center; justify-content:center; gap:8px; width:fit-content; margin:25px auto 0; color:#a51c35; font-size:.73rem; font-weight:700; }
  .campus-story-link svg { width:14px; height:14px; }
  .campus-story-link:focus-visible { outline:2px solid #a51c35 !important; outline-offset:5px; }
  @media (max-width:767px) { .campus-story { padding:30px 0 38px; } .campus-story-container { width:calc(100% - 32px); } .campus-story-heading { margin-bottom:22px; } .campus-story-heading > p { font-size:.78rem; } .campus-story-info { grid-template-columns:1fr; gap:18px; margin-top:23px; } .campus-story #bsuHymnWrap { border-radius:12px; } }

  .about-gallery { min-width:0; }
  .about-gallery-viewport { position:relative; overflow:hidden; border-radius:18px; background:#f2ece8; box-shadow:0 18px 38px -28px rgba(55,22,37,.55); }
  .about-gallery-image-button { position:relative; display:block; width:100%; height:320px; overflow:hidden; border:0; background:transparent; cursor:pointer; }
  .about-gallery-image-button:disabled { cursor:default; }
  .about-gallery-photo { position:absolute; inset:0; width:100%; height:100%; object-fit:cover; opacity:0; transform:scale(1.035); transition:opacity .45s ease,transform .65s ease; pointer-events:none; }
  .about-gallery-photo.is-active { opacity:1; transform:scale(1); }
  .about-gallery-arrows { position:absolute; right:15px; bottom:15px; display:flex; gap:7px; }
  .about-gallery-arrows button { display:grid; place-items:center; width:36px; height:36px; border:1px solid rgba(255,255,255,.65); border-radius:50%; color:#8b1730; background:rgba(255,255,255,.9); backdrop-filter:blur(10px); }
  .about-gallery-arrows svg { width:16px; height:16px; }
  .about-gallery-count { position:absolute; top:14px; right:14px; padding:5px 9px; border:1px solid rgba(255,255,255,.25); border-radius:7px; color:#fff; background:rgba(35,17,28,.4); backdrop-filter:blur(10px); font-size:.61rem; pointer-events:none; }
  .about-gallery-footer { display:flex; justify-content:space-between; align-items:center; gap:16px; margin-top:13px; }
  .about-gallery-footer p { min-width:0; overflow-wrap:anywhere; color:#89818b; font-size:.7rem; line-height:1.6; }
  .about-gallery-dots { display:flex; flex:0 0 auto; flex-wrap:wrap; gap:2px; max-width:50%; }
  .about-gallery-dots button { position:relative; width:20px; height:24px; padding:0; }
  .about-gallery-dots button::after { content:''; position:absolute; inset:9px 7px; border-radius:999px; background:#d6cbd0; transition:background .2s ease; }
  .about-gallery-dots button[aria-current="true"]::after { background:#b11226; }
  .about-gallery-manage { display:inline-flex; align-items:center; gap:6px; margin-top:9px; color:#a41c35; font-size:.7rem; font-weight:650; }
  .about-gallery-manage svg { width:14px; height:14px; }
  .about-gallery button:focus-visible { outline:2px solid #b11226 !important; outline-offset:-4px; }
  @media (max-width:639px) { .about-gallery-image-button { height:270px; } }
  @media (prefers-reduced-motion:reduce) { .about-gallery-photo,.about-gallery-dots button::after { transition:none; transform:none; } }

  /* Public service directory */
  .oca-services { padding:56px 0 44px; background:#faf8f7; border-block:1px solid #f0e9e7; }
  .oca-services-heading { display:flex; justify-content:space-between; align-items:end; gap:32px; margin-bottom:28px; }
  .oca-services-eyebrow { display:block; color:#b11226; font-size:11px; font-weight:750; letter-spacing:.12em; margin-bottom:10px; }
  .oca-services-heading h2 { color:#202131; font-size:clamp(28px,3vw,38px); font-weight:800; letter-spacing:-.04em; line-height:1.15; }
  .oca-services-heading > p { max-width:390px; font-size:14px; line-height:1.7; color:#6b7280; }
  .oca-services-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:18px; }
  #services .oca-service { display:flex; flex-direction:column; padding:25px; border:1px solid #eae4e2; border-radius:20px; background:#fff; box-shadow:0 3px 8px #31202003; }
  #services .oca-service:hover { transform:translateY(-3px); border-color:#dfbfc4; box-shadow:0 12px 24px #64252d0a; }
  .oca-service-top { display:flex; align-items:center; justify-content:space-between; margin-bottom:20px; }
  .oca-service-top .service-card-icon { width:46px; height:46px; border-radius:14px; display:grid; place-items:center; background:#fbeced; color:#b11226; }
  .oca-service:nth-child(2n) .service-card-icon { background:#fff7df; color:#97701b; }
  .oca-service-top svg { width:22px; height:22px; }
  .oca-service-number { color:#d5caca; font-size:12px; font-weight:600; letter-spacing:.06em; }
  .oca-service-audience { color:#8b646b; font-size:11px; font-weight:600; line-height:1.5; margin-bottom:6px; }
  .oca-service h3 { font-size:18px; font-weight:750; color:#252637; letter-spacing:-.025em; margin-bottom:10px; }
  .oca-service > p { font-size:13px; line-height:1.75; color:#707582; margin-bottom:22px; }
  .oca-service > a { margin-top:auto; padding-top:16px; border-top:1px solid #f1ebea; display:flex; align-items:center; justify-content:space-between; gap:12px; color:#b11226; font-size:12px; font-weight:700; text-decoration:none; }
  .oca-service > a svg { width:17px; height:17px; }
  .oca-service > a:focus-visible { outline:2px solid #b11226; outline-offset:5px; border-radius:3px; }
  .oca-services-note { display:flex; align-items:start; justify-content:center; gap:8px; margin-top:22px; color:#7a7378; font-size:11px; line-height:1.6; }
  .oca-services-note svg { flex-shrink:0; width:15px; height:15px; margin-top:1px; }
  @media(max-width:1023px) { .oca-services-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } }
  @media(max-width:639px) { .oca-services { padding:34px 0; } .oca-services-heading { display:block; margin-bottom:22px; } .oca-services-heading > p { margin-top:12px; } .oca-services-grid { grid-template-columns:1fr; gap:14px; } #services .oca-service { padding:22px; } .oca-service-top { margin-bottom:15px; } }
  @media(prefers-reduced-motion:reduce) { #services .oca-service, #services .service-card-icon { transition:none; } #services .oca-service:hover { transform:none; } }

</style>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/home-polish.css?v=<?= filemtime(public_path('assets/css/home-polish.css')) ?>">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/oca-services.css?v=<?= filemtime(public_path('assets/css/oca-services.css')) ?>">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/about-story.css?v=<?= filemtime(public_path('assets/css/about-story.css')) ?>">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/campus-purpose.css?v=<?= filemtime(public_path('assets/css/campus-purpose.css')) ?>">
<script src="{{ asset('assets/js/campus-hymn.js') }}?v={{ filemtime(public_path('assets/js/campus-hymn.js')) }}" defer></script>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/news-activities.css?v=<?= filemtime(public_path('assets/css/news-activities.css')) ?>">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/guest-campus.css?v=<?= filemtime(public_path('assets/css/guest-campus.css')) ?>">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/home-footer.css?v=<?= filemtime(public_path('assets/css/home-footer.css')) ?>">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/hero-arts-guide.css?v=<?= filemtime(public_path('assets/css/hero-arts-guide.css')) ?>">
<script src="<?= APP_URL ?>/assets/js/hero-arts-guide.js?v=<?= filemtime(public_path('assets/js/hero-arts-guide.js')) ?>" defer></script>
@if ($isStudent)
<link rel="stylesheet" href="{{ asset('assets/css/student-home.css') }}?v={{ filemtime(public_path('assets/css/student-home.css')) }}">
@endif
</head>
<body class="landing-polished min-h-screen bg-background pb-16 md:pb-0{{ $isStudent ? ' student-home' : '' }}">
@include('partials.loading_screen')
<div id="scrollProgressBar"></div>

<nav id="mainNav" class="public-float-nav fixed top-3 sm:top-4 left-0 right-0 z-50 px-3 sm:px-6" aria-label="Public navigation">
  <div id="navPill" class="public-nav-shell max-w-6xl mx-auto">
    <div class="public-nav-layout flex w-full items-center justify-between">
      <a href="<?= e(APP_URL) ?>" class="public-nav-brand" aria-label="ARTEMIS home">
        <span class="public-nav-logo"><img src="<?= APP_URL ?>/assets/images/bsulogo.jpg" alt="BatStateU OCA Logo"></span>
        <span class="public-nav-brand-copy"><strong>ARTEMIS</strong><small>Culture &amp; Arts Office</small></span>
      </a>
      <div class="public-nav-links" aria-label="Landing page sections">
        <button type="button" class="scroll-to-btn" data-scroll-to="about">About</button>
        <button type="button" class="scroll-to-btn" data-scroll-to="services">Services</button>
        <button type="button" class="scroll-to-btn" data-scroll-to="announcements">Announcements</button>
        <button type="button" class="scroll-to-btn" data-scroll-to="events">Events</button>
      </div>

      <?php if ($isStudent): ?>
      <div class="hidden md:flex items-center gap-2 sm:gap-3">
        <div class="relative">
          <button type="button" id="navProfileBtn" aria-expanded="false" aria-controls="navProfileDropdown" class="flex items-center gap-2 pl-1 pr-1.5 sm:pr-3 py-1 rounded-full transition-colors hover:bg-white/10">
            <?php if ($navPhotoUrl): ?>
              <img src="<?= e($navPhotoUrl) ?>" alt="<?= e($navFullName) ?>" class="w-8 h-8 rounded-full border border-white/30 object-cover flex-shrink-0">
            <?php else: ?>
              <div class="w-8 h-8 rounded-full bg-white/20 border border-white/30 flex items-center justify-center text-white font-bold text-xs flex-shrink-0"><?= e($navInitials) ?></div>
            <?php endif; ?>
            <span class="hidden sm:inline text-xs font-medium text-white max-w-[110px] truncate"><?= e($navFirstName) ?></span>
            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-white/70 hidden sm:block"></i>
          </button>
          <div id="navProfileDropdown" class="hidden absolute top-11 right-0 w-52 bg-white rounded-2xl border border-gray-100 z-50 overflow-hidden py-1.5" style="box-shadow: 0 16px 40px rgba(0,0,0,0.18);">
            <div class="px-4 py-2.5 border-b border-gray-100">
              <div class="text-xs font-semibold truncate" style="color:#1a1a2e;"><?= e($navFullName) ?></div>
              <div class="text-[11px] text-gray-400 truncate"><?= e($sessionUser['email']) ?></div>
            </div>
            <a href="{{ route('student.dashboard', ['tab' => 'profile']) }}" class="flex items-center gap-2.5 px-4 py-2.5 text-xs text-gray-600 hover:bg-gray-50 transition-colors">
              <i data-lucide="user" class="w-3.5 h-3.5 text-gray-400"></i> Profile
            </a>
            <a href="<?= e(APP_URL) ?>/logout" class="flex items-center gap-2.5 px-4 py-2.5 text-xs hover:bg-red-50 transition-colors" style="color:#B11226;">
              <i data-lucide="log-out" class="w-3.5 h-3.5"></i> Sign Out
            </a>
          </div>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</nav>

<!-- HERO -->
<section data-nav-tone="dark" id="heroSection" class="relative min-h-[70vh] md:min-h-screen flex items-center pt-20 overflow-hidden">
<div class="hero-background absolute inset-0" aria-hidden="true"><div class="hero-slide is-active"><picture><source media="(max-width:767px)" srcset="<?= APP_URL ?>/assets/images/familypic-mobile.jpg"><img src="<?= APP_URL ?>/assets/images/familypic.jpg" alt="BatStateU ARASOF-Nasugbu Culture and Arts Office investiture ceremony" class="w-full h-full object-cover" style="object-position:center 25%;" fetchpriority="high"></picture><div class="absolute inset-0 hero-overlay"></div></div>
<div class="hero-slide" style="background-color:#180a0d;"><img src="{{ asset('assets/images/events/art-exhibit.jpg') }}" alt="BatStateU students at the Dangal art exhibit during the university’s 120th founding anniversary" class="w-full h-full object-cover" style="object-position:center 42%;"><div class="absolute inset-0 hero-overlay"></div></div>
<div class="hero-slide"><img src="https://images.unsplash.com/photo-1762158008445-8355e4137bd0?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3w3Nzg4Nzd8MHwxfHNlYXJjaHwxfHxtdXNpYyUyMGNob2lyJTIwc2luZ2luZyUyMHN0dWRlbnRzfGVufDF8fHx8MTc3NDk1MjY5NXww&ixlib=rb-4.1.0&q=80&w=1080" alt="University choir performance" class="w-full h-full object-cover"><div class="absolute inset-0 hero-overlay"></div></div>
</div>
<div class="grain-overlay"></div>
<div class="hero-intro-layout relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 md:py-24"><div class="max-w-3xl hero-copy"><div class="hero-copy-slides">
@if ($isStudent)
<div class="hero-copy-slide is-active" data-slide="0">
  <div class="hero-kicker inline-flex items-center gap-2" style="background:rgba(212,175,55,0.2);color:#f3d780;border:1px solid rgba(212,175,55,0.4);"><i data-lucide="layout-dashboard" class="w-3.5 h-3.5" aria-hidden="true"></i>Student portal</div>
  <h1 class="hero-title text-white">ARTEMIS</h1>
  <p class="hero-subtitle">Your student space, all in one place.</p>
  <p class="hero-description">Review OCA updates, explore opportunities, and keep your applications and records organized.</p>
</div>
@else
<div class="hero-copy-slide is-active" data-slide="0"><div class="hero-kicker inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-medium mb-6" style="background:rgba(212,175,55,0.2);color:#D4AF37;border:1px solid rgba(212,175,55,0.4);"><i data-lucide="star" class="w-3.5 h-3.5" aria-hidden="true"></i>BatStateU ARASOF-Nasugbu &middot; Culture &amp; Arts Office</div><h1 class="hero-title text-5xl md:text-7xl font-black text-white mb-4 leading-[0.95] tracking-tight">ARTEMIS</h1><p class="hero-subtitle text-sm md:text-xl mb-3" style="color:#D4AF37;">Your Culture &amp; Arts journey starts here.</p><p class="hero-description text-sm text-gray-300 mb-8 max-w-xl leading-relaxed">Apply for OCA services, follow your progress, and stay connected to campus culture.</p></div>
@endif
<div class="hero-copy-slide" data-slide="1"><div class="hero-kicker inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-medium mb-6" style="background:rgba(212,175,55,0.2);color:#D4AF37;border:1px solid rgba(212,175,55,0.4);"><i data-lucide="sparkles" class="w-3.5 h-3.5" aria-hidden="true"></i>Resident Performing Arts Groups</div><h1 class="hero-title text-5xl md:text-7xl font-black text-white mb-4 leading-[0.95] tracking-tight">ARTEMIS</h1><p class="hero-subtitle text-sm md:text-xl mb-3" style="color:#D4AF37;">Your talent. Your next opportunity.</p><p class="hero-description text-sm text-gray-300 mb-8 max-w-xl leading-relaxed">Discover auditions, RPAG activities, and cultural events. Find your place in the student artist community.</p></div><div class="hero-copy-slide" data-slide="2"><div class="hero-kicker inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-medium mb-6" style="background:rgba(212,175,55,0.2);color:#D4AF37;border:1px solid rgba(212,175,55,0.4);"><i data-lucide="layout-dashboard" class="w-3.5 h-3.5" aria-hidden="true"></i>OCA Student Services</div><h1 class="hero-title text-5xl md:text-7xl font-black text-white mb-4 leading-[0.95] tracking-tight">ARTEMIS</h1><p class="hero-subtitle text-sm md:text-xl mb-3" style="color:#D4AF37;">Know what to prepare.</p><p class="hero-description text-sm text-gray-300 mb-8 max-w-xl leading-relaxed">Review service requirements and prepare complete supporting records before submitting your application.</p></div>
</div><div class="hero-actions">
  <a href="{{ $isStudent ? route('student.dashboard') : route('login') }}" class="hero-action hero-action-primary">{{ $isStudent ? 'Go to Dashboard' : 'Login to Portal' }}<i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
</div>
<p class="hero-track-link">Already applied? <a href="<?= e(APP_URL) ?>/track">Track your application<i data-lucide="arrow-right" aria-hidden="true"></i></a></p>
<div class="flex items-center gap-2 mt-6" id="heroDots"><button type="button" class="hero-dot is-active" data-dot="0" aria-label="Slide 1"></button><button type="button" class="hero-dot" data-dot="1" aria-label="Slide 2"></button><button type="button" class="hero-dot" data-dot="2" aria-label="Slide 3"></button></div>
</div>

<aside class="hero-arts-guide" aria-labelledby="hero-arts-guide-title">
  <p class="hero-arts-eyebrow"><i data-lucide="sparkles" aria-hidden="true"></i>EXPLORE THE ARTS</p>
  <h2 id="hero-arts-guide-title">Find what <br>moves you.</h2>
  <p class="hero-arts-intro">Discover the creative communities that bring BatStateU campus life to the stage.</p>
  <div class="hero-arts-tabs" role="tablist" aria-label="Explore art forms">
    <button type="button" role="tab" id="arts-music-tab" aria-controls="arts-music-panel" aria-selected="true" tabindex="0"><i data-lucide="music-2" aria-hidden="true"></i>Music</button>
    <button type="button" role="tab" id="arts-dance-tab" aria-controls="arts-dance-panel" aria-selected="false" tabindex="-1"><i data-lucide="person-standing" aria-hidden="true"></i>Dance</button>
    <button type="button" role="tab" id="arts-theatre-tab" aria-controls="arts-theatre-panel" aria-selected="false" tabindex="-1"><i data-lucide="drama" aria-hidden="true"></i>Theatre</button>
  </div>
  <div class="hero-arts-panels">
    <div id="arts-music-panel" role="tabpanel" aria-labelledby="arts-music-tab" tabindex="0"><h3>Make your voice heard.</h3><p>Explore choral singing, band performance, and rondalla music.</p><span>Across BatStateU</span><p class="hero-arts-groups">Adlibitum Chorus · BatStateU Band · BatStateU Rondalla</p></div>
    <div id="arts-dance-panel" role="tabpanel" aria-labelledby="arts-dance-tab" tabindex="0" hidden><h3>Move with purpose.</h3><p>Discover Philippine folk traditions and contemporary dance through creative performance.</p><span>Across BatStateU</span><p class="hero-arts-groups">Diwayanis Dance Theatre · BatStateU Dance Company</p></div>
    <div id="arts-theatre-panel" role="tabpanel" aria-labelledby="arts-theatre-tab" tabindex="0" hidden><h3>Bring stories to life.</h3><p>Explore acting, musical theatre, and storytelling with a creative community.</p><span>Across BatStateU</span><p class="hero-arts-groups">Dulaang Batangan</p></div>
  </div>
  <a class="hero-arts-source" href="https://batstateu.edu.ph/campus-life/" target="_blank" rel="noopener noreferrer">Explore BatStateU cultural groups<i data-lucide="arrow-up-right" aria-hidden="true"></i><span class="sr-only"> (opens in a new tab)</span></a>
</aside>
</div>
<a class="hero-scroll-cue" href="{{ route('home', ['focus' => $isStudent ? 'announcements' : 'watch']) }}" data-scroll-to="{{ $isStudent ? 'announcements' : 'watch' }}">
  Scroll down
</a>
</section>
<?php if ($isStudent): ?>
@include('partials.home_campus_updates')
<?php endif; ?>
<!-- WATCH -->
@php($campusHymnId = 'wNd8Xvy4XY4')
<section id="watch" class="campus-story campus-purpose bg-white" aria-labelledby="campus-purpose-title">
  <div class="campus-story-container">
    <header class="campus-story-heading"><span>Our campus, our community</span><h2 id="campus-purpose-title">BatStateU ARASOF-Nasugbu Campus</h2><p>Watch the university hymn and get a glimpse of life at BatStateU.</p></header>
    <div class="campus-purpose-layout">
      <div class="campus-purpose-film">
        <div id="bsuHymnWrap" class="relative overflow-hidden" aria-label="BatStateU campus video">
          <img class="campus-film-poster" src="{{ asset('assets/images/familypic.jpg') }}" alt="" loading="lazy">
          <div id="bsuHymnPlayer" data-video-id="{{ $campusHymnId }}"></div>
        </div>
        <div class="campus-film-caption"><span><i data-lucide="play-circle" aria-hidden="true"></i>BatStateU Hymn <span aria-hidden="true">·</span> Campus life</span><a class="campus-film-external" href="https://www.youtube.com/watch?v={{ $campusHymnId }}" target="_blank" rel="noopener noreferrer">Watch on YouTube<i data-lucide="arrow-up-right" aria-hidden="true"></i><span class="sr-only"> (opens in a new tab)</span></a></div>
      </div>
    </div>
  </div>
</section>
<!-- ABOUT -->
<section id="about" class="about-story" aria-labelledby="about-story-title">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="about-story-layout">
      <div class="about-story-copy reveal">
        <p class="about-story-label"><span aria-hidden="true"><i data-lucide="sparkles"></i></span>About ARTEMIS</p>
        <h2 id="about-story-title"><span>Culture</span> <span class="about-story-accent">connects us.</span></h2>
        <p class="about-story-lead">More than a performance. A shared identity.</p>
        <p class="about-story-description">At <strong>BatStateU ARASOF-Nasugbu</strong>, the Culture and Arts Office nurtures artistic expression and appreciation of Filipino culture. <strong>ARTEMIS</strong> connects students with this work beyond the stage.</p>
      </div>
      <div class="about-story-media reveal">@include('partials.landing_about_gallery')</div>
    </div>
  </div>
</section>
<!-- CORE SERVICES -->
<section id="services" class="oca-services oca-services-apple" aria-labelledby="oca-services-title">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <header class="oca-services-heading reveal"><h2 id="oca-services-title">Support for every step.<br><span>From audition to recognition.</span></h2><p>Choose a service, review its requirements,<br class="hidden sm:block"> and prepare your supporting documents.</p></header>
    <div class="oca-services-grid">
      <?php foreach ($services as $si => $service): ?>
      <article class="service-card oca-service <?= $si === 0 ? 'oca-service-featured' : '' ?> reveal">
        <div class="oca-service-top"><span class="service-card-icon"><i data-lucide="<?= e($service['icon']) ?>" aria-hidden="true"></i></span></div>
        <div class="oca-service-copy"><h3><?= e($service['title']) ?></h3><span class="oca-service-audience"><?= e($service['audience']) ?></span><p><?= e($service['desc']) ?></p></div>
        <a href="<?= e(APP_URL . $service['path']) ?>"><?= e($service['action']) ?><i data-lucide="<?= $si === 0 ? 'arrow-right' : 'arrow-up-right' ?>" aria-hidden="true"></i></a>
      </article>
      <?php endforeach; ?>
    </div>
    <p class="oca-services-note"><i data-lucide="info" aria-hidden="true"></i>Benefits are subject to eligibility, complete requirements, and official approval.</p>
  </div>
</section>
<!-- ANNOUNCEMENTS + EVENTS -->
<?php if (!$isStudent): ?>
@include('partials.home_campus_updates')
<?php endif; ?>

<!-- APPLICATION TRACKING -->
<section id="applicationTracking" class="tracking-invitation" data-nav-tone="light" aria-labelledby="tracking-invitation-title">
  <img class="tracking-invitation-art" src="<?= e(APP_URL) ?>/assets/images/oca-tracking-background.png" alt="" aria-hidden="true" loading="lazy">
  <div class="tracking-invitation-inner">
    <div class="tracking-invitation-panel">
      <div class="tracking-invitation-copy">
        <h2 id="tracking-invitation-title">Track your application.</h2>
      </div>
      <div class="tracking-invitation-action">
        <p>Use your reference number and matching Student ID or email.</p>
        <a href="<?= e(APP_URL) ?>/track" class="tracking-invitation-button">Check status <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
        <span class="tracking-access-note">No sign-in required.</span>
      </div>
    </div>
  </div>
</section>

<!-- FOOTER -->
<footer data-nav-tone="dark" id="siteFooter" class="artemis-footer" aria-label="ARTEMIS footer">
  <div class="footer-container">
    <div class="footer-main">
      <div class="footer-identity">
        <a href="<?= e(APP_URL) ?>/" class="footer-brand" aria-label="ARTEMIS home">
          <img src="<?= e(APP_URL) ?>/assets/images/bsulogo.jpg" alt="" width="44" height="44" loading="lazy">
          <span><strong>ARTEMIS</strong><span>BatStateU ARASOF-Nasugbu</span></span>
        </a>
        <p>Culture and arts,<br><span>within reach.</span></p>
        <span class="footer-description">Your connection to the Culture and Arts Office. Explore student opportunities, access OCA services, and keep up with campus activities.</span>
      </div>
      <nav class="footer-navigation" aria-label="Footer navigation">
        <h2>Explore ARTEMIS</h2>
        <a href="{{ route('home', ['focus' => 'about']) }}" class="scroll-to-btn" data-scroll-to="about">About ARTEMIS</a>
        <a href="{{ route('home', ['focus' => 'services']) }}" class="scroll-to-btn" data-scroll-to="services">Student services</a>
        <a href="{{ route('home', ['focus' => 'announcements']) }}" class="scroll-to-btn" data-scroll-to="announcements">Announcements</a>
        <a href="<?= e(APP_URL) ?>/events">Cultural events</a>
        <a href="<?= e(APP_URL) ?>/track">Track an application <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
      </nav>
      <div class="footer-contact">
        <h2>Get in touch</h2>
        <p>Culture and Arts Office</p>
        <a href="mailto:oca.arasof@g.batstate-u.edu.ph"><i data-lucide="mail" aria-hidden="true"></i><span>oca.arasof<wbr>@g.batstate-u<wbr>.edu.ph</span></a>
        <a href="tel:+63434250139"><i data-lucide="phone" aria-hidden="true"></i><span>(043) 425-0139</span></a>
        <span class="footer-location"><i data-lucide="map-pin" aria-hidden="true"></i><span>BatStateU ARASOF-Nasugbu<br>Nasugbu, Batangas</span></span>
      </div>
    </div>
    <div class="footer-community">
      <p>Stay connected.<span>Follow BatStateU.</span></p>
      <div class="footer-socials" role="group" aria-label="BatStateU social media">
        <?php foreach ([
            ['Facebook', 'https://web.facebook.com/BatStateUTheNEU/?_rdc=1&_rdr#', '<path d="M13.5 21v-7.2h2.4l.36-2.8h-2.76v-1.8c0-.8.22-1.36 1.38-1.36h1.48V5.3c-.26-.03-1.13-.11-2.15-.11-2.13 0-3.6 1.3-3.6 3.68v2.13H8.2v2.8h2.41V21h2.89Z" fill="currentColor"/>'],
            ['Instagram', 'https://www.instagram.com/batstateutheneu/', '<rect x="3.5" y="3.5" width="17" height="17" rx="4.5" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="17" cy="7" r="0.6" fill="currentColor"/>'],
            ['X', 'https://x.com/BatStateUTheNEU', '<path d="M13.6 10.6 20 3.5h-2l-5.3 5.9-4.2-5.9H3.5l6.7 9.4-6.9 7.6h2l5.6-6.2 4.5 6.2h5Zm-2 2.2-.6-.9-5.2-7.3h1.9l4.2 5.9.6.9 5.4 7.6h-1.9Z" fill="currentColor"/>'],
            ['YouTube', 'https://www.youtube.com/@BatStateUTheNEU', '<rect x="2.5" y="6" width="19" height="12" rx="3.5" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M10.5 9.8v4.4l4-2.2Z" fill="currentColor"/>'],
            ['LinkedIn', 'https://ph.linkedin.com/school/batstateutheneu/', '<rect x="3" y="3" width="18" height="18" rx="3" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M8 10.5v6M8 7.8v.01" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M11.5 16.5v-3.7c0-1.3 1-2.1 2.1-2.1 1.1 0 1.9.8 1.9 2.1v3.7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>'],
            ['TikTok', 'https://www.tiktok.com/@batstateutheneu', '<path d="M16.5 3c.4 2.2 2 3.8 4.2 4.1v3c-1.6 0-3-.5-4.2-1.4v6.6a5.7 5.7 0 1 1-5.7-5.7c.3 0 .6 0 .9.06v3.1a2.6 2.6 0 1 0 1.8 2.5V3h3Z" fill="currentColor"/>'],
            ['Spotify', 'https://open.spotify.com/user/31nbomdr6pbmpwutfsxaidj4lzte', '<circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M7.5 10.2c3-1 6.5-.7 9 .8M8 13.3c2.4-.7 5.2-.5 7.2.7M8.5 16.2c1.9-.5 4-.4 5.5.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>'],
        ] as [$label, $url, $svgInner]): ?>
          <a href="<?= e($url) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= e($label) ?>" title="<?= e($label) ?>"
            class="footer-social-link">
            <svg viewBox="0 0 24 24" class="w-4 h-4"><?= $svgInner ?></svg>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="footer-bottom">
      <p>&copy; <?= date('Y') ?> ARTEMIS. All rights reserved.</p>
      <span>BatStateU ARASOF-Nasugbu · Culture and Arts Office</span>
      <a href="{{ route('home', ['focus' => 'heroSection']) }}" class="scroll-to-btn footer-back-top" data-scroll-to="heroSection">Back to top <i data-lucide="arrow-up" aria-hidden="true"></i></a>
    </div>
  </div>
</footer>

<!-- MOBILE BOTTOM NAV -->
<nav class="md:hidden fixed bottom-0 left-0 right-0 z-40 bg-white border-t border-gray-100" style="box-shadow: 0 -2px 12px rgba(0,0,0,0.07); padding-bottom: env(safe-area-inset-bottom);">
  <div class="flex items-stretch">
    <button type="button" class="scroll-to-btn flex-1 flex flex-col items-center justify-center py-2.5 gap-1 bg-transparent border-0" data-scroll-to="about">
      <div class="w-10 h-7 flex items-center justify-center rounded-lg"><i data-lucide="book-open" class="w-4 h-4" style="color:#9CA3AF;"></i></div>
      <span class="text-[10px] font-medium leading-none" style="color:#9CA3AF;">About</span>
    </button>
    <button type="button" class="scroll-to-btn flex-1 flex flex-col items-center justify-center py-2.5 gap-1 bg-transparent border-0" data-scroll-to="services">
      <div class="w-10 h-7 flex items-center justify-center rounded-lg"><i data-lucide="star" class="w-4 h-4" style="color:#9CA3AF;"></i></div>
      <span class="text-[10px] font-medium leading-none" style="color:#9CA3AF;">Services</span>
    </button>
    <button type="button" class="scroll-to-btn flex-1 flex flex-col items-center justify-center py-2.5 gap-1 bg-transparent border-0" data-scroll-to="announcements">
      <div class="w-10 h-7 flex items-center justify-center rounded-lg"><i data-lucide="bell" class="w-4 h-4" style="color:#9CA3AF;"></i></div>
      <span class="text-[10px] font-medium leading-none" style="color:#9CA3AF;">Notices</span>
    </button>
    <button type="button" class="scroll-to-btn flex-1 flex flex-col items-center justify-center py-2.5 gap-1 bg-transparent border-0" data-scroll-to="events">
      <div class="w-10 h-7 flex items-center justify-center rounded-lg"><i data-lucide="calendar" class="w-4 h-4" style="color:#9CA3AF;"></i></div>
      <span class="text-[10px] font-medium leading-none" style="color:#9CA3AF;">Events</span>
    </button>
    <?php if ($isStudent): ?>
      <div class="relative flex-1">
        <button type="button" id="mobileProfileBtn" aria-expanded="false" aria-controls="mobileProfileDropdown" class="w-full flex flex-col items-center justify-center py-2.5 gap-1">
          <?php if ($navPhotoUrl): ?>
            <img src="<?= e($navPhotoUrl) ?>" alt="<?= e($navFullName) ?>" class="w-7 h-7 rounded-full object-cover">
          <?php else: ?>
            <div class="w-7 h-7 flex items-center justify-center rounded-full text-white font-bold" style="background:#B11226; font-size:10px;"><?= e($navInitials) ?></div>
          <?php endif; ?>
          <span class="text-[10px] font-medium leading-none" style="color:#B11226;">Profile</span>
        </button>
        <div id="mobileProfileDropdown" class="hidden absolute bottom-16 right-2 w-52 bg-white rounded-2xl border border-gray-100 z-50 overflow-hidden py-1.5" style="box-shadow: 0 -8px 30px rgba(0,0,0,0.2);">
          <div class="px-4 py-2.5 border-b border-gray-100">
            <div class="text-xs font-semibold truncate" style="color:#1a1a2e;"><?= e($navFullName) ?></div>
            <div class="text-[11px] text-gray-400 truncate"><?= e($sessionUser['email']) ?></div>
          </div>
          <a href="<?= e(APP_URL) ?>/student/dashboard" class="flex items-center gap-2.5 px-4 py-2.5 text-xs text-gray-600 hover:bg-gray-50 transition-colors">
            <i data-lucide="layout-dashboard" class="w-3.5 h-3.5 text-gray-400"></i> Dashboard
          </a>
          <a href="{{ route('student.dashboard', ['tab' => 'profile']) }}" class="flex items-center gap-2.5 px-4 py-2.5 text-xs text-gray-600 hover:bg-gray-50 transition-colors">
            <i data-lucide="user" class="w-3.5 h-3.5 text-gray-400" aria-hidden="true"></i> Profile
          </a>
          <a href="<?= e(APP_URL) ?>/logout" class="flex items-center gap-2.5 px-4 py-2.5 text-xs hover:bg-red-50 transition-colors" style="color:#B11226;">
            <i data-lucide="log-out" class="w-3.5 h-3.5"></i> Sign Out
          </a>
        </div>
      </div>
    <?php else: ?>
      <a href="<?= e(APP_URL) ?>/login" class="flex-1 flex flex-col items-center justify-center py-2.5 gap-1">
        <div class="w-10 h-7 flex items-center justify-center rounded-lg" style="background:#B11226;"><i data-lucide="users" class="w-4 h-4" style="color:#fff;"></i></div>
        <span class="text-[10px] font-medium leading-none" style="color:#B11226;">Login</span>
      </a>
    <?php endif; ?>
  </div>
</nav>

@include('partials.ask_spartan_widget')

<!-- EVENT PEEK -->
<div id="eventPeekBackdrop" class="hidden fixed inset-0 z-40" style="background: rgba(0,0,0,0.35);"></div>
<div id="eventPeek" class="hidden fixed bottom-0 left-0 right-0 z-50 mx-auto" style="max-width:520px;" role="dialog" aria-modal="true" aria-labelledby="eventPeekTitle">
  <div class="bg-white mx-4 mb-4 rounded-2xl overflow-hidden" style="box-shadow: 0 20px 60px rgba(0,0,0,0.25);">
    <div class="px-5 pt-5 pb-4" id="eventPeekHeader">
      <div class="flex items-start justify-between gap-3">
        <div>
          <div class="text-xs font-medium text-white/90 mb-1" id="eventPeekStatus">Event details</div>
          <h3 class="text-white" id="eventPeekTitle" style="font-size:1.15rem; font-weight:700; line-height:1.35;"></h3>
        </div>
        <button type="button" id="eventPeekCloseBtn" class="mt-0.5 flex-shrink-0 w-7 h-7 rounded-full flex items-center justify-center transition-colors" style="background: rgba(255,255,255,0.2);" aria-label="Close event preview"><i data-lucide="x" class="w-3.5 h-3.5 text-white"></i></button>
      </div>
    </div>
    <div class="px-5 py-4">
      <p class="text-gray-600 text-sm leading-relaxed mb-4" id="eventPeekDesc"></p>
      <p class="text-gray-700 text-sm font-medium mb-4" id="eventPeekRegistration"></p>
      <div class="event-peek-metadata mb-4">
        <span class="flex items-center gap-1.5"><i data-lucide="calendar" class="w-3.5 h-3.5"></i> <span id="eventPeekDate"></span></span>
        <span class="flex items-center gap-1.5"><i data-lucide="map-pin" class="w-3.5 h-3.5"></i> <span id="eventPeekLocation"></span></span>
      </div>
      <a id="eventPeekSource" href="<?= e(route('events')) ?>" target="_blank" rel="noopener noreferrer" hidden>View original source <i data-lucide="arrow-up-right" class="w-3.5 h-3.5" aria-hidden="true"></i></a>
      <a href="{{ route('events', ['focus' => 'calendar']) }}" id="eventPeekCta" class="guest-calendar-link">
        <span id="eventPeekCtaLabel">View all events</span> <i data-lucide="arrow-right" aria-hidden="true"></i>
      </a>
    </div>
  </div>
</div>

<!-- TRAVEL ACKNOWLEDGMENT (off-campus event RSVP gate) -->
<div id="travelAckBackdrop" class="hidden fixed inset-0" style="background: rgba(0,0,0,0.45); z-index:60;"></div>
<div id="travelAckModal" class="hidden fixed inset-0 items-center justify-center p-4" style="z-index:70;">
  <div class="bg-white w-full rounded-2xl overflow-hidden" style="max-width:420px; box-shadow: 0 24px 60px rgba(0,0,0,0.25);">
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

<script>
var EVENTS = <?= json_encode($eventsForJs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
var APP_URL = <?= json_encode(APP_URL) ?>;
var CSRF_TOKEN = <?= json_encode(csrf_token()) ?>;
lucide.createIcons();

// Scroll-aware navbar — tints on scroll, hides on scroll-down, reveals on scroll-up
var nav = document.getElementById('mainNav');
var navPill = document.getElementById('navPill');
var lastScrollY = window.scrollY;
function updateNav() {
  var y = window.scrollY;
  var scrolled = y > 40;
  navPill.classList.toggle('is-scrolled', scrolled);

  var delta = y - lastScrollY;
  if (y < 80) {
    nav.classList.remove('nav-hidden');
  } else if (delta > 4) {
    nav.classList.add('nav-hidden');
  } else if (delta < -4) {
    nav.classList.remove('nav-hidden');
  }
  lastScrollY = y;
}
window.addEventListener('scroll', updateNav, { passive: true });
updateNav();

// Scroll progress bar — fills with scroll depth, shrinks back on the way up
var scrollProgressBar = document.getElementById('scrollProgressBar');
var progressTicking = false;
function updateScrollProgress() {
  var scrollTop = window.scrollY || document.documentElement.scrollTop;
  var docHeight = document.documentElement.scrollHeight - window.innerHeight;
  var pct = docHeight > 0 ? Math.min(100, Math.max(0, (scrollTop / docHeight) * 100)) : 0;
  scrollProgressBar.style.width = pct + '%';
  progressTicking = false;
}
window.addEventListener('scroll', function () {
  if (!progressTicking) {
    requestAnimationFrame(updateScrollProgress);
    progressTicking = true;
  }
}, { passive: true });
updateScrollProgress();

function bindHomeProfileMenu(buttonId) {
  const button = document.getElementById(buttonId);
  if (!button) return;
  const menu = document.getElementById(button.getAttribute('aria-controls'));
  function setOpen(open) {
    menu.classList.toggle('hidden', !open);
    button.setAttribute('aria-expanded', String(open));
  }
  button.addEventListener('click', function () {
    setOpen(menu.classList.contains('hidden'));
  });
  document.addEventListener('click', function (e) {
    if (!button.contains(e.target) && !menu.contains(e.target)) setOpen(false);
  });
  document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape' || menu.classList.contains('hidden')) return;
    setOpen(false);
    button.focus();
  });
}
bindHomeProfileMenu('navProfileBtn');
bindHomeProfileMenu('mobileProfileBtn');

// Event peek
var eventPeek = document.getElementById('eventPeek');
var eventPeekBackdrop = document.getElementById('eventPeekBackdrop');
var eventPeekTimer, eventPeekTrigger;
function openEventPeek(idx) {
  var ev = EVENTS[idx];
  if (!ev) return;
  clearTimeout(eventPeekTimer);
  eventPeekTrigger = document.activeElement;
  eventPeek.style.pointerEvents = '';
  eventPeekBackdrop.style.pointerEvents = '';
  document.getElementById('eventPeekHeader').style.background = ev.color;
  document.getElementById('eventPeekTitle').textContent = ev.title;
  document.getElementById('eventPeekStatus').textContent = ev.status === 'Completed' ? 'Past event · Registration closed' : (ev.status === 'Ongoing' ? 'Happening now' : 'Upcoming event');
  document.getElementById('eventPeekDesc').textContent = ev.desc;
  document.getElementById('eventPeekRegistration').textContent = ev.registrationDeadline
    ? (ev.practiceOpen ? 'Practice RSVP' : 'RSVP') + ' closes on ' + ev.registrationDeadline + ' at 11:59 PM (Philippine time).'
    : ev.registrationMode === 'external' ? 'Registration is managed by the organizer.' : (ev.registrationReason ? 'Registration is closed for this event.' : 'Open the calendar for registration details.');
  document.getElementById('eventPeekCta').href = APP_URL + '/events?event=' + encodeURIComponent(ev.id);
  document.getElementById('eventPeekCtaLabel').textContent = ev.practiceOpen ? 'View practice RSVP' : 'View in calendar';
  document.getElementById('eventPeekDate').textContent = ev.date;
  document.getElementById('eventPeekLocation').textContent = ev.location;
  var eventSource = document.getElementById('eventPeekSource');
  var hasEventSource = ev.sourceUrl && /^https?:\/\//i.test(ev.sourceUrl);
  eventSource.hidden = !hasEventSource;
  eventSource.href = hasEventSource ? ev.sourceUrl : APP_URL + '/events';
  eventPeek.classList.remove('hidden');
  eventPeekBackdrop.classList.remove('hidden');
  document.getElementById('eventPeekCloseBtn').focus({ preventScroll: true });
  requestAnimationFrame(function () { eventPeek.classList.add('is-open'); eventPeekBackdrop.classList.add('is-open'); });
}
function closeEventPeek() {
  eventPeek.style.pointerEvents = 'none';
  eventPeekBackdrop.style.pointerEvents = 'none';
  eventPeek.classList.remove('is-open');
  eventPeekBackdrop.classList.remove('is-open');
  eventPeekTimer = setTimeout(function () { eventPeek.classList.add('hidden'); eventPeekBackdrop.classList.add('hidden'); }, 350);
  if (eventPeekTrigger) eventPeekTrigger.focus({ preventScroll: true });
}
document.querySelectorAll('.event-peek-trigger').forEach(function (trigger) {
  var card = trigger.closest('.event-card');
  trigger.addEventListener('click', function () { openEventPeek(parseInt(card.dataset.idx, 10)); });
});
document.getElementById('eventPeekCloseBtn').addEventListener('click', closeEventPeek);
eventPeekBackdrop.addEventListener('click', closeEventPeek);
document.addEventListener('keydown', function (event) {
  if (eventPeek.classList.contains('hidden')) return;
  if (event.key === 'Escape') closeEventPeek();
  if (event.key === 'Tab') {
    var controls = Array.from(eventPeek.querySelectorAll('a[href],button')).filter(function (el) { return !el.hidden && el.getClientRects().length; });
    var first = controls[0], last = controls[controls.length - 1];
    if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
    else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
  }
});

// Register / cancel RSVP inline — no page reload, reuses the same
// endpoint as events.php's full RSVP flow. Off-campus events route through
// the travel-acknowledgment modal first instead of registering immediately.
function performEventRsvp(btn, travelAcknowledged) {
  var card = btn.closest('.event-card');
  var eventId = parseInt(card.dataset.eventId, 10);
  var action = btn.dataset.action;
  btn.disabled = true;
  var originalText = btn.textContent;
  btn.textContent = action === 'register' ? 'Registering...' : 'Cancelling...';

  fetch(APP_URL + '/events/rsvp', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ csrf_token: CSRF_TOKEN, event_id: eventId, action: action, travel_acknowledged: !!travelAcknowledged }),
  })
    .then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); })
    .then(function (res) {
      if (!res.ok) {
        btn.textContent = originalText;
        btn.disabled = false;
        alert(res.data.error || 'Something went wrong. Please try again.');
        return;
      }
      var badgeRow = card.querySelector('.event-peek-trigger .flex-wrap');
      var closingBadge = card.querySelector('.event-closing-badge');
      if (action === 'register') {
        card.style.borderColor = 'rgba(34,197,94,0.35)';
        btn.dataset.action = 'cancel';
        btn.textContent = "You're Registered — Cancel";
        btn.style.background = '#BBF7D0';
        btn.style.color = '#166534';
        btn.style.border = '1px solid rgba(22,101,52,0.35)';
        if (closingBadge) closingBadge.remove(); // superseded by the Registered badge, same as a fresh page load would show
        if (badgeRow && !badgeRow.querySelector('.event-registered-badge')) {
          var badge = document.createElement('span');
          badge.className = 'event-registered-badge inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold';
          badge.style.background = '#BBF7D0'; badge.style.color = '#166534';
          badge.innerHTML = '<i data-lucide="check" class="w-2.5 h-2.5"></i> Registered';
          badgeRow.appendChild(badge);
          lucide.createIcons();
        }
      } else {
        card.style.borderColor = '#f3f4f6';
        btn.dataset.action = 'register';
        btn.textContent = 'Register';
        btn.style.background = '#B11226';
        btn.style.color = '#fff';
        btn.style.border = 'none';
        var badge = card.querySelector('.event-registered-badge');
        if (badge) badge.remove();
        if (card.dataset.closingSoon === '1' && badgeRow && !badgeRow.querySelector('.event-closing-badge')) {
          var reBadge = document.createElement('span');
          reBadge.className = 'event-closing-badge inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold';
          reBadge.style.background = '#FEF3C7'; reBadge.style.color = '#92400E';
          reBadge.innerHTML = '<i data-lucide="alarm-clock" class="w-2.5 h-2.5"></i> Closing soon';
          badgeRow.appendChild(reBadge);
          lucide.createIcons();
        }
      }
      btn.disabled = false;
    })
    .catch(function () {
      btn.textContent = originalText;
      btn.disabled = false;
      alert('Network error. Please try again.');
    });
}

var travelAckModal = document.getElementById('travelAckModal');
var travelAckBackdrop = document.getElementById('travelAckBackdrop');
var travelAckCheckbox = document.getElementById('travelAckCheckbox');
var travelAckConfirmBtn = document.getElementById('travelAckConfirmBtn');
var pendingTravelBtn = null;

function openTravelAck(btn) {
  pendingTravelBtn = btn;
  document.getElementById('travelAckEventTitle').textContent = btn.dataset.title || 'This event';
  document.getElementById('travelAckLocation').textContent = btn.dataset.location || 'an off-site venue';
  travelAckCheckbox.checked = false;
  travelAckConfirmBtn.disabled = true;
  travelAckModal.classList.remove('hidden'); travelAckModal.classList.add('flex');
  travelAckBackdrop.classList.remove('hidden');
}
function closeTravelAck() {
  pendingTravelBtn = null;
  travelAckModal.classList.add('hidden'); travelAckModal.classList.remove('flex');
  travelAckBackdrop.classList.add('hidden');
}
travelAckCheckbox.addEventListener('change', function () { travelAckConfirmBtn.disabled = !travelAckCheckbox.checked; });
document.getElementById('travelAckCancelBtn').addEventListener('click', closeTravelAck);
document.getElementById('travelAckCloseBtn').addEventListener('click', closeTravelAck);
travelAckBackdrop.addEventListener('click', closeTravelAck);
travelAckConfirmBtn.addEventListener('click', function () {
  var btn = pendingTravelBtn;
  closeTravelAck();
  if (btn) performEventRsvp(btn, true);
});

document.querySelectorAll('.event-register-btn').forEach(function (btn) {
  btn.addEventListener('click', function (e) {
    e.stopPropagation();
    if (btn.dataset.action === 'register' && btn.dataset.requiresTravel === '1') {
      openTravelAck(btn);
      return;
    }
    performEventRsvp(btn, false);
  });
});

// Hero rotation — auto-advance, pause on hover, click dots to jump
(function () {
  var slides = document.querySelectorAll('.hero-slide');
  var copySlides = document.querySelectorAll('.hero-copy-slide');
  var dots = document.querySelectorAll('.hero-dot');
  var heroSection = document.getElementById('heroSection');
  // Signed-in students use one focused portal message instead of the public
  // slideshow, so do not rotate the shared background independently.
  if (slides.length < 2 || copySlides.length !== slides.length) return;
  var idx = 0, timer = null, zTop = 1;
  function show(n) {
    idx = n;
    // Only the incoming slide gets faded in (on top, via a rising z-index);
    // previously-shown slides are left at is-active/opacity:1 underneath so
    // combined coverage never dips below 100% mid-transition (see CSS note).
    slides[idx].style.zIndex = ++zTop;
    slides[idx].classList.add('is-active');
    copySlides.forEach(function (s, i) { s.classList.toggle('is-active', i === idx); });
    dots.forEach(function (d, i) { d.classList.toggle('is-active', i === idx); });
    lucide.createIcons();
  }
  function next() { show((idx + 1) % slides.length); }
  function start() { if (reduceMotion.matches) return; timer = setInterval(next, 6500); }
  function stop() { clearInterval(timer); }
  // Visitors who've asked their OS to minimize motion still get manual dot
  // navigation — they just don't get slides changing on their own.
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  dots.forEach(function (d) { d.addEventListener('click', function () { show(parseInt(d.dataset.dot, 10)); stop(); start(); }); });
  heroSection.addEventListener('mouseenter', stop);
  heroSection.addEventListener('mouseleave', start);
  start();
})();

</script>
<script src="<?= APP_URL ?>/assets/js/modern.js"></script>
@include('partials.section_navigation')

<script src="<?= APP_URL ?>/assets/js/landing-gallery.js?v=<?= filemtime(public_path('assets/js/landing-gallery.js')) ?>"></script>
<script src="<?= APP_URL ?>/assets/js/home-polish.js?v=<?= filemtime(public_path('assets/js/home-polish.js')) ?>"></script>
</body>
</html>
