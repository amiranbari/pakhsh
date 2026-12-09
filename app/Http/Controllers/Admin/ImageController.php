<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AdminSection;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreImageRequest;
use App\Services\CatalogueAdminService;
use App\Services\ImageStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Throwable;

class ImageController extends Controller
{
    public function store(StoreImageRequest $request, ImageStorageService $images): RedirectResponse
    {
        $recordId = $request->validated('record_id');
        $recordId = is_string($recordId) && $recordId !== '' ? $recordId : null;

        try {
            $images->store(
                $recordId,
                $request->validated('label'),
                $request->file('photo')
            );
        } catch (ValidationException $error) {
            throw $error;
        } catch (Throwable $error) {
            report($error);

            return back()
                ->withInput()
                ->with('error', 'ذخیره‌سازی انجام نشد. دوباره تلاش کنید.');
        }

        return redirect()
            ->route('admin.index', ['section' => AdminSection::Images->value])
            ->with('notice', $recordId === null ? 'عکس به کتابخانه اضافه شد.' : 'تغییرات در کاتالوگ ذخیره شد.');
    }

    /**
     * Store an image straight from a page that is picking one, without a trip
     * to the library section first.
     */
    public function storeInline(StoreImageRequest $request, ImageStorageService $images): JsonResponse
    {
        try {
            $image = $images->store(null, null, $request->file('photo'));
        } catch (ValidationException $error) {
            return response()->json([
                'message' => $error->validator->errors()->first('photo') ?: 'بارگذاری عکس انجام نشد.',
                'errors' => $error->errors(),
            ], 422);
        } catch (Throwable $error) {
            report($error);

            return response()->json([
                'message' => 'ذخیره‌سازی انجام نشد. دوباره تلاش کنید.',
            ], 500);
        }

        return response()->json([
            'id' => $image->id,
            'name' => $image->label,
            'url' => asset($image->preview ?? $image->path),
        ], 201);
    }

    public function destroy(Request $request, CatalogueAdminService $admin): RedirectResponse
    {
        $validated = $request->validate(
            ['record_id' => ['required', 'string', 'max:80']],
            [
                'record_id.required' => 'عکسی برای حذف انتخاب نشده است.',
                'record_id.max' => 'شناسهٔ عکس معتبر نیست.',
            ]
        );

        try {
            $admin->deleteRecord(AdminSection::Images, $validated['record_id']);
        } catch (ValidationException $error) {
            throw $error;
        } catch (Throwable $error) {
            report($error);

            return back()->with('error', 'حذف انجام نشد. دوباره تلاش کنید.');
        }

        return redirect()
            ->route('admin.index', ['section' => AdminSection::Images->value])
            ->with('notice', 'مورد انتخاب‌شده حذف شد.');
    }
}
