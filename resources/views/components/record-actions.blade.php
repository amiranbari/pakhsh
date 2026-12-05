@props([
    'section',
    'id',
    'name',
    'available' => true,
    'selected' => false,
])

@php
    $confirm = $section === 'distributors'
        ? '«'.$name.'» حذف شود؟ لینک اختصاصی این پخش از دسترس خارج می‌شود.'
        : '«'.$name.'» حذف شود؟';
    $destroyRoute = $section === 'images'
        ? route('admin.images.destroy')
        : route('admin.records.destroy', ['section' => $section]);
@endphp

<div class="record-actions">
    @if ($section === 'categories')
        <a class="record-action-link"
           href="{{ route('admin.index', ['section' => 'categories', 'parent' => $id]) }}#catalogue-editor">افزودن زیرمجموعه</a>
    @elseif ($section === 'brands')
        <a class="record-action-link"
           href="{{ route('admin.index', ['section' => 'brands', 'import' => $id]) }}#excel-import">ورود اکسل</a>
    @elseif ($section === 'distributors')
        @php($url = route('distribution.show', ['distributor' => $id]))
        <a class="record-action-link" href="{{ $url }}" target="_blank" rel="noopener">کاتالوگ</a>
        <button type="button" class="icon-action" data-copy-url="{{ $url }}" aria-label="کپی لینک {{ $name }}" title="کپی لینک کاتالوگ">
            <x-admin-icon name="copy" />
        </button>
    @endif

    @if ($section === 'products')
        <form method="post" action="{{ route('admin.products.toggle', ['product' => $id]) }}">
            @csrf
            <button type="submit"
                    class="icon-action toggle-action"
                    aria-label="{{ $available ? 'ناموجود کردن' : 'موجود کردن' }} {{ $name }}"
                    title="{{ $available ? 'ناموجود کردن محصول' : 'موجود کردن محصول' }}">
                <x-admin-icon :name="$available ? 'eye-off' : 'eye'" />
            </button>
        </form>
    @endif

    <a class="icon-action"
       href="{{ route('admin.index', ['section' => $section, 'edit' => $id]) }}#catalogue-editor"
       @if ($selected) aria-current="true" @endif
       aria-label="ویرایش {{ $name }}"
       title="ویرایش">
        <x-admin-icon name="edit" />
    </a>

    <form method="post" action="{{ $destroyRoute }}" data-confirm="{{ $confirm }}">
        @csrf
        <input type="hidden" name="record_id" value="{{ $id }}">
        <button type="submit" class="icon-action delete-action" aria-label="حذف {{ $name }}" title="حذف">
            <x-admin-icon name="delete" />
        </button>
    </form>
</div>
