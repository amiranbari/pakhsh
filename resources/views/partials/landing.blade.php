@php
    $heroName = $hero['name'] ?? $seo['site_name'];
    $heroWordmark = trim((string) ($hero['name_en'] ?? ''));
    $heroWordmark = $heroWordmark !== '' ? $heroWordmark : 'ARSAM';
    $heroIntro = $hero['intro'] ?? $intro;
    $heroLogo = $hero['logo'] ?? null;
    $heroCover = $hero['cover'] ?? null;
    $heroAccent = $hero['accent'] ?? null;
    $heroAbout = $about !== '' ? $about : $seo['about'];
    $coverArt = $heroCover !== null && ($hero['theme'] ?? 'logo') === 'cover';
@endphp

<div class="landing shell"@if ($heroAccent !== null) style="--accent: {{ $heroAccent }}"@endif>
  <div class="brand-art @if ($coverArt) brand-art--cover @endif" aria-hidden="true">
    @if ($coverArt)
      <img class="brand-cover"
           src="{{ $heroCover['src'] }}"
           @if ($heroCover['detail'] !== null) srcset="{{ $heroCover['detail'] }} 800w, {{ $heroCover['src'] }} 1600w" sizes="100vw" @endif
           alt="" fetchpriority="high" decoding="async">
    @endif
    @if ($heroWordmark !== '')
      <span class="art-type" lang="en" dir="ltr" style="--wm-scale: {{ round(max(mb_strlen($heroWordmark), 1) * 0.62, 2) }}">{{ $heroWordmark }}</span>
    @endif
  </div>

  <section class="intro" aria-labelledby="brand">
    <div class="brand-tile" aria-hidden="true">
      @if ($heroLogo !== null)
        <img class="brand-logo" src="{{ $heroLogo }}" alt="" decoding="async">
      @else
        <div class="monogram"><i></i><i></i><i></i><i></i></div>
      @endif
    </div>
    <h1 id="brand" data-i18n>{{ $heroName }}</h1>
    @if ($heroIntro !== '')
      <p dir="auto" data-i18n>{{ $heroIntro }}</p>
    @endif
  </section>

  <div class="entry">
    <details class="about">
      <summary>
        <span data-i18n>{{ $hero !== null ? 'دربارهٔ پخش' : 'دربارهٔ مجموعه' }}</span>
        <span class="toggle" aria-hidden="true"></span>
      </summary>
      <div class="about-content">
        <p data-i18n>{{ $heroAbout }}</p>
      </div>
    </details>
    <a class="menu" href="#catalogue" data-i18n>مشاهدهٔ کاتالوگ</a>
  </div>
</div>
