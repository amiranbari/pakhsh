<!doctype html>
<html lang="fa" dir="rtl"
      data-catalogue-feed="{{ route('catalogue.feed') }}"
      data-catalogue-seed="{{ asset('catalogue-seed.js') }}"
      data-media-base="{{ url('/') }}/">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $pageTitle }}</title>
  <meta name="description" content="{{ $seo['description'] }}">
  @if ($seo['keywords'] !== '')
    <meta name="keywords" content="{{ $seo['keywords'] }}">
  @endif
  <link rel="canonical" href="{{ $seo['canonical'] }}">
  <meta name="robots" content="{{ $seo['robots'] }}">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="{{ $seo['site_name'] }}">
  <meta property="og:title" content="{{ $pageTitle }}">
  <meta property="og:description" content="{{ $seo['description'] }}">
  <meta property="og:url" content="{{ $seo['canonical'] }}">
  <meta property="og:locale" content="fa_IR">
  @if ($seo['image'] !== null)
    <meta property="og:image" content="{{ $seo['image'] }}">
  @endif
  <meta name="twitter:card" content="{{ $seo['image'] !== null ? 'summary_large_image' : 'summary' }}">
  <meta name="twitter:title" content="{{ $pageTitle }}">
  <meta name="twitter:description" content="{{ $seo['description'] }}">
  @if ($seo['image'] !== null)
    <meta name="twitter:image" content="{{ $seo['image'] }}">
  @endif
  <script type="application/ld+json">{!! $seo['json_ld'] !!}</script>
  <link rel="stylesheet" href="{{ asset('assets/fonts/vazirmatn.css') }}">
  <link rel="stylesheet" href="{{ asset('styles.css') }}">
  <link rel="preload" href="{{ asset('assets/fonts/vazirmatn-v16-arabic.woff2') }}" as="font" type="font/woff2" crossorigin>
  @if (($hero['theme'] ?? '') === 'cover' && ($hero['cover']['src'] ?? null) !== null)
    <link rel="preload" as="image" href="{{ $hero['cover']['src'] }}" @if (($hero['cover']['detail'] ?? null) !== null) imagesrcset="{{ $hero['cover']['detail'] }} 800w, {{ $hero['cover']['src'] }} 1600w" imagesizes="100vw" @endif>
  @endif
  @if ($inlineData !== null)
    <script type="application/json" id="catalogue-data">{!! $inlineData !!}</script>
  @endif
  <script src="{{ asset('catalogue-language.js') }}" defer></script>
  <script src="{{ asset('catalogue.js') }}" defer></script>
</head>
<body>
  @php
      $hero = $hero ?? null;
      $mastheadName = trim((string) ($hero['name'] ?? ''));
      $mastheadName = $mastheadName !== '' ? $mastheadName : $seo['site_name'];
      $mastheadLogo = ($hero['logo'] ?? null) ?? $seo['logo'];
  @endphp

  <header class="masthead shell" id="top">
    <a class="wordmark @if ($hero !== null) wordmark--brand @endif" href="{{ route('home') }}">
      @if ($mastheadLogo !== null)
        <img class="wordmark-logo" src="{{ $mastheadLogo }}" alt="" width="32" height="32" decoding="async">
      @else
        <span class="mini-mark" aria-hidden="true"></span>
      @endif
      <span data-i18n>{{ $mastheadName }}</span>
    </a>
    <span class="masthead-label" data-i18n>{{ $hero !== null ? '' : 'معرفی مجموعه' }}</span>
    <details class="language-picker" id="language-picker" hidden>
      <summary aria-label="انتخاب زبان" data-i18n-label>
        <span class="language-globe" aria-hidden="true"></span>
        <span id="language-code" aria-hidden="true" dir="ltr">FA</span>
      </summary>
      <div class="language-options" role="group" aria-label="انتخاب زبان" data-i18n-label>
        <button type="button" data-language="fa" lang="fa" dir="rtl" aria-pressed="true">فارسی</button>
        <button type="button" data-language="en" lang="en" dir="ltr" aria-pressed="false">English</button>
      </div>
    </details>
  </header>

  <main>
    @include('partials.landing', ['hero' => $hero ?? null])

    <section class="catalogue shell" id="catalogue" aria-labelledby="brands-title" tabindex="-1">
      <p class="catalogue-loading" id="catalogue-loading" role="status">در حال بارگذاری کاتالوگ…</p>
      <noscript>برای مرور کاتالوگ، جاوااسکریپت را فعال کنید.</noscript>
      <div class="catalogue-actions">
        <a class="back-top" href="#top" data-i18n>بازگشت به معرفی</a>
      </div>
    </section>
  </main>
</body>
</html>
