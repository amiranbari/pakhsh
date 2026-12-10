@php
    $stats = $storageStats ?? [
        'total' => 0,
        'fileCount' => 0,
        'imageCount' => 0,
        'largeCount' => 0,
        'average' => 0,
        'largest' => [],
        'status' => 'بهینه',
    ];
    $totalKb = ($stats['total'] ?? 0) / 1024;
    $totalMb = ($stats['total'] ?? 0) / (1024 * 1024);
@endphp

<div class="admin-columns">
  <section class="panel editor" aria-labelledby="quality-title">
    <div class="panel-heading">
      <span class="panel-icon"><x-admin-icon name="eye" /></span>
      <h2 id="quality-title">کنترل کیفیت و حجم عکس‌ها</h2>
    </div>

    <div class="quality-grid">
      <div class="quality-card">
        <span class="quality-label">حجم کل</span>
        <strong>{{ number_format($totalKb, 1) }} KB</strong>
        <small>{{ number_format($totalMb, 2) }} MB</small>
      </div>
      <div class="quality-card">
        <span class="quality-label">تعداد عکس‌ها</span>
        <strong>{{ number_format($stats['imageCount'] ?? 0) }}</strong>
        <small>{{ number_format($stats['fileCount'] ?? 0) }} فایل</small>
      </div>
      <div class="quality-card">
        <span class="quality-label">میانگین حجم</span>
        <strong>{{ number_format(($stats['average'] ?? 0) / 1024, 1) }} KB</strong>
        <small>به ازای هر فایل</small>
      </div>
      <div class="quality-card">
        <span class="quality-label">عکس‌های بزرگ</span>
        <strong>{{ number_format($stats['largeCount'] ?? 0) }}</strong>
        <small>بیش از ۵۰۰ کیلوبایت</small>
      </div>
    </div>

    <p class="quality-summary">
      وضعیت کلی: <span class="quality-status">{{ $stats['status'] }}</span>
    </p>

    <p class="quality-note">
      وضعیت «بهینه» یعنی بزرگ‌ترین عکس از ۵۰۰ کیلوبایت کمتر است و حجم کل کمتر از ۵ مگابایت است.
      اگر عکسی بزرگ‌تر از ۵۰۰ کیلوبایت باشد، آن را کوچک‌تر یا فشرده‌تر کنید.
    </p>

    <h3 class="quality-subtitle">بزرگ‌ترین فایل‌ها</h3>
    @if (! empty($stats['largest']))
      <ul class="quality-list">
        @foreach ($stats['largest'] as $file)
          <li class="@if ($file['size'] > 500 * 1024) quality-large @endif">
            <span class="quality-name" title="{{ $file['name'] }}">{{ \Illuminate\Support\Str::limit($file['name'], 40) }}</span>
            <span class="quality-size">{{ number_format($file['size'] / 1024, 1) }} KB</span>
          </li>
        @endforeach
      </ul>
    @else
      <p class="quality-empty">هنوز عکسی آپلود نشده است.</p>
    @endif
  </section>
</div>
