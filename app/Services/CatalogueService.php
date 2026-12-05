<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Distributor;
use App\Models\Image;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;

class CatalogueService
{
    public const FEED_CACHE_KEY = 'catalogue.feed';

    public const STATE_CACHE_KEY = 'catalogue.state';

    public const HOME_CACHE_KEY = 'catalogue.home';

    public const SETTINGS_CACHE_KEY = 'catalogue.settings';

    /**
     * @var array{
     *     images: array<string, array<string, mixed>>,
     *     brands: array<string, array<string, mixed>>,
     *     categories: array<string, array<string, mixed>>,
     *     products: array<string, array<string, mixed>>,
     *     distributors: array<string, array<string, mixed>>
     * }|null
     */
    private ?array $state = null;

    /**
     * Load the complete catalogue into the flat, ID-keyed shape the frontend expects.
     *
     * @return array{
     *     images: array<string, array<string, mixed>>,
     *     brands: array<string, array<string, mixed>>,
     *     categories: array<string, array<string, mixed>>,
     *     products: array<string, array<string, mixed>>,
     *     distributors: array<string, array<string, mixed>>
     * }
     */
    public function state(): array
    {
        if ($this->state !== null) {
            return $this->state;
        }

        return $this->state = Cache::remember(
            self::STATE_CACHE_KEY,
            (int) config('catalogue.state_cache_seconds', 300),
            fn (): array => $this->loadState()
        );
    }

    /**
     * Read the catalogue tables into the flat state array.
     *
     * @return array{
     *     images: array<string, array<string, mixed>>,
     *     brands: array<string, array<string, mixed>>,
     *     categories: array<string, array<string, mixed>>,
     *     products: array<string, array<string, mixed>>,
     *     distributors: array<string, array<string, mixed>>
     * }
     */
    private function loadState(): array
    {
        $images = [];

        foreach (Image::query()->orderBy('position')->orderBy('id')->get() as $image) {
            $images[$image->id] = $this->withoutNulls([
                'label' => $image->label,
                'path' => $image->path,
                'preview' => $image->preview,
                'detail' => $image->detail,
                'slot' => $image->slot,
                'rows' => $image->rows,
            ]);
        }

        $brands = [];

        foreach (Brand::query()->orderBy('position')->orderBy('id')->get() as $brand) {
            $brands[$brand->id] = $this->withoutNulls([
                'name' => $brand->name,
                'image' => $brand->image_id,
            ]);
        }

        $categories = [];

        foreach (Category::query()->orderBy('position')->orderBy('id')->get() as $category) {
            $categories[$category->id] = $this->withoutNulls([
                'name' => $category->name,
                'parent' => $category->parent_id,
                'brand' => $category->brand_id,
                'image' => $category->image_id,
            ]);
        }

        $products = [];

        foreach (Product::query()->orderBy('position')->orderBy('id')->get() as $product) {
            $products[$product->id] = $this->withoutNulls([
                'name' => $product->name,
                'code' => $product->code,
                'brand' => $product->brand_id,
                'category' => $product->category_id,
                'image' => $product->image_id,
                'type' => $product->type,
                'model' => $product->model,
                'description' => $product->description,
                'sample' => $product->sample,
                'active' => $product->is_active,
                'available' => $product->is_available,
            ]);
        }

        $distributors = [];

        foreach (Distributor::query()->with('brands')->orderBy('position')->orderBy('id')->get() as $distributor) {
            $distributors[$distributor->id] = $this->withoutNulls([
                'name' => $distributor->name,
                'name_en' => $distributor->name_en,
                'image' => $distributor->image_id,
                'cover' => $distributor->cover_image_id,
                'intro' => $distributor->intro,
                'accent' => $distributor->accent,
                'theme' => $distributor->theme,
                'brands' => $distributor->brands->pluck('id')->values()->all(),
            ]);
        }

        return [
            'images' => $images,
            'brands' => $brands,
            'categories' => $categories,
            'products' => $products,
            'distributors' => $distributors,
        ];
    }

    /**
     * Build the JSON payload served to the public catalogue.
     *
     * @return array{
     *     brands: array<string, array<string, mixed>>,
     *     categories: array<string, array<string, mixed>>,
     *     images: array<string, array<string, mixed>>,
     *     products: array<string, array<string, mixed>>
     * }
     */
    public function publicData(?Distributor $distributor = null): array
    {
        $state = $this->state();
        $brands = $state['brands'];

        if ($distributor !== null) {
            $distributorBrands = $state['distributors'][$distributor->id]['brands'] ?? [];

            $brands = array_intersect_key($brands, array_flip($distributorBrands));
        }

        $products = array_filter(
            $state['products'],
            static fn (array $product): bool => isset($brands[$product['brand']])
                && ($product['active'] ?? true)
        );

        $categories = array_filter(
            $state['categories'],
            function (array $category, string|int $id) use ($state, $brands): bool {
                $trail = $this->categoryTrail($state['categories'], (string) $id);
                $root = reset($trail);

                return empty($root['brand']) || isset($brands[$root['brand']]);
            },
            ARRAY_FILTER_USE_BOTH
        );

        $images = [];

        foreach ([$brands, $categories, $products] as $records) {
            foreach ($records as $record) {
                $image = $record['image'] ?? '';

                if ($image !== '' && isset($state['images'][$image])) {
                    $images[$image] = $state['images'][$image];
                }
            }
        }

        return [
            'brands' => $brands,
            'categories' => $categories,
            'images' => $images,
            'products' => $products,
        ];
    }

    /**
     * Follow a category to its root, preventing cycles in malformed data.
     *
     * @param  array<string, array<string, mixed>>  $categories
     * @return array<string, array<string, mixed>>
     */
    public function categoryTrail(array $categories, string $id): array
    {
        $trail = [];

        while (isset($categories[$id]) && ! isset($trail[$id])) {
            $trail[$id] = $categories[$id];
            $id = $categories[$id]['parent'] ?? '';
        }

        return array_reverse($trail, true);
    }

    /**
     * @param  array<string, array<string, mixed>>  $trail
     */
    public function categoryLabel(array $trail): string
    {
        return implode(' › ', array_column($trail, 'name'));
    }

    /**
     * Options for the category pickers in the admin panel.
     *
     * @return list<array{id: string, label: string, brand: string, title: string}>
     */
    public function categoryOptions(?string $exclude = null): array
    {
        $state = $this->state();
        $options = [];

        foreach (array_keys($state['categories']) as $id) {
            $trail = $this->categoryTrail($state['categories'], (string) $id);

            if ($exclude !== null && $exclude !== '' && isset($trail[$exclude])) {
                continue;
            }

            $root = reset($trail);
            $brand = $root['brand'] ?? '';
            $label = $this->categoryLabel($trail);

            if (isset($state['brands'][$brand])) {
                $label = $state['brands'][$brand]['name'].' › '.$label;
            }

            $options[] = [
                'id' => (string) $id,
                'label' => $label,
                'brand' => $brand,
                'title' => $state['categories'][$id]['name'],
            ];
        }

        return $options;
    }

    public function forgetFeedCache(): void
    {
        Cache::forget(self::FEED_CACHE_KEY);
    }

    public function refresh(): void
    {
        $this->state = null;

        Cache::forget(self::STATE_CACHE_KEY);
        Cache::forget(self::HOME_CACHE_KEY);
        $this->forgetFeedCache();
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function withoutNulls(array $values): array
    {
        return array_filter($values, static fn (mixed $value): bool => $value !== null);
    }
}
