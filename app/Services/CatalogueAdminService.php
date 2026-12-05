<?php

namespace App\Services;

use App\Enums\AdminSection;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Distributor;
use App\Models\Image;
use App\Models\Product;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CatalogueAdminService
{
    public function __construct(
        private CatalogueService $catalogue,
        private ImageStorageService $images,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveRecord(AdminSection $section, ?string $recordId, array $data): string
    {
        if (! $section->hasRecords() || $section->isImages()) {
            throw ValidationException::withMessages([
                'record_id' => 'این بخش قابل ویرایش نیست.',
            ]);
        }

        $recordId = $recordId !== null && $recordId !== '' ? $recordId : null;

        $id = DB::transaction(function () use ($section, $recordId, $data): string {
            $name = trim((string) Arr::get($data, 'name', ''));

            if ($name === '') {
                throw ValidationException::withMessages([
                    'name' => 'نام را وارد کنید.',
                ]);
            }

            return match ($section) {
                AdminSection::Brands => $this->saveBrand($recordId, $name, $data),
                AdminSection::Categories => $this->saveCategory($recordId, $name, $data),
                AdminSection::Products => $this->saveProduct($recordId, $name, $data),
                AdminSection::Distributors => $this->saveDistributor($recordId, $name, $data),
                default => throw ValidationException::withMessages([
                    'record_id' => 'این بخش قابل ویرایش نیست.',
                ]),
            };
        });

        $this->catalogue->refresh();

        return $id;
    }

    public function deleteRecord(AdminSection $section, string $recordId): void
    {
        if ($section->isSms()) {
            throw ValidationException::withMessages([
                'record_id' => 'این بخش قابل حذف نیست.',
            ]);
        }

        if ($section->isImages()) {
            $image = Image::query()->find($recordId);

            if ($image === null) {
                throw ValidationException::withMessages([
                    'record_id' => 'موردی برای حذف پیدا نشد.',
                ]);
            }

            $this->images->delete($image);
            $this->catalogue->refresh();

            return;
        }

        DB::transaction(function () use ($section, $recordId): void {
            match ($section) {
                AdminSection::Brands => $this->deleteBrand($recordId),
                AdminSection::Categories => $this->deleteCategory($recordId),
                AdminSection::Products => $this->deleteProduct($recordId),
                AdminSection::Distributors => $this->deleteDistributor($recordId),
                default => throw ValidationException::withMessages([
                    'record_id' => 'این بخش قابل حذف نیست.',
                ]),
            };
        });

        $this->catalogue->refresh();
    }

    /**
     * Flip a product's availability while keeping it visible in the catalogue.
     */
    public function toggleProduct(string $recordId): bool
    {
        $available = DB::transaction(function () use ($recordId): bool {
            $product = Product::query()->find($recordId);

            if ($product === null) {
                throw ValidationException::withMessages([
                    'record_id' => 'این محصول در کاتالوگ پیدا نشد.',
                ]);
            }

            $product->is_available = ! $product->is_available;
            $product->save();

            return (bool) $product->is_available;
        });

        $this->catalogue->refresh();

        return $available;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function saveBrand(?string $recordId, string $name, array $data): string
    {
        $brand = $recordId !== null ? Brand::query()->find($recordId) : null;

        if ($recordId !== null && $brand === null) {
            throw ValidationException::withMessages([
                'record_id' => 'این مورد در کاتالوگ پیدا نشد.',
            ]);
        }

        $imageId = $this->nullableId(Arr::get($data, 'image'));

        if ($imageId !== null && ! Image::query()->whereKey($imageId)->exists()) {
            throw ValidationException::withMessages([
                'image' => 'عکس انتخاب‌شده پیدا نشد.',
            ]);
        }

        $brand ??= new Brand;
        $brand->fill([
            'name' => $name,
            'image_id' => $imageId,
        ]);

        if (! $brand->exists) {
            $brand->id = $recordId ?? bin2hex(random_bytes(10));
            $brand->position = (int) Brand::query()->max('position') + 1;
        }

        $brand->save();

        return $brand->id;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function saveCategory(?string $recordId, string $name, array $data): string
    {
        $category = $recordId !== null ? Category::query()->find($recordId) : null;

        if ($recordId !== null && $category === null) {
            throw ValidationException::withMessages([
                'record_id' => 'این مورد در کاتالوگ پیدا نشد.',
            ]);
        }

        $parentId = $this->nullableId(Arr::get($data, 'parent'));
        $brandId = $parentId === null ? $this->nullableId(Arr::get($data, 'brand')) : null;
        $imageId = $this->nullableId(Arr::get($data, 'image'));
        $state = $this->catalogue->state();
        $categories = $state['categories'];

        if ($recordId !== null && $parentId !== null) {
            $parentTrail = $this->catalogue->categoryTrail($categories, $parentId);

            if (isset($parentTrail[$recordId])) {
                throw ValidationException::withMessages([
                    'parent' => 'دسته نمی‌تواند زیرمجموعهٔ خودش یا یکی از فرزندانش باشد.',
                ]);
            }
        }

        if ($brandId !== null && ! isset($state['brands'][$brandId])) {
            throw ValidationException::withMessages([
                'brand' => 'برند انتخاب‌شده پیدا نشد.',
            ]);
        }

        if ($imageId !== null && ! isset($state['images'][$imageId])) {
            throw ValidationException::withMessages([
                'image' => 'عکس انتخاب‌شده پیدا نشد.',
            ]);
        }

        $category ??= new Category;
        $category->fill([
            'name' => $name,
            'parent_id' => $parentId,
            'brand_id' => $brandId,
            'image_id' => $imageId,
        ]);

        if (! $category->exists) {
            $category->id = $recordId ?? bin2hex(random_bytes(10));
            $category->position = (int) Category::query()->max('position') + 1;
        }

        $category->save();

        if ($category->id === null) {
            return '';
        }

        $categories[$category->id] = [
            'name' => $category->name,
            'parent' => $category->parent_id ?? '',
            'brand' => $category->brand_id ?? '',
            'image' => $category->image_id ?? '',
        ];

        foreach (Product::query()->get() as $product) {
            $trail = $this->catalogue->categoryTrail($categories, $product->category_id);

            if (! array_key_exists($category->id, $trail)) {
                continue;
            }

            $root = reset($trail);
            $rootBrand = $root['brand'] ?? '';

            if ($rootBrand !== '' && $rootBrand !== $product->brand_id) {
                throw ValidationException::withMessages([
                    'parent' => 'این تغییر، دستهٔ محصولات ثبت‌شده را به برند دیگری منتقل می‌کند.',
                ]);
            }
        }

        return $category->id;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function saveProduct(?string $recordId, string $name, array $data): string
    {
        $product = $recordId !== null ? Product::query()->find($recordId) : null;

        if ($recordId !== null && $product === null) {
            throw ValidationException::withMessages([
                'record_id' => 'این مورد در کاتالوگ پیدا نشد.',
            ]);
        }

        $brandId = $this->nullableId(Arr::get($data, 'brand'));
        $categoryId = $this->nullableId(Arr::get($data, 'category'));
        $imageId = $this->nullableId(Arr::get($data, 'image'));
        $state = $this->catalogue->state();

        if ($brandId === null || ! isset($state['brands'][$brandId])) {
            throw ValidationException::withMessages([
                'brand' => 'برند انتخاب‌شده پیدا نشد.',
            ]);
        }

        if ($categoryId === null || ! isset($state['categories'][$categoryId])) {
            throw ValidationException::withMessages([
                'category' => 'دسته‌بندی انتخاب‌شده پیدا نشد.',
            ]);
        }

        $image = $imageId !== null ? $state['images'][$imageId] ?? null : null;

        if ($image === null) {
            throw ValidationException::withMessages([
                'image' => 'عکس محصول را انتخاب کنید.',
            ]);
        }

        $trail = $this->catalogue->categoryTrail($state['categories'], $categoryId);
        $root = reset($trail);
        $rootBrand = $root['brand'] ?? '';

        if ($rootBrand !== '' && $rootBrand !== $brandId) {
            throw ValidationException::withMessages([
                'category' => 'این دسته‌بندی به برند انتخاب‌شده تعلق ندارد.',
            ]);
        }

        $code = $this->nullableText(Arr::get($data, 'code'));

        if ($code !== null) {
            $duplicate = Product::query()
                ->where('brand_id', $brandId)
                ->where('code', $code)
                ->when($product !== null, static fn ($query) => $query->where('id', '!=', $product->id))
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'code' => 'این کد محصول قبلاً برای همین برند ثبت شده است.',
                ]);
            }
        }

        $product ??= new Product;
        $product->fill([
            'name' => $name,
            'code' => $code,
            'brand_id' => $brandId,
            'category_id' => $categoryId,
            'image_id' => $imageId,
            'type' => $this->nullableText(Arr::get($data, 'type')),
            'model' => $this->nullableText(Arr::get($data, 'model')),
            'description' => (string) Arr::get($data, 'description', ''),
            'sample' => ($image['rows'] ?? 0) > 0,
            'is_active' => $product->exists ? $product->is_active : true,
        ]);

        if (! $product->exists) {
            $product->id = $recordId ?? bin2hex(random_bytes(10));
            $product->position = (int) Product::query()->max('position') + 1;
        }

        $product->save();

        return $product->id;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function saveDistributor(?string $recordId, string $name, array $data): string
    {
        $distributor = $recordId !== null ? Distributor::query()->find($recordId) : null;

        if ($recordId !== null && $distributor === null) {
            throw ValidationException::withMessages([
                'record_id' => 'این مورد در کاتالوگ پیدا نشد.',
            ]);
        }

        $brandIds = collect(Arr::get($data, 'brands', []))
            ->filter(static fn (mixed $id): bool => is_string($id) && $id !== '')
            ->unique()
            ->values();

        $validBrands = Brand::query()->whereKey($brandIds->all())->pluck('id')->all();

        if (count($validBrands) !== $brandIds->count()) {
            throw ValidationException::withMessages([
                'brands' => 'برندهای پخش را دوباره انتخاب کنید.',
            ]);
        }

        $imageId = $this->nullableId(Arr::get($data, 'image'));

        if ($imageId !== null && ! Image::query()->whereKey($imageId)->exists()) {
            throw ValidationException::withMessages([
                'image' => 'عکس انتخاب‌شده پیدا نشد.',
            ]);
        }

        $coverId = $this->nullableId(Arr::get($data, 'cover'));

        if ($coverId !== null && ! Image::query()->whereKey($coverId)->exists()) {
            throw ValidationException::withMessages([
                'cover' => 'تصویر پس‌زمینهٔ انتخاب‌شده پیدا نشد.',
            ]);
        }

        $accent = $this->nullableText(Arr::get($data, 'accent'));
        $accent = $accent !== null ? strtolower($accent) : null;

        if ($accent !== null && preg_match('/^#[0-9a-f]{6}$/D', $accent) !== 1) {
            throw ValidationException::withMessages([
                'accent' => 'کد رنگ باید در قالب #RRGGBB وارد شود.',
            ]);
        }

        $distributor ??= new Distributor;
        $distributor->fill([
            'name' => $name,
            'name_en' => $this->nullableText(Arr::get($data, 'name_en')),
            'image_id' => $imageId,
            'cover_image_id' => $coverId,
            'intro' => $this->nullableText(Arr::get($data, 'intro')),
            'accent' => $accent,
            'theme' => Arr::get($data, 'theme') === 'cover' ? 'cover' : 'logo',
        ]);

        if (! $distributor->exists) {
            $distributor->id = $recordId ?? bin2hex(random_bytes(10));
            $distributor->position = (int) Distributor::query()->max('position') + 1;
        }

        $distributor->save();

        $sync = [];

        foreach ($validBrands as $position => $brandId) {
            $sync[$brandId] = ['position' => $position];
        }

        $distributor->brands()->sync($sync);

        return $distributor->id;
    }

    private function deleteBrand(string $recordId): void
    {
        $brand = Brand::query()->find($recordId);

        if ($brand === null) {
            throw ValidationException::withMessages([
                'record_id' => 'موردی برای حذف پیدا نشد.',
            ]);
        }

        if (Product::query()->where('brand_id', $recordId)->exists() || Category::query()->where('brand_id', $recordId)->exists()) {
            throw ValidationException::withMessages([
                'record_id' => 'این برند به محصول یا دسته‌بندی وصل است. ابتدا ارتباط آن‌ها را تغییر دهید.',
            ]);
        }

        if ($brand->distributors()->exists()) {
            throw ValidationException::withMessages([
                'record_id' => 'این برند در یک پخش انتخاب شده است. ابتدا آن را از برندهای آن پخش بردارید.',
            ]);
        }

        $brand->delete();
    }

    private function deleteCategory(string $recordId): void
    {
        $category = Category::query()->find($recordId);

        if ($category === null) {
            throw ValidationException::withMessages([
                'record_id' => 'موردی برای حذف پیدا نشد.',
            ]);
        }

        if (Category::query()->where('parent_id', $recordId)->exists()) {
            throw ValidationException::withMessages([
                'record_id' => 'این دسته زیرمجموعه دارد. ابتدا زیرمجموعه‌ها را جابه‌جا یا حذف کنید.',
            ]);
        }

        if (Product::query()->where('category_id', $recordId)->exists()) {
            throw ValidationException::withMessages([
                'record_id' => 'در این دسته محصول ثبت شده است. ابتدا دستهٔ محصولات را تغییر دهید یا آن‌ها را حذف کنید.',
            ]);
        }

        $category->delete();
    }

    private function deleteProduct(string $recordId): void
    {
        $product = Product::query()->find($recordId);

        if ($product === null) {
            throw ValidationException::withMessages([
                'record_id' => 'موردی برای حذف پیدا نشد.',
            ]);
        }

        $product->delete();
    }

    private function deleteDistributor(string $recordId): void
    {
        $distributor = Distributor::query()->find($recordId);

        if ($distributor === null) {
            throw ValidationException::withMessages([
                'record_id' => 'موردی برای حذف پیدا نشد.',
            ]);
        }

        $distributor->brands()->detach();
        $distributor->delete();
    }

    private function nullableId(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }

    private function nullableText(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
