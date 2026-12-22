@php
    $site = \App\Support\SiteConfig::forVisitor();
    $initialHome = null;
    if (request()->is('/')) {
        try {
            $initialHome = app(\App\Http\Controllers\Api\V1\Public\PublicController::class)->homepageLitePayload();
        } catch (\Throwable $e) {
            $initialHome = null;
        }
    }
@endphp
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $site['seo']['title'] ?: $site['branding']['site_name'] }}</title>
    <meta name="description" content="{{ $site['seo']['description'] }}">
    <meta property="og:site_name" content="{{ $site['branding']['site_name'] }}">
    <meta property="og:title" content="{{ $site['seo']['title'] ?: $site['branding']['site_name'] }}">
    <meta property="og:description" content="{{ $site['seo']['description'] }}">
    <meta name="theme-color" content="#F7F5F0">
    <link rel="icon" href="{{ $site['branding']['favicon'] ?: '/images/logo-transparent.png' }}">
    <link rel="preload" as="image" href="{{ $site['branding']['logo'] ?: '/images/logo-transparent.png' }}" fetchpriority="high">

    <!-- Fonts: Playfair Display + Inter for Latin, Noto Serif Bengali + Hind Siliguri for Bangla -->
    <link rel="dns-prefetch" href="https://fonts.googleapis.com">
    <link rel="dns-prefetch" href="https://fonts.gstatic.com">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@300;400;500;600;700&family=Inter:wght@300;400;500;600;700&family=Noto+Serif+Bengali:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">

    <!-- Storefront content managed from Admin → সাইট কাস্টমাইজ (no flash of default content) -->
    <script>
        window.__SITE__ = @json($site);
        @if($initialHome)
        window.__HOME__ = @json($initialHome);
        @endif
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @if(!empty($site['seo']['gtm_id']) && preg_match('/^GTM-[A-Za-z0-9]{4,12}$/', $site['seo']['gtm_id']))
    <!-- Google Tag Manager -->
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{{ $site['seo']['gtm_id'] }}');</script>
    @endif

    @if(!empty($site['seo']['ga4_id']) && preg_match('/^G-[A-Za-z0-9]{6,16}$/', $site['seo']['ga4_id']))
    <!-- Google Analytics 4 -->
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $site['seo']['ga4_id'] }}"></script>
    <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','{{ $site['seo']['ga4_id'] }}');</script>
    @endif

    @if(!empty($site['seo']['meta_pixel_id']) && preg_match('/^\d{8,20}$/', $site['seo']['meta_pixel_id']))
    <!-- Meta Pixel -->
    <script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','{{ $site['seo']['meta_pixel_id'] }}');fbq('track','PageView');</script>
    @endif

    <style>
        #site-preloader {
            position: fixed;
            inset: 0;
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #F7F5F0;
            transition: opacity 320ms cubic-bezier(0.22, 1, 0.36, 1), visibility 320ms ease;
        }
        #site-preloader.is-done {
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
        }
        .sp-inner {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 18px;
            transition: transform 320ms cubic-bezier(0.22, 1, 0.36, 1), opacity 260ms ease;
        }
        #site-preloader.is-done .sp-inner {
            transform: translateY(-10px) scale(0.98);
            opacity: 0;
        }
        .sp-logo {
            height: 60px;
            max-width: 210px;
            width: auto;
            object-fit: contain;
            animation: spLogoIn 320ms cubic-bezier(0.22, 1, 0.36, 1) both;
        }
        .sp-bar {
            width: 104px;
            height: 1.5px;
            background: #D8CCBC;
            overflow: hidden;
            border-radius: 999px;
        }
        .sp-bar-fill {
            width: 100%;
            height: 100%;
            background: #111111;
            transform-origin: left center;
            animation: spBarSweep 360ms cubic-bezier(0.22, 1, 0.36, 1) both;
        }
        @keyframes spLogoIn {
            from { opacity: 0; transform: translateY(10px) scale(0.96); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }
        @keyframes spBarSweep {
            from { transform: scaleX(0); }
            to   { transform: scaleX(1); }
        }
        @media (prefers-reduced-motion: reduce) {
            .sp-logo, .sp-bar-fill { animation: none; }
            #site-preloader, .sp-inner { transition-duration: 150ms; }
        }
    </style>
</head>
<body class="bg-[#F7F5F0] text-[#111111] antialiased selection:bg-[#111111] selection:text-white min-h-screen flex flex-col">
    @if($site['branding']['preloader_enabled'] ?? true)
    <!-- Brand Preloader: renders instantly at 0ms on page reload, dismissed smoothly once Vue mounts -->
    <div id="site-preloader" role="status" aria-label="লোড হচ্ছে">
        <div class="sp-inner">
            <img
                src="{{ $site['branding']['logo'] ?: '/images/logo-transparent.png' }}"
                alt="{{ $site['branding']['site_name'] }}"
                class="sp-logo"
            >
            <div class="sp-bar" aria-hidden="true">
                <div class="sp-bar-fill"></div>
            </div>
        </div>
    </div>
    <script>
        window.__PRELOADER_START__ = performance.now();
        window.__dismissPreloader = function () {
            var el = document.getElementById('site-preloader');
            if (!el || el.classList.contains('is-done')) return;
            var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            var minShow = reduced ? 0 : 280;
            var elapsed = performance.now() - (window.__PRELOADER_START__ || 0);
            var wait = Math.max(0, minShow - elapsed);
            setTimeout(function () {
                el.classList.add('is-done');
                setTimeout(function () { el.remove(); }, 340);
            }, wait);
        };
        setTimeout(function () { window.__dismissPreloader && window.__dismissPreloader(); }, 3500);
    </script>
    @endif

    <div id="app" class="flex-1 flex flex-col"></div>
</body>
</html>
