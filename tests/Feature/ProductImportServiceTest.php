<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Services\CatalogueAdminService;
use App\Services\CatalogueService;
use App\Services\ProductImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesProductSpreadsheets;
use Tests\TestCase;

class ProductImportServiceTest extends TestCase
{
    use CreatesProductSpreadsheets;
    use RefreshDatabase;

    public function test_it_creates_categories_subcategories_and_products(): void
    {
        $brand = $this->brand();
        $path = $this->createProductSpreadsheet([
            ['5900001', 'کاترمررنگ100میل ان1'],
            ['5900002', 'کاترمررنگ100میل ان2'],
        ]);

        try {
            $result = app(ProductImportService::class)->import($brand, $path);
        } finally {
            @unlink($path);
        }

        $this->assertSame(2, $result['created']);
        $this->assertSame(0, $result['updated']);
        $this->assertSame(0, $result['unavailable']);
        $this->assertSame(2, $result['categories']);

        $category = Category::query()
            ->where('brand_id', $brand->id)
            ->whereNull('parent_id')
            ->where('name', 'رنگ مو')
            ->first();

        $this->assertNotNull($category);

        $subcategory = Category::query()
            ->where('parent_id', $category->id)
            ->where('name', '100 میل')
            ->first();

        $this->assertNotNull($subcategory);

        $product = Product::query()->where('code', '5900001')->first();

        $this->assertNotNull($product);
        $this->assertSame('ان1', $product->name);
        $this->assertSame($brand->id, $product->brand_id);
        $this->assertSame($subcategory->id, $product->category_id);
        $this->assertSame('رنگ مو', $product->type);
        $this->assertTrue($product->is_active);
        $this->assertTrue($product->is_available);
    }

    public function test_it_marks_products_missing_from_the_next_file_as_unavailable(): void
    {
        $brand = $this->brand();
        $importer = app(ProductImportService::class);

        $first = $this->createProductSpreadsheet([
            ['5900001', 'کاترمررنگ100میل ان1'],
            ['5900002', 'کاترمررنگ100میل ان2'],
        ]);

        try {
            $importer->import($brand, $first);
        } finally {
            @unlink($first);
        }

        $second = $this->createProductSpreadsheet([
            ['5900001', 'کاترمررنگ100میل ان1'],
        ]);

        try {
            $result = $importer->import($brand, $second);
        } finally {
            @unlink($second);
        }

        $this->assertSame(0, $result['created']);
        $this->assertSame(1, $result['updated']);
        $this->assertSame(1, $result['unavailable']);
        $this->assertSame(0, $result['categories']);

        $available = Product::query()->where('code', '5900001')->firstOrFail();
        $missing = Product::query()->where('code', '5900002')->firstOrFail();

        $this->assertTrue($available->is_active);
        $this->assertTrue($available->is_available);
        $this->assertTrue($missing->is_active);
        $this->assertFalse($missing->is_available);
    }

    public function test_a_returning_code_becomes_available_again(): void
    {
        $brand = $this->brand();
        $importer = app(ProductImportService::class);

        $first = $this->createProductSpreadsheet([
            ['5900001', 'کاترمررنگ100میل ان1'],
            ['5900002', 'کاترمررنگ100میل ان2'],
        ]);

        $importer->import($brand, $first);

        $second = $this->createProductSpreadsheet([
            ['5900001', 'کاترمررنگ100میل ان1'],
        ]);

        try {
            $importer->import($brand, $second);
        } finally {
            @unlink($second);
        }

        try {
            $result = $importer->import($brand, $first);
        } finally {
            @unlink($first);
        }

        $this->assertSame(2, $result['updated']);
        $this->assertSame(0, $result['unavailable']);
        $this->assertSame(2, Product::query()->where('is_available', true)->count());
    }

    public function test_reimporting_restores_a_manually_marked_unavailable_product(): void
    {
        $brand = $this->brand();
        $importer = app(ProductImportService::class);
        $path = $this->createProductSpreadsheet([
            ['5900001', 'کاترمررنگ100میل ان1'],
        ]);

        try {
            $importer->import($brand, $path);

            $product = Product::query()->where('code', '5900001')->firstOrFail();
            app(CatalogueAdminService::class)->toggleProduct($product->id);

            $importer->import($brand, $path);
        } finally {
            @unlink($path);
        }

        $product->refresh();

        $this->assertTrue($product->is_active);
        $this->assertTrue($product->is_available);
    }

    public function test_it_creates_a_product_directly_under_a_category_without_a_size(): void
    {
        $brand = $this->brand();
        $path = $this->createProductSpreadsheet([
            ['5900100', 'کاترمر ماسک موی'],
        ]);

        try {
            app(ProductImportService::class)->import($brand, $path);
        } finally {
            @unlink($path);
        }

        $category = Category::query()
            ->where('brand_id', $brand->id)
            ->where('name', 'ماسک مو')
            ->first();

        $this->assertNotNull($category);
        $this->assertSame(0, Category::query()->where('parent_id', $category->id)->count());

        $product = Product::query()->where('code', '5900100')->first();

        $this->assertNotNull($product);
        $this->assertSame($category->id, $product->category_id);
    }

