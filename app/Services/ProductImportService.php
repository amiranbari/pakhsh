<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class ProductImportService
{
    public function __construct(
        private ProductExcelReader $reader,
        private ProductNameParser $parser,
        private CatalogueService $catalogue,
    ) {}

    /**
     * Import a supplier spreadsheet into the brand's category tree.
     *
     * @return array{
     *     created: int,
     *     updated: int,
     *     unavailable: int,
     *     categories: int,
     *     categories_removed: int,
     *     rows: int,
     *     warnings: list<string>
     * }
     */
    public function import(Brand $brand, string $path): array
    {
        $spreadsheet = $this->reader->read($path);
        $result = DB::transaction(function () use ($brand, $spreadsheet): array {
            $rootCategories = [];
            $subcategories = [];
            $categoriesCreated = 0;
            $created = 0;
            $updated = 0;
            $seenCodes = [];

            $categoryPosition = (int) Category::query()->max('position') + 1;
            $productPosition = (int) Product::query()->max('position') + 1;
            $existingProducts = Product::query()
                ->where('brand_id', $brand->id)
                ->whereNotNull('code')
                ->get()
                ->keyBy(static fn (Product $product): string => (string) $product->code);

            foreach ($spreadsheet['rows'] as $row) {
                $parsed = $this->parser->parse($brand->name, $row['name']);
                $rootKey = mb_strtolower($parsed['category']);

                if (! isset($rootCategories[$rootKey])) {
                    $root = Category::query()
                        ->where('brand_id', $brand->id)
                        ->whereNull('parent_id')
                        ->where('name', $parsed['category'])
                        ->first();

                    if ($root === null) {
                        $root = $this->createCategory($parsed['category'], $brand->id, null, $categoryPosition++);
                        $categoriesCreated++;
                    }

                    $rootCategories[$rootKey] = $root;
                }

                $root = $rootCategories[$rootKey];
                $categoryId = $root->id;

                if ($parsed['subcategory'] !== '') {
                    $subcategoryKey = $root->id.'|'.mb_strtolower($parsed['subcategory']);

                    if (! isset($subcategories[$subcategoryKey])) {
                        $subcategory = Category::query()
                            ->where('parent_id', $root->id)
                            ->where('name', $parsed['subcategory'])
                            ->first();

                        if ($subcategory === null) {
                            $subcategory = $this->createCategory($parsed['subcategory'], null, $root->id, $categoryPosition++);
                            $categoriesCreated++;
                        }

                        $subcategories[$subcategoryKey] = $subcategory;
                    }

                    $categoryId = $subcategories[$subcategoryKey]->id;
                }

                $product = $existingProducts[$row['code']] ?? null;

                if ($product === null) {
                    $product = new Product;
                    $product->id = bin2hex(random_bytes(10));
                    $product->position = $productPosition++;
                    $product->is_active = true;
                    $created++;
                } else {
                    $updated++;
                }

                $product->fill([
                    'name' => $parsed['product'],
                    'code' => $row['code'],
                    'brand_id' => $brand->id,
                    'category_id' => $categoryId,
                    'type' => $parsed['category'],
                    'description' => $row['name'],
                    'is_available' => true,
                ]);

                $product->save();

                $existingProducts[$row['code']] = $product;
                $seenCodes[$row['code']] = true;
            }

            $unavailable = Product::query()
                ->where('brand_id', $brand->id)
                ->whereNotNull('code')
                ->whereNotIn('code', array_keys($seenCodes))
                ->where('is_available', true)
                ->update(['is_available' => false]);

            $categoriesRemoved = $this->removeEmptyCategories($brand);

            return [
                'created' => $created,
                'updated' => $updated,
                'unavailable' => $unavailable,
                'categories' => $categoriesCreated,
                'categories_removed' => $categoriesRemoved,
                'rows' => count($spreadsheet['rows']),
                'warnings' => $spreadsheet['warnings'],
            ];
        });

        $this->catalogue->refresh();

        return $result;
    }

    private function createCategory(string $name, ?string $brandId, ?string $parentId, int $position): Category
    {
        $category = new Category;
        $category->id = bin2hex(random_bytes(10));
        $category->name = $name;
        $category->brand_id = $brandId;
        $category->parent_id = $parentId;
        $category->image_id = null;
        $category->position = $position;
        $category->save();

        return $category;
    }

    /**
     * Remove empty categories that were left behind by an older taxonomy.
     */
    private function removeEmptyCategories(Brand $brand): int
    {
        $categoryIds = $this->categoryTreeIds($brand);
        $removed = 0;

        while ($categoryIds !== []) {
            $ids = Category::query()
                ->whereIn('id', $categoryIds)
                ->whereDoesntHave('products')
                ->whereDoesntHave('children')
                ->pluck('id')
                ->all();

            if ($ids === []) {
                break;
            }

            $deleted = Category::query()->whereIn('id', $ids)->delete();

            if ($deleted === 0) {
                break;
            }

            $removed += $deleted;
            $categoryIds = array_values(array_diff($categoryIds, $ids));
        }

        return $removed;
    }

    /**
     * @return list<string>
     */
    private function categoryTreeIds(Brand $brand): array
    {
        $ids = Category::query()
            ->where('brand_id', $brand->id)
            ->pluck('id')
            ->all();

        $frontier = $ids;

        while ($frontier !== []) {
            $children = Category::query()
                ->whereIn('parent_id', $frontier)
                ->pluck('id')
                ->all();

            $children = array_values(array_diff($children, $ids));

            if ($children === []) {
                break;
            }

            $ids = array_merge($ids, $children);
            $frontier = $children;
        }

        return $ids;
    }
}
