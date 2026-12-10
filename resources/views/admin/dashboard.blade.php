@php
    use App\Enums\AdminSection;

    $hasRecords = $section->hasRecords();
    $isImages = $section->isImages();
    $addedLabel = 'افزودن '.$section->singular();
    $addHref = route('admin.index', array_filter([
        'section' => $section->value,
        'edit' => $edit !== '' ? $edit : null,
        'parent' => $section === AdminSection::Categories ? request()->query('parent') : null,
    ])).'#catalogue-editor';
    $recordSingular = $section->singular();
    $imageLabel = match ($section) {
        AdminSection::Brands => 'لوگوی برند',
        AdminSection::Distributors => 'لوگوی پخش',
        default => 'عکس',
    };
    $recordName = (string) ($record['name'] ?? '');
    $recordImage = $selectedImage;
    $selectedBrands = $record['brands'] ?? [];
@endphp
<!doctype html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>مدیریت کاتالوگ | {{ $settings['site_name'] ?? 'گروه آرسام' }}</title>
  <link rel="stylesheet" href="{{ asset('assets/fonts/vazirmatn.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/admin/admin.css') }}">
  <script src="{{ asset('assets/admin/admin.js') }}" defer></script>
</head>
<body>
  <div class="admin-shell">
    <aside class="admin-sidebar" id="admin-sidebar" aria-label="پنل مدیریت">
      <div class="brand-lockup">
        <span class="admin-mark"><x-admin-icon name="brand" /></span>
        <strong>{{ $settings['site_name'] ?? 'گروه آرسام' }}</strong>
      </div>
      <nav class="section-nav" aria-label="بخش‌های مدیریت">
        @foreach (AdminSection::cases() as $item)
          <a href="{{ route('admin.index', ['section' => $item->value]) }}" @if ($item === $section) aria-current="page" @endif>
            <x-admin-icon :name="$item->icon()" />
            <span>{{ $item->label() }}</span>
          </a>
        @endforeach
      </nav>
      <form class="sidebar-logout" method="post" action="{{ route('admin.logout') }}">
        @csrf
        <button type="submit"><x-admin-icon name="logout" /><span>خروج</span></button>
      </form>
    </aside>

    <div class="admin-content">
      <header class="admin-toolbar">
        <button class="sidebar-toggle" type="button" aria-label="باز کردن منو" aria-expanded="false" aria-controls="admin-sidebar">
          <x-admin-icon name="menu" />
        </button>
        <span>مدیریت کاتالوگ</span>
        <a class="toolbar-link" href="{{ route('home') }}"><x-admin-icon name="public" /><span>مشاهدهٔ کاتالوگ</span></a>
      </header>

      <main class="workspace">
        <div class="page-title">
          <div class="page-title-label">
            <h1>{{ $section->label() }}</h1>
            @if ($hasRecords)
              <span class="record-count">{{ count($records) }} مورد</span>
            @endif
          </div>
          @if ($hasRecords)
            <a class="primary workspace-action" href="{{ $addHref }}"><x-admin-icon name="plus" /><span>{{ $addedLabel }}</span></a>
          @endif
        </div>

        @if (session('error'))
          <p class="message error" role="alert">{{ session('error') }}</p>
        @endif
        @if (session('notice'))
          <p class="message success" role="status">{{ session('notice') }}</p>
        @endif
        @if (session('warning'))
          <p class="message warning" role="status">{{ session('warning') }}</p>
        @endif
        @if ($errors->any())
          <p class="message error" role="alert">{{ $errors->first() }}</p>
        @endif

        @if ($section === AdminSection::Brands)
          @include('admin.partials.import')
        @endif

        @if ($section->isSettings())
          @include('admin.partials.settings')
        @elseif ($section->isQuality())
          @include('admin.partials.quality')
        @elseif ($section->isSms())
          @include('admin.partials.sms')
        @else
          <div class="admin-columns">
            <section class="panel collection" aria-labelledby="collection-title">
              <div class="panel-heading">
                <span class="panel-icon"><x-admin-icon :name="$section->icon()" /></span>
                <h2 id="collection-title">{{ $isImages ? 'عکس‌های کتابخانه' : 'فهرست '.$section->label() }}</h2>
              </div>
              <div class="search-control">
                <x-admin-icon name="search" />
                <input class="list-search" id="record-search" type="search" aria-label="جست‌وجو در فهرست" placeholder="جست‌وجو در فهرست">
              </div>

              @if ($section === AdminSection::Distributors)
                <p class="copy-status" id="copy-status" role="status"></p>
                <div class="distribution-link" id="copy-fallback" hidden>
                  <label for="copy-url">لینک کاتالوگ</label>
                  <input id="copy-url" type="text" dir="ltr" readonly>
                </div>
              @endif

              @if ($isImages)
                <div class="media-grid" id="record-list">
                  @foreach ($imagesNewestFirst as $id => $image)
                    <article class="media-item @if ((string) $id === $edit) active-record @endif" data-name="{{ $image['label'] }}">
                      <x-thumb :image="$image" />
                      <span>{{ $image['label'] }}</span>
                      <x-record-actions section="images" :id="(string) $id" :name="$image['label']" :selected="(string) $id === $edit" />
                    </article>
                  @endforeach
                </div>
              @else
                <ul class="record-list" id="record-list">
                  @foreach ($records as $id => $item)
                    <li class="@if ((string) $id === $edit) active-record @endif" data-name="{{ $item['name'].' '.($subtitles[$id] ?? '') }}">
                      @if (isset($state['images'][$item['image'] ?? '']))
                        <x-thumb :image="$state['images'][$item['image']]" />
                      @else
                        <span class="record-symbol"><x-admin-icon :name="$section->icon()" /></span>
                      @endif
                      <div class="record-text">
                        <strong>
                          {{ $item['name'] }}
                          @if ($section === AdminSection::Products)
                            @if (! ($item['active'] ?? true))
                              <span class="status-badge inactive">غیرفعال</span>
                            @endif
                            @if (! ($item['available'] ?? true))
                              <span class="status-badge unavailable">ناموجود</span>
                            @endif
                          @endif
                        </strong>
                        @if (! empty($subtitles[$id]))
                          <small>{{ $subtitles[$id] }}</small>
                        @endif
                      </div>
                      <x-record-actions :section="$section->value" :id="(string) $id" :name="$item['name']" :available="$item['available'] ?? true" :selected="(string) $id === $edit" />
                    </li>
                  @endforeach
                </ul>
              @endif

              <p id="list-empty" class="list-empty" @if ($records) hidden @endif>موردی برای نمایش وجود ندارد.</p>
            </section>

            <section class="panel editor" id="catalogue-editor" aria-labelledby="editor-title" tabindex="-1">
              <div class="panel-heading">
                <span class="panel-icon"><x-admin-icon :name="$edit !== '' ? 'edit' : 'plus'" /></span>
                <h2 id="editor-title">
                  {{ $isImages
                      ? ($edit !== '' ? 'ویرایش عکس' : 'آپلود عکس')
                      : (($edit !== '' ? 'ویرایش ' : 'ثبت ').$recordSingular) }}
                </h2>
              </div>

              <form method="post"
                    class="record-form"
                    @if ($isImages) enctype="multipart/form-data" @endif
                    action="{{ $isImages ? route('admin.images.store') : route('admin.records.store', ['section' => $section->value]) }}">
                @csrf
                @if ($edit !== '')
                  <input type="hidden" name="record_id" value="{{ $edit }}">
                @endif

                @if ($isImages)
                  @if ($edit !== '' && $record)
                    <div class="photo-field">
                      <x-thumb :image="$record" />
                      <span>{{ $record['label'] ?? '' }}</span>
                    </div>
                  @endif
                  <label for="photo">{{ $edit !== '' ? 'جایگزینی فایل تصویر (اختیاری)' : 'فایل تصویر' }}</label>
                  <input id="photo" name="photo[]" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="photo-limit" @if ($edit === '') multiple required @endif>
                  <small id="photo-limit">JPG، PNG یا WebP تا ۸ مگابایت و ۲۵ مگاپیکسل. عکس برای نمایش در کاتالوگ به WebP تبدیل می‌شود.</small>
                  <label for="label">نام عکس</label>
                  <input id="label" name="label" maxlength="120" placeholder="مثلاً یخچال دو در" value="{{ $record['label'] ?? '' }}" @if ($edit !== '') required @endif>
                @else
                  <label for="name">نام {{ $recordSingular }}</label>
                  <input id="name" name="name" maxlength="120" value="{{ $recordName }}" required>

                  @if ($section === AdminSection::Products)
                    <label for="code">کد محصول</label>
                    <input id="code" name="code" maxlength="80" value="{{ $record['code'] ?? '' }}" dir="ltr">
                    <small>کد محصول برای ورود اکسل و علامت‌گذاری خودکار محصولات ناموجود استفاده می‌شود.</small>

                    <div class="field-pair">
                      <div>
                        <label for="brand">برند</label>
                        <select id="brand" name="brand" required>
                          <option value="">انتخاب برند</option>
                          @foreach ($state['brands'] as $id => $brand)
                            <option value="{{ $id }}" @selected((string) ($record['brand'] ?? '') === (string) $id)>{{ $brand['name'] }}</option>
                          @endforeach
                        </select>
                      </div>
                      <div>
                        <label for="category">دسته‌بندی</label>
                        <select id="category" name="category" required>
                          <option value="">انتخاب دسته</option>
                          @foreach ($categoryOptions as $option)
                            <option value="{{ $option['id'] }}" data-brand="{{ $option['brand'] }}" data-title="{{ $option['title'] }}" @selected((string) ($record['category'] ?? '') === $option['id'])>{{ $option['label'] }}</option>
                          @endforeach
                        </select>
                      </div>
                      <div>
                        <label for="type">گروه محصول</label>
                        <input id="type" name="type" maxlength="120" value="{{ $record['type'] ?? '' }}" placeholder="مثلاً یخچال و فریزر">
                      </div>
                      <div>
                        <label for="model">مدل یا کد کالا</label>
                        <input id="model" name="model" maxlength="120" value="{{ $record['model'] ?? '' }}">
                      </div>
                    </div>
                    <label for="description">توضیحات و مشخصات محصول</label>
                    <textarea id="description" name="description" rows="5" maxlength="3000" required>{{ $record['description'] ?? '' }}</textarea>
                  @endif

                  @if ($section === AdminSection::Categories)
                    <label for="parent">دستهٔ بالادست</label>
                    <select id="parent" name="parent">
                      <option value="">دستهٔ اصلی</option>
                      @foreach ($parentCategoryOptions as $option)
                        <option value="{{ $option['id'] }}" data-brand="{{ $option['brand'] }}" data-title="{{ $option['title'] }}" @selected((string) ($record['parent'] ?? '') === $option['id'])>{{ $option['label'] }}</option>
                      @endforeach
                    </select>
                    <div id="category-brand-field" class="category-brand-field">
                      <label for="category-brand">برند دستهٔ اصلی</label>
                      <select id="category-brand" name="brand">
                        <option value="">مشترک بین برندها</option>
                        @foreach ($state['brands'] as $id => $brand)
                          <option value="{{ $id }}" @selected((string) ($record['brand'] ?? '') === (string) $id)>{{ $brand['name'] }}</option>
                        @endforeach
                      </select>
                    </div>
                  @endif

                  @if ($section === AdminSection::Distributors)
                    @if ($edit !== '')
                      @php($distributionUrl = route('distribution.show', ['distributor' => $edit]))
                      <div class="distribution-link">
                        <label for="distribution-url">لینک اختصاصی کاتالوگ</label>
                        <input id="distribution-url" dir="ltr" type="text" value="{{ $distributionUrl }}" readonly>
                        <a href="{{ $distributionUrl }}" target="_blank" rel="noopener">باز کردن کاتالوگ</a>
                      </div>
                    @endif
                    <label for="intro">معرفی پخش</label>
                    <textarea id="intro" name="intro" rows="5" maxlength="3000" placeholder="متن معرفی این پخش">{{ $record['intro'] ?? '' }}</textarea>
                    <small>این متن در صفحهٔ اختصاصی پخش نمایش داده می‌شود و توضیحات سئوی همان صفحه را می‌سازد.</small>
                    <div class="field-pair">
                      <div>
                        <label for="name_en">نام لاتین</label>
                        <input id="name_en" name="name_en" maxlength="120" dir="ltr" value="{{ $record['name_en'] ?? '' }}" placeholder="مثلاً SABZEVAR">
                        <small>تیتر بزرگ پس‌زمینهٔ صفحهٔ اول همین پخش.</small>
                      </div>
                      <div>
                        <label for="theme">نوع صفحهٔ اول</label>
                        <select id="theme" name="theme">
                          <option value="logo" @selected(($record['theme'] ?? 'logo') !== 'cover')>لوگومحور</option>
                          <option value="cover" @selected(($record['theme'] ?? 'logo') === 'cover')>تصویر پس‌زمینه</option>
                        </select>
                        <small>در حالت تصویر پس‌زمینه، کاور انتخاب‌شده تمام پهنای صفحهٔ اول را پر می‌کند.</small>
                      </div>
                      <div>
                        <label for="accent">رنگ تأکیدی</label>
                        <input id="accent" name="accent" maxlength="7" dir="ltr" pattern="#[0-9a-fA-F]{6}" value="{{ $record['accent'] ?? '' }}" placeholder="#e8c993">
                        <small>کد رنگ شش‌رقمی؛ خالی بماند رنگ پیش‌فرض سایت استفاده می‌شود.</small>
                      </div>
                    </div>
                    <div class="photo-field">
                      <input type="hidden" name="cover" id="cover" value="{{ $record['cover'] ?? '' }}">
                      <div id="cover-preview"><x-thumb :image="$selectedCover" /></div>
                      <div>
                        <span id="cover-name">{{ $selectedCover['label'] ?? 'تصویر پس‌زمینه‌ای انتخاب نشده است' }}</span>
                        <button type="button" data-media-target="cover" data-media-preview="cover-preview" data-media-name="cover-name" data-media-empty="تصویر پس‌زمینه‌ای انتخاب نشده است" aria-haspopup="dialog">انتخاب تصویر پس‌زمینه</button>
                        <button type="button" data-media-clear="cover" data-media-preview="cover-preview" data-media-name="cover-name" data-media-empty="تصویر پس‌زمینه‌ای انتخاب نشده است" @if (! $selectedCover) hidden @endif>برداشتن تصویر پس‌زمینه</button>
                      </div>
                    </div>
                    <small>تصویر پس‌زمینه بهتر است افقی و بزرگ باشد (تا ۱۶۰۰ پیکسل).</small>
                    <fieldset class="brand-checks">
                      <legend>برندهای این پخش</legend>
                      @foreach ($state['brands'] as $id => $brand)
                        <label>
                          <input type="checkbox" name="brands[]" value="{{ $id }}" @checked(in_array((string) $id, $selectedBrands, true))>
                          {{ $brand['name'] }}
                        </label>
                      @endforeach
                    </fieldset>
                  @endif

                  <div class="photo-field">
                    <input type="hidden" name="image" id="image" value="{{ $selectedImage ? ($record['image'] ?? '') : '' }}">
                    <div id="photo-preview"><x-thumb :image="$selectedImage" /></div>
                    <div>
                      <span id="photo-name">{{ $selectedImage['label'] ?? $imageLabel.'ی انتخاب نشده است' }}</span>
                      <button type="button" id="pick-photo" aria-haspopup="dialog">انتخاب {{ $imageLabel }} از کتابخانه</button>
                      @if ($section !== AdminSection::Products)
                        <button type="button" id="clear-photo" @if (! $selectedImage) hidden @endif>برداشتن {{ $imageLabel }}</button>
                      @endif
                    </div>
                  </div>
                  @if ($section === AdminSection::Products)
                    <small>{{ $imageLabel }} محصول الزامی است.</small>
                  @elseif ($section === AdminSection::Brands)
                    <small>لوگو در کاتالوگ و صفحه‌های عمومی کنار نام برند نمایش داده می‌شود.</small>
                  @elseif ($section === AdminSection::Distributors)
                    <small>لوگو در سربرگ صفحهٔ اختصاصی پخش، تصویر اشتراک‌گذاری و داده‌های سئو استفاده می‌شود.</small>
                  @endif
                @endif

                <button class="primary" type="submit">{{ $isImages && $edit === '' ? 'آپلود عکس' : 'ذخیره در کاتالوگ' }}</button>
              </form>
            </section>
          </div>
        @endif
      </main>
    </div>
  </div>

  @if ($isImages)
    <dialog id="upload-status" class="media-picker upload-status" aria-labelledby="upload-title" aria-describedby="upload-detail">
      <div class="upload-orbit" aria-hidden="true"><x-admin-icon name="image" /></div>
      <div role="status" aria-live="polite">
        <h2 id="upload-title">در حال آماده‌سازی عکس</h2>
        <p id="upload-detail">اندازه و حجم تصویر برای کاتالوگ تنظیم می‌شود.</p>
      </div>
    </dialog>
  @endif

  @if (in_array($section, [AdminSection::Products, AdminSection::Categories, AdminSection::Sms], true))
    <dialog class="media-picker choice-picker" id="choice-picker" aria-labelledby="choice-title">
      <header class="panel-heading">
        <span class="panel-icon"><x-admin-icon :name="$section->icon()" /></span>
        <h2 id="choice-title"></h2>
        <form method="dialog"><button class="icon-action" aria-label="بستن"><x-admin-icon name="close" /></button></form>
      </header>
      <div class="search-control">
        <x-admin-icon name="search" />
        <input id="choice-search" type="search" placeholder="جست‌وجو در گزینه‌ها" aria-label="جست‌وجو در گزینه‌ها">
      </div>
      <div id="choice-options"></div>
      <p id="choice-empty" role="status" hidden>گزینه‌ای پیدا نشد.</p>
    </dialog>
  @endif

  @if (! $isImages && ! $section->isSms())
    <dialog class="media-picker" id="media-picker" aria-labelledby="media-title">
      <header class="panel-heading">
        <span class="panel-icon"><x-admin-icon name="image" /></span>
        <h2 id="media-title">انتخاب عکس</h2>
        <form method="dialog"><button class="icon-action" autofocus aria-label="بستن"><x-admin-icon name="close" /></button></form>
      </header>
      <div class="search-control">
        <x-admin-icon name="search" />
        <input id="media-search" type="search" aria-label="جست‌وجوی عکس" placeholder="جست‌وجوی نام عکس">
      </div>
      <div class="media-upload"
           data-media-upload
           data-upload-url="{{ route('admin.images.inline') }}"
           data-upload-token="{{ csrf_token() }}">
        <input id="media-upload-input" type="file" accept="image/jpeg,image/png,image/webp" multiple hidden>
        <label class="media-upload-button" for="media-upload-input"><x-admin-icon name="plus" /><span>آپلود عکس جدید</span></label>
        <p class="media-upload-status" data-upload-status role="status" aria-live="polite"></p>
      </div>
      <small class="media-upload-hint">عکس تازه همان‌جا در کتابخانه ذخیره و انتخاب می‌شود. عکس قبل از ارسال کوچک و به WebP تبدیل می‌شود.</small>
      <div class="media-grid" id="media-list">
        @foreach ($imagesNewestFirst as $id => $image)
          <button class="media-item" type="button" data-image="{{ $id }}" data-name="{{ $image['label'] }}">
            <x-thumb :image="$image" />
            <span>{{ $image['label'] }}</span>
          </button>
        @endforeach
      </div>
      <p id="media-empty" class="list-empty" hidden>عکسی پیدا نشد.</p>
    </dialog>
  @endif
  <div class="sidebar-backdrop" id="sidebar-backdrop" hidden></div>
</body>
</html>