    public function test_an_admin_can_mark_a_product_unavailable_without_hiding_it(): void
    {
        $brand = $this->brand();
        $path = $this->createProductSpreadsheet([
            ['5900001', 'کاترمررنگ100میل ان1'],
        ]);

        try {
            app(ProductImportService::class)->import($brand, $path);
        } finally {
            @unlink($path);
        }

        $product = Product::query()->where('code', '5900001')->firstOrFail();
        $admin = app(CatalogueAdminService::class);

        $this->assertFalse($admin->toggleProduct($product->id));
        $product->refresh();
        $this->assertFalse($product->is_available);
        $this->assertTrue($product->is_active);

        $catalogue = app(CatalogueService::class)->publicData();
        $this->assertArrayHasKey($product->id, $catalogue['products']);
        $this->assertFalse($catalogue['products'][$product->id]['available']);

        $this->assertTrue($admin->toggleProduct($product->id));
        $product->refresh();
        $this->assertTrue($product->is_available);
        $this->assertTrue($product->is_active);
    }

    public function test_it_builds_stable_categories_for_a_second_supplier(): void
    {
        $brand = $this->brand('بتیس', 'brand-betis');
        $path = $this->createProductSpreadsheet([
            ['200194', 'بتیس فوم گریفروت(چرب و مختلط) 150 میل'],
            ['4200088', 'بتیس تستر کرم مرطوب کننده 50% پوست خشک1000 میل'],
            ['4200094', 'بتیس ضد تعریق بانوان'],
            ['4200093', 'بتیس کرم کالاندولا 50میل'],
            ['4200092', 'بتیس شامپو 4لیتری'],
        ]);

        try {
            $result = app(ProductImportService::class)->import($brand, $path);
        } finally {
            @unlink($path);
        }

        $this->assertSame(5, $result['created']);
        $this->assertSame(9, $result['categories']);

        $this->assertSame(
            5,
            Category::query()->where('brand_id', $brand->id)->count()
        );

        $roots = Category::query()
            ->where('brand_id', $brand->id)
            ->orderBy('name')
            ->pluck('name')
            ->all();

        $this->assertEqualsCanonicalizing(
            ['فوم', 'تستر', 'ضد تعریق', 'کرم', 'شامپو'],
            $roots
        );

        $foam = Category::query()
            ->where('brand_id', $brand->id)
            ->where('name', 'فوم')
            ->firstOrFail();

        $subcategory = Category::query()
            ->where('parent_id', $foam->id)
            ->where('name', '150 میل')
            ->firstOrFail();

        $product = Product::query()->where('code', '200194')->firstOrFail();

        $this->assertSame('گریفروت (چرب و مختلط)', $product->name);
        $this->assertSame($subcategory->id, $product->category_id);
        $this->assertSame('150 میل', $product->category->name);
    }

    public function test_it_moves_products_out_of_old_categories_and_removes_them(): void
    {
        $brand = $this->brand('بتیس', 'brand-betis');
        $oldRoot = $this->categoryRecord('فوم گریفروت (چرب و مختلط)', $brand->id);
        $oldSubcategory = $this->categoryRecord('150 میل', null, $oldRoot->id);

        Product::query()->create([
            'id' => bin2hex(random_bytes(10)),
            'name' => 'فوم گریفروت (چرب و مختلط)',
            'code' => '200194',
            'brand_id' => $brand->id,
            'category_id' => $oldSubcategory->id,
            'type' => 'فوم گریفروت (چرب و مختلط)',
            'description' => 'بتیس فوم گریفروت(چرب و مختلط) 150 میل',
            'is_active' => true,
            'position' => 0,
        ]);

        $path = $this->createProductSpreadsheet([
            ['200194', 'بتیس فوم گریفروت(چرب و مختلط) 150 میل'],
        ]);

        try {
            $result = app(ProductImportService::class)->import($brand, $path);
        } finally {
            @unlink($path);
        }

        $this->assertGreaterThanOrEqual(2, $result['categories_removed']);
        $this->assertDatabaseMissing('categories', ['id' => $oldRoot->id]);
        $this->assertDatabaseMissing('categories', ['id' => $oldSubcategory->id]);

        $newRoot = Category::query()
            ->where('brand_id', $brand->id)
            ->where('name', 'فوم')
            ->firstOrFail();

        $newSubcategory = Category::query()
            ->where('parent_id', $newRoot->id)
            ->where('name', '150 میل')
            ->firstOrFail();

        $product = Product::query()->where('code', '200194')->firstOrFail();

        $this->assertSame('گریفروت (چرب و مختلط)', $product->name);
        $this->assertSame($newSubcategory->id, $product->category_id);
        $this->assertSame(2, Category::query()->count());
    }

    private function brand(string $name = 'کاترمر', string $id = 'brand-katrimer'): Brand
    {
        $brand = new Brand;
        $brand->id = $id;
        $brand->name = $name;
        $brand->position = 0;
        $brand->save();

        return $brand;
    }

    private function categoryRecord(string $name, ?string $brandId = null, ?string $parentId = null): Category
    {
        $category = new Category;
        $category->id = bin2hex(random_bytes(10));
        $category->name = $name;
        $category->brand_id = $brandId;
        $category->parent_id = $parentId;
        $category->position = 0;
        $category->save();

        return $category;
    }
}
