<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Support\CreatesProductSpreadsheets;
use Tests\TestCase;

class AdminProductImportTest extends TestCase
{
    use CreatesProductSpreadsheets;
    use RefreshDatabase;

    public function test_the_brands_section_renders_the_excel_import_panel(): void
    {
        $brand = $this->brand();

        $this->withSession(['admin_authenticated' => true])
            ->get(route('admin.index', ['section' => 'brands']))
            ->assertOk()
            ->assertSee('ورود محصولات از فایل اکسل')
            ->assertSee('ورود اکسل')
            ->assertSee($brand->name);
    }

    public function test_products_section_shows_inactive_status_and_toggle_action(): void
    {
        $brand = $this->brand();
        $category = $this->category($brand);
        $product = $this->product($brand, $category, false);

        $this->withSession(['admin_authenticated' => true])
            ->get(route('admin.index', ['section' => 'products']))
            ->assertOk()
            ->assertSee('غیرفعال')
            ->assertSee(route('admin.products.toggle', ['product' => $product->id]), false);
    }

    public function test_products_section_shows_unavailable_status(): void
    {
        $brand = $this->brand();
        $category = $this->category($brand);
        $product = $this->product($brand, $category, true);
        $product->is_available = false;
        $product->save();

        $this->withSession(['admin_authenticated' => true])
            ->get(route('admin.index', ['section' => 'products']))
            ->assertOk()
            ->assertSee('ناموجود')
            ->assertSee('status-badge unavailable', false);
    }

    public function test_an_admin_can_import_an_excel_file_from_the_brands_section(): void
    {
        $brand = $this->brand();
        $path = $this->createProductSpreadsheet([
            ['5900001', 'کاترمررنگ100میل ان1'],
        ]);
        $file = new UploadedFile(
            $path,
            'products.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true,
        );

        try {
            $this->withSession(['admin_authenticated' => true])
                ->post(route('admin.import.products'), [
                    'brand' => $brand->id,
                    'file' => $file,
                ])
                ->assertRedirect(route('admin.index', ['section' => 'brands', 'import' => $brand->id]))
                ->assertSessionHas('notice');
        } finally {
            @unlink($path);
        }

        $this->assertDatabaseHas('products', [
            'brand_id' => $brand->id,
            'code' => '5900001',
            'name' => 'ان1',
            'is_active' => true,
            'is_available' => true,
        ]);
    }

    public function test_an_admin_can_mark_a_product_unavailable_from_the_list(): void
    {
        $brand = $this->brand();
        $category = $this->category($brand);
        $product = $this->product($brand, $category, true);

        $this->withSession(['admin_authenticated' => true])
            ->post(route('admin.products.toggle', ['product' => $product->id]))
            ->assertRedirect()
            ->assertSessionHas('notice', 'محصول ناموجود شد و با برچسب «ناموجود» در کاتالوگ می‌ماند.');

        $product->refresh();

        $this->assertFalse($product->is_available);
        $this->assertTrue($product->is_active);
    }

    private function brand(): Brand
    {
        $brand = new Brand;
        $brand->id = 'brand-katrimer';
        $brand->name = 'کاترمر';
        $brand->position = 0;
        $brand->save();

        return $brand;
    }

    private function category(Brand $brand): Category
    {
        $category = new Category;
        $category->id = 'category-color';
        $category->name = 'رنگ مو';
        $category->brand_id = $brand->id;
        $category->position = 0;
        $category->save();

        return $category;
    }

    private function product(Brand $brand, Category $category, bool $active): Product
    {
        $product = new Product;
        $product->id = 'product-1';
        $product->name = 'ان1';
        $product->code = '5900001';
        $product->brand_id = $brand->id;
        $product->category_id = $category->id;
        $product->description = 'کاترمررنگ100میل ان1';
        $product->is_active = $active;
        $product->position = 0;
        $product->save();

        return $product;
    }
}
