@php
    use App\Enums\AdminSection;
@endphp

<div class="admin-columns">
  <section class="panel editor" id="catalogue-editor" aria-labelledby="seo-title" tabindex="-1">
    <div class="panel-heading">
      <span class="panel-icon"><x-admin-icon name="search" /></span>
      <h2 id="seo-title">سئو، لوگو و معرفی مجموعه</h2>
    </div>

    <form method="post" class="record-form" action="{{ route('admin.settings.update') }}">
      @csrf

      <label for="site_name">نام مجموعه</label>
      <input id="site_name" name="site_name" maxlength="120" value="{{ old('site_name', $settings['site_name'] ?? '') }}" required>

      <label for="about">توضیح کوتاه دربارهٔ مجموعه</label>
      <textarea id="about" name="about" rows="3" maxlength="500" aria-describedby="about-hint">{{ old('about', $settings['about'] ?? '') }}</textarea>
      <small id="about-hint">این متن در بخش «دربارهٔ مجموعه» صفحهٔ اصلی و در صورت خالی بودن توضیحات متا استفاده می‌شود.</small>

      <label for="seo_title">عنوان سئو (title)</label>
      <input id="seo_title" name="seo_title" maxlength="70" value="{{ old('seo_title', $settings['seo_title'] ?? '') }}" aria-describedby="seo-title-hint">
      <small id="seo-title-hint">حدود ۶۰ نویسه؛ معمولاً «نام مجموعه | معرفی مجموعه» بهترین نتیجه را می‌دهد.</small>

      <label for="seo_description">توضیحات متا (description)</label>
      <textarea id="seo_description" name="seo_description" rows="3" maxlength="170" aria-describedby="seo-description-hint">{{ old('seo_description', $settings['seo_description'] ?? '') }}</textarea>
      <small id="seo-description-hint">حدود ۱۵۵ نویسه؛ در نتایج گوگل و شبکه‌های اجتماعی نمایش داده می‌شود.</small>

      <label for="seo_keywords">کلمات کلیدی</label>
      <input id="seo_keywords" name="seo_keywords" maxlength="255" value="{{ old('seo_keywords', $settings['seo_keywords'] ?? '') }}" aria-describedby="seo-keywords-hint">
      <small id="seo-keywords-hint">با ویرگول جدا کنید.</small>

      <div class="photo-field">
        <input type="hidden" name="site_logo" id="site_logo" value="{{ old('site_logo', $settings['site_logo'] ?? '') }}">
        <div id="site-logo-preview"><x-thumb :image="$settingsLogo" /></div>
        <div>
          <span id="site-logo-name">{{ $settingsLogo['label'] ?? 'لوگویی انتخاب نشده است' }}</span>
          <button type="button" data-media-target="site_logo" data-media-preview="site-logo-preview" data-media-name="site-logo-name" aria-haspopup="dialog">انتخاب لوگو از کتابخانه</button>
          <button type="button" data-media-clear="site_logo" data-media-preview="site-logo-preview" data-media-name="site-logo-name" @if (! $settingsLogo) hidden @endif>برداشتن لوگو</button>
        </div>
      </div>
      <small>لوگو در سربرگ صفحهٔ عمومی کنار نام مجموعه نمایش داده می‌شود. برای بارگذاری لوگوی تازه، در پنجرهٔ انتخاب لوگو دکمهٔ «آپلود عکس جدید» را بزنید.</small>

      <div class="photo-field">
        <input type="hidden" name="seo_image" id="seo_image" value="{{ old('seo_image', $settings['seo_image'] ?? '') }}">
        <div id="seo-image-preview"><x-thumb :image="$settingsShareImage" /></div>
        <div>
          <span id="seo-image-name">{{ $settingsShareImage['label'] ?? 'عکسی انتخاب نشده است' }}</span>
          <button type="button" data-media-target="seo_image" data-media-preview="seo-image-preview" data-media-name="seo-image-name" aria-haspopup="dialog">انتخاب عکس اشتراک‌گذاری</button>
          <button type="button" data-media-clear="seo_image" data-media-preview="seo-image-preview" data-media-name="seo-image-name" @if (! $settingsShareImage) hidden @endif>برداشتن عکس</button>
        </div>
      </div>
      <small>عکس پیش‌نمایش در شبکه‌های اجتماعی (Open Graph). اگر خالی بماند، لوگو استفاده می‌شود.</small>

      <button class="primary" type="submit">ذخیرهٔ تنظیمات</button>
    </form>
  </section>

  <section class="panel" aria-labelledby="cache-title">
    <div class="panel-heading">
      <span class="panel-icon"><x-admin-icon name="package" /></span>
      <h2 id="cache-title">سرعت و کش</h2>
    </div>
    <p>فهرست کاتالوگ و تنظیمات سئو در کش نگه داشته می‌شوند تا هر بازدید به دیتابیس مراجعه نکند.</p>
    <ul class="cache-facts">
      <li>کش کاتالوگ و تنظیمات: تا {{ $cacheMinutes }} دقیقه</li>
      <li>خروجی کاتالوگ عمومی و صفحهٔ اصلی: تا ۱ دقیقه</li>
      <li>سربرگ‌های مرورگر (Cache-Control و ETag): برای صفحهٔ اصلی ۶۰ ثانیه و کاتالوگ پخش ۱۲۰ ثانیه</li>
    </ul>
    <p>هر تغییری در پنل، کش را خودکار پاک می‌کند. اگر داده‌ها را بیرون از پنل عوض کردید، یک بار کش را خالی کنید.</p>
    <form method="post" action="{{ route('admin.cache.clear') }}">
      @csrf
      <button class="primary" type="submit">پاک‌سازی کش</button>
    </form>
  </section>
</div>
