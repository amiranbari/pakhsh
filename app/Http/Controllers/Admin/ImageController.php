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
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Throwable;

class ImageController extends Controller
{
    public function store(StoreImageRequest $request, ImageStorageService $images): RedirectResponse
    {
        $recordId = $request->validated('record_id');
        $recordId = is_string($recordId) && $recordId !== '' ? $recordId : null;

        $label = $request->validated('label');

        $files = $request->file('photo');
        $files = is_array($files)
            ? array_values(array_filter($files, static fn ($file): bool => $file instanceof UploadedFile))
            : ($files instanceof UploadedFile ? [$files] : []);

        if ($recordId !== null) {
            try {
                $images->store($recordId, $label, $files[0] ?? null);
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
                ->with('notice', 'تغییرات در کاتالوگ ذخیره شد.');
        }

        if ($files === []) {
            try {
                $images->store(null, $label, null);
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
                ->with('notice', 'عکس به کتابخانه اضافه شد.');
        }

        $count = 0;

        try {
            $storeLabel = count($files) === 1 ? $label : null;

            foreach ($files as $file) {
                $images->store(null, $storeLabel, $file);
                $count++;
            }
        } catch (ValidationException $error) {
            throw $error;
        } catch (Throwable $error) {
            report($error);

            return back()
                ->withInput()
                ->with('error', 'ذخیره‌سازی انجام نشد. دوباره تلاش کنید.');
        }

        $notice = $count === 1
            ? 'عکس به کتابخانه اضافه شد.'
            : $count.' عکس به کتابخانه اضافه شد.';

        return redirect()
            ->route('admin.index', ['section' => AdminSection::Images->value])
            ->with('notice', $notice);
    }

    /**
     * Store an image straight from a page that is picking one, without a trip
     * to the library section first.
     */
    public function storeInline(StoreImageRequest $request, ImageStorageService $images): JsonResponse
    {
        try {
            $file = $request->file('photo');
            $file = is_array($file) ? ($file[0] ?? null) : $file;
            $image = $images->store(null, null, $file);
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
