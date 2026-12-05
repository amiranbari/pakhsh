<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AdminSection;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveRecordRequest;
use App\Services\CatalogueAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Throwable;

class RecordController extends Controller
{
    public function store(SaveRecordRequest $request, string $section, CatalogueAdminService $admin): RedirectResponse
    {
        $adminSection = $this->section($section);

        try {
            $data = $request->validated();
            $recordId = isset($data['record_id']) ? (string) $data['record_id'] : null;
            unset($data['record_id']);

            $admin->saveRecord($adminSection, $recordId, $data);
        } catch (ValidationException $error) {
            throw $error;
        } catch (Throwable $error) {
            report($error);

            return back()
                ->withInput()
                ->with('error', 'ذخیره‌سازی انجام نشد. دوباره تلاش کنید.');
        }

        return redirect()
            ->route('admin.index', ['section' => $adminSection->value])
            ->with('notice', 'تغییرات در کاتالوگ ذخیره شد.');
    }

    public function toggleProduct(string $product, CatalogueAdminService $admin): RedirectResponse
    {
        try {
            $available = $admin->toggleProduct($product);
        } catch (ValidationException $error) {
            throw $error;
        } catch (Throwable $error) {
            report($error);

            return back()->with('error', 'تغییر وضعیت محصول انجام نشد. دوباره تلاش کنید.');
        }

        return back()->with(
            'notice',
            $available
                ? 'محصول موجود شد و در کاتالوگ نمایش داده می‌شود.'
                : 'محصول ناموجود شد و با برچسب «ناموجود» در کاتالوگ می‌ماند.'
        );
    }

    public function destroy(Request $request, string $section, CatalogueAdminService $admin): RedirectResponse
    {
        $adminSection = $this->section($section);
        $validated = $request->validate(
            ['record_id' => ['required', 'string', 'max:80']],
            [
                'record_id.required' => 'موردی برای حذف انتخاب نشده است.',
                'record_id.max' => 'شناسهٔ مورد انتخاب‌شده معتبر نیست.',
            ]
        );

        try {
            $admin->deleteRecord($adminSection, $validated['record_id']);
        } catch (ValidationException $error) {
            throw $error;
        } catch (Throwable $error) {
            report($error);

            return back()->with('error', 'حذف انجام نشد. دوباره تلاش کنید.');
        }

        return redirect()
            ->route('admin.index', ['section' => $adminSection->value])
            ->with('notice', 'مورد انتخاب‌شده حذف شد.');
    }

    private function section(string $section): AdminSection
    {
        $adminSection = AdminSection::tryFrom($section);

        abort_if(
            $adminSection === null || ! $adminSection->hasRecords() || $adminSection->isImages(),
            404
        );

        return $adminSection;
    }
}
