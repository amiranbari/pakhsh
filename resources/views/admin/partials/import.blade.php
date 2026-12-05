@php
    $selectedImportBrand = (string) old('brand', $importBrandId ?? '');
@endphp

<section class="panel import-panel" id="excel-import" aria-labelledby="excel-import-title">
  <div class="panel-heading">
    <span class="panel-icon"><x-admin-icon name="upload" /></span>
    <h2 id="excel-import-title">ورود محصولات از فایل اکسل</h2>
  </div>

  <form method="post"
        class="record-form"
        action="{{ route('admin.import.products') }}"
        enctype="multipart/form-data">
    @csrf

    <div class="field-pair">
      <div>
        <label for="import-brand">برند</label>
        <select id="import-brand" name="brand" required>
          <option value="">انتخاب برند</option>
          @foreach ($state['brands'] as $id => $brand)
            <option value="{{ $id }}" @selected($selectedImportBrand === (string) $id)>{{ $brand['name'] }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label for="import-file">فایل اکسل (.xlsx)</label>
        <input id="import-file"
               name="file"
               type="file"
               accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
               required>
      </div>
    </div>

    <small>
      فایل باید حداقل ستون‌های «کد محصول» و «نام» را داشته باشد. نام هر ردیف به‌صورت خودکار به
      دسته‌بندی، زیردسته‌بندی (اندازه) و محصول تبدیل می‌شود؛ مثلاً «کاترمررنگ100میل ان1» به
      «رنگ مو ← 100 میل ← ان1». کد جدید به فهرست اضافه می‌شود، کد موجود به‌روزرسانی می‌شود و
      محصولات این برند که کدشان در فایل جدید نباشد با برچسب «ناموجود» در کاتالوگ می‌مانند؛
      با ورود دوبارهٔ همان کد، دوباره موجود خواهند شد.
    </small>

    <button class="primary" type="submit">ورود از اکسل</button>
  </form>
</section>
