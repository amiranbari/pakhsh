<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AdminSection;
use App\Http\Controllers\Controller;
use App\Models\Image;
use App\Models\Setting;
use App\Services\CatalogueService;
use App\Services\KavenegarSmsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private CatalogueService $catalogue,
        private KavenegarSmsService $sms,
    ) {}

    public function index(Request $request): View
    {
        if (! $request->session()->get('admin_authenticated')) {
            return view('admin.login');
        }

        $section = AdminSection::tryFrom((string) $request->query('section', AdminSection::Products->value))
            ?? AdminSection::Products;
        $state = $this->catalogue->state();
        $settings = Setting::all();
        $edit = trim((string) $request->query('edit', ''));
        $record = [];

        if ($edit !== '' && $section->hasRecords()) {
            if (! isset($state[$section->value][$edit])) {
                session()->flash('error', 'مورد انتخاب‌شده پیدا نشد.');
                $edit = '';
            } else {
                $record = $state[$section->value][$edit];
            }
        }

        if ($section->hasRecords()) {
            foreach (['name', 'name_en', 'code', 'image', 'cover', 'accent', 'theme', 'brand', 'category', 'parent', 'type', 'model', 'description', 'intro'] as $key) {
                if ($request->old($key) !== null) {
                    $record[$key] = $request->old($key);
                }
            }

            if ($request->old('brands') !== null) {
                $record['brands'] = is_array($request->old('brands')) ? $request->old('brands') : [];
            }
        }

        if ($section === AdminSection::Images && $request->old('label') !== null) {
            $record['label'] = $request->old('label');
        }

        if ($section === AdminSection::Categories && $edit === '' && ! isset($record['parent'])) {
            $parent = $request->query('parent');

            if (is_string($parent) && isset($state['categories'][$parent])) {
                $record['parent'] = $parent;
            }
        }

        $records = $state[$section->value] ?? [];
        $selectedImageId = $section === AdminSection::Images
            ? ''
            : (string) ($record['image'] ?? '');

        $selectedCoverId = $section === AdminSection::Distributors
            ? (string) ($record['cover'] ?? '')
            : '';

        $storageStats = $this->storageStats();

        return view('admin.dashboard', [
            'storageStats' => $storageStats,
            'section' => $section,
            'state' => $state,
            'records' => $records,
            'record' => $record,
            'edit' => $edit,
            'subtitles' => $this->subtitles($section, $state),
            'imagesNewestFirst' => array_reverse($state['images'], true),
            'categoryOptions' => $this->catalogue->categoryOptions(),
            'parentCategoryOptions' => $this->catalogue->categoryOptions($edit !== '' ? $edit : null),
            'selectedImage' => $selectedImageId !== '' ? ($state['images'][$selectedImageId] ?? null) : null,
            'selectedCover' => $selectedCoverId !== '' ? ($state['images'][$selectedCoverId] ?? null) : null,
            'importBrandId' => $section === AdminSection::Brands
                ? (string) $request->query('import', $edit)
                : '',
            'smsReady' => $this->sms->isConfigured(),
            'settings' => $settings,
            'settingsLogo' => $this->imageRecord($settings['site_logo'] ?? ''),
            'settingsShareImage' => $this->imageRecord($settings['seo_image'] ?? ''),
            'cacheMinutes' => (int) ceil(((int) config('catalogue.state_cache_seconds', 300)) / 60),
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function imageRecord(string $id): ?array
    {
        if ($id === '') {
            return null;
        }

        $image = Image::query()->find($id);

        if ($image === null) {
            return null;
        }

        return [
            'label' => $image->label,
            'path' => $image->path,
            'preview' => $image->preview,
            'detail' => $image->detail,
            'slot' => $image->slot,
            'rows' => $image->rows,
        ];
    }

    /**
     * @return array{total: int, fileCount: int, imageCount: int, largeCount: int, average: int, largest: list<array{name: string, size: int}>, status: string}
     */
    private function storageStats(): array
    {
        $directory = public_path('assets/uploads');
        $total = 0;
        $files = [];
        $largeCount = 0;

        if (is_dir($directory)) {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)
            );

            foreach ($iterator as $file) {
                if (! $file->isFile()) {
                    continue;
                }

                $size = $file->getSize();
                $total += $size;
                if ($size > 500 * 1024) {
                    $largeCount++;
                }
                $files[] = [
                    'name' => $file->getFilename(),
                    'size' => $size,
                ];
            }
        }

        usort($files, static fn (array $a, array $b): int => $b['size'] <=> $a['size']);
        $largest = array_slice($files, 0, 5);

        $largestSize = $largest !== [] ? $largest[0]['size'] : 0;
        $fileCount = count($files);
        $imageCount = \App\Models\Image::count();
        $average = $fileCount > 0 ? (int) round($total / $fileCount) : 0;

        if ($largestSize > 500 * 1024) {
            $status = 'برخی عکس‌ها بزرگ‌تر از ۵۰۰ کیلوبایت‌اند';
        } elseif ($total > 5 * 1024 * 1024) {
            $status = 'حجم کل بالاست';
        } else {
            $status = 'بهینه';
        }

        return [
            'total' => $total,
            'fileCount' => $fileCount,
            'imageCount' => $imageCount,
            'largeCount' => $largeCount,
            'average' => $average,
            'largest' => $largest,
            'status' => $status,
        ];
    }

    /**
     * @param  array<string, array<string, array<string, mixed>>>  $state
     * @return array<string, string>
     */
    private function subtitles(AdminSection $section, array $state): array
    {
        $subtitles = [];

        foreach ($state[$section->value] ?? [] as $id => $item) {
            $subtitles[$id] = match ($section) {
                AdminSection::Products => implode(' · ', array_filter([
                    $state['brands'][$item['brand'] ?? '']['name'] ?? '',
                    $this->catalogue->categoryLabel(
                        $this->catalogue->categoryTrail($state['categories'], (string) ($item['category'] ?? ''))
                    ),
                    $item['code'] ?? '',
                ])),
                AdminSection::Categories => $this->categorySubtitle((string) $id, $state),
                AdminSection::Distributors => count($item['brands'] ?? []).' برند',
                default => '',
            };
        }

        return $subtitles;
    }

    /**
     * @param  array<string, array<string, array<string, mixed>>>  $state
     */
    private function categorySubtitle(string $id, array $state): string
    {
        $trail = $this->catalogue->categoryTrail($state['categories'], $id);
        $root = reset($trail);
        $brandName = $state['brands'][$root['brand'] ?? '']['name'] ?? '';
        unset($trail[$id]);

        return implode(' › ', array_filter([
            $brandName,
            $this->catalogue->categoryLabel($trail),
        ]));
    }
}
