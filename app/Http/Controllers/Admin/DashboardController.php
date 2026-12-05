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

        return view('admin.dashboard', [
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
