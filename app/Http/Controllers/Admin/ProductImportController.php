<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportProductsRequest;
use App\Models\Brand;
use App\Services\ProductImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProductImportController extends Controller
{
    public function store(ImportProductsRequest $request, ProductImportService $importer): RedirectResponse
    {
        $brand = Brand::query()->findOrFail($request->validated('brand'));
        $file = $request->file('file');

        if (! $file instanceof UploadedFile) {
            throw ValidationException::withMessages([
                'file' => 'فایل اکسل را انتخاب کنید.',
            ]);
        }

        $path = $file->getRealPath();

        if (! is_string($path) || $path === '') {
            throw ValidationException::withMessages([
                'file' => 'فایل اکسل قابل خواندن نیست. دوباره تلاش کنید.',
            ]);
        }

        try {
            $result = $importer->import($brand, $path);
        } catch (ValidationException $error) {
            throw $error;
        } catch (Throwable $error) {
            report($error);

            return back()
                ->withInput()
                ->with('error', 'ورود فایل اکسل انجام نشد. ساختار فایل را بررسی کنید.');
        }

        $notice = sprintf(
            'ورود اکسل کامل شد: %d محصول جدید، %d محصول به‌روزرسانی‌شده، %d محصول ناموجود و %d دسته‌بندی ساخته شد.',
            $result['created'],
            $result['updated'],
            $result['unavailable'],
            $result['categories'],
        );

        if ($result['categories_removed'] > 0) {
            $notice .= sprintf(' %d دسته خالی قدیمی هم حذف شد.', $result['categories_removed']);
        }

        $response = redirect()
            ->route('admin.index', ['section' => 'brands', 'import' => $brand->id])
            ->with('notice', $notice);

        if ($result['warnings'] !== []) {
            $warnings = array_slice($result['warnings'], 0, 5);
            $suffix = count($result['warnings']) > count($warnings) ? ' ...' : '';
            $response->with('warning', implode(' ', $warnings).$suffix);
        }

        return $response;
    }
}
