<?php

namespace App\Services;

use App\Models\Image;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class ImageStorageService
{
    public function __construct(private CatalogueService $catalogue) {}

    /**
     * Store a new library image or replace the file of an existing one.
     */
    public function store(?string $imageId, ?string $label, ?UploadedFile $photo): Image
    {
        $label = trim((string) $label);
        $existing = $imageId !== null ? Image::query()->find($imageId) : null;

        if ($imageId !== null && $existing === null) {
            throw ValidationException::withMessages([
                'record_id' => 'عکس انتخاب‌شده پیدا نشد.',
            ]);
        }

        if ($photo === null) {
            if ($existing === null) {
                throw ValidationException::withMessages([
                    'photo' => 'عکس را انتخاب کنید.',
                ]);
            }

            $existing->update(['label' => $label]);

            // The catalogue state is cached, so a rename is invisible in the
            // admin list and on the site until the cache is dropped.
            $this->catalogue->refresh();

            return $existing->refresh();
        }

        if (! $photo->isValid()) {
            throw ValidationException::withMessages([
                'photo' => 'بارگذاری عکس انجام نشد. دوباره تلاش کنید.',
            ]);
        }

        $source = $photo->getRealPath();
        $info = @getimagesize($source);
        $types = [
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_WEBP => 'webp',
        ];
        $extension = $info !== false ? ($types[$info[2] ?? 0] ?? null) : null;

        if ($extension === null || $photo->getSize() > 8 * 1024 * 1024 || ($info[0] * $info[1]) > 25_000_000) {
            throw ValidationException::withMessages([
                'photo' => 'یک تصویر JPG، PNG یا WebP تا ۸ مگابایت و ۲۵ مگاپیکسل انتخاب کنید.',
            ]);
        }

        $label = $label !== ''
            ? $label
            : mb_substr(pathinfo($photo->getClientOriginalName(), PATHINFO_FILENAME), 0, 120);
        $label = $label !== '' ? $label : 'تصویر جدید';

        $fileId = bin2hex(random_bytes(12));
        $basePath = 'assets/uploads/'.$fileId;
        $path = $basePath.'.webp';
        $target = public_path($path);
        $directory = dirname($target);

        if (! is_dir($directory) && ! @mkdir($directory, 0755, true) && ! is_dir($directory)) {
            throw new \RuntimeException('Unable to create the upload directory.');
        }

        $unusedFiles = [];

        try {
            $attributes = [
                'label' => $label,
                'path' => $path,
                'preview' => null,
                'detail' => null,
                'slot' => null,
                'rows' => null,
            ];

            $copyWebp = $extension === 'webp' && max($info[0], $info[1]) <= 1600;

            // array_merge, not "+=": the variant keys already exist as null and
            // "+=" would keep the nulls, so previews were never saved.
            $attributes = array_merge(
                $attributes,
                $this->uploadedImageVariants($source, $basePath, $info, ! $copyWebp)
            );

            if ($copyWebp && $photo->move($directory, basename($target)) === false) {
                throw new \RuntimeException('Unable to store the uploaded image.');
            }

            if (! is_file($target) || filesize($target) === 0) {
                throw ValidationException::withMessages([
                    'photo' => 'تبدیل عکس به WebP انجام نشد. یک تصویر کوچک‌تر انتخاب کنید یا پشتیبانی WebP هاست را بررسی کنید.',
                ]);
            }

            $image = DB::transaction(function () use ($existing, $imageId, $fileId, $attributes, &$unusedFiles): Image {
                $previousPaths = $existing !== null
                    ? [$existing->path, $existing->preview, $existing->detail]
                    : [];

                $image = $existing ?? new Image;
                $image->fill($attributes);
                $image->id = $imageId ?? $fileId;

                if (! $image->exists) {
                    $image->position = (int) Image::query()->max('position') + 1;
                }

                $image->save();

                if ($previousPaths !== []) {
                    $unusedFiles = $this->unusedPaths($previousPaths, $image->id);
                }

                return $image;
            });
        } catch (Throwable $error) {
            $this->deleteFiles([$path, $basePath.'-preview.webp', $basePath.'-detail.webp']);

            throw $error;
        }

        $this->deleteFiles($unusedFiles);
        $this->catalogue->refresh();

        return $image->refresh();
    }

    public function delete(Image $image): void
    {
        if ($image->brands()->exists() || $image->categories()->exists() || $image->products()->exists()) {
            throw ValidationException::withMessages([
                'record_id' => 'این عکس در کاتالوگ استفاده می‌شود. ابتدا آن را در موارد مرتبط تغییر دهید.',
            ]);
        }

        $paths = [$image->path, $image->preview, $image->detail];
        $image->delete();

        $this->deleteFiles($this->unusedPaths($paths));
        $this->catalogue->refresh();
    }

    /**
     * Create the compact variants used by the catalogue.
     *
     * @param  array{0: int, 1: int, 2: int}  $info
     * @return array<string, string>
     */
    private function uploadedImageVariants(string $source, string $basePath, array $info, bool $writeMain): array
    {
        if (! function_exists('imagewebp')) {
            return [];
        }

        [$width, $height, $type] = $info;
        $limit = (string) ini_get('memory_limit');
        $memory = (int) $limit * match (strtolower(substr($limit, -1))) {
            'g' => 1024 ** 3,
            'm' => 1024 ** 2,
            'k' => 1024,
            default => 1,
        };

        if ($memory > 0 && memory_get_usage(true) + $width * $height * 5 + 20_000_000 > $memory) {
            return [];
        }

        $original = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($source),
            IMAGETYPE_PNG => @imagecreatefrompng($source),
            IMAGETYPE_WEBP => @imagecreatefromwebp($source),
            default => false,
        };

        if ($original === false) {
            return [];
        }

        $orientation = 1;

        if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $orientation = (int) (@exif_read_data($source, 'IFD0')['Orientation'] ?? 1);
        }

        $angle = match ($orientation) {
            3 => 180,
            5, 8 => 90,
            6, 7 => -90,
            default => 0,
        };
        $originalSize = filesize($source);
        $variants = [];
        $sizes = ['preview' => [272, 76], 'detail' => [800, 82]];

        if ($writeMain) {
            $sizes = ['main' => [1600, 82]] + $sizes;
        }

        foreach ($sizes as $variant => [$size, $quality]) {
            if ($variant === 'detail' && max($width, $height) <= $size) {
                continue;
            }

            $ratio = min(1, $size / max($width, $height));
            $scaledWidth = max(1, (int) round($width * $ratio));
            $scaledHeight = max(1, (int) round($height * $ratio));
            $resized = imagecreatetruecolor($scaledWidth, $scaledHeight);

            if ($resized === false) {
                continue;
            }

            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagecopyresampled($resized, $original, 0, 0, 0, 0, $scaledWidth, $scaledHeight, $width, $height);

            if (in_array($orientation, [2, 4, 5, 7], true)) {
                imageflip($resized, $orientation === 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);
            }

            if ($angle !== 0) {
                $rotated = imagerotate($resized, $angle, 0);

                if ($rotated === false) {
                    imagedestroy($resized);

                    continue;
                }

                imagedestroy($resized);
                $resized = $rotated;
            }

            $path = $basePath.($variant === 'main' ? '' : '-'.$variant).'.webp';
            $target = public_path($path);
            $written = @imagewebp($resized, $target, $quality);
            $bytes = $written && is_file($target) ? filesize($target) : false;

            if (! $bytes || ($variant !== 'main' && $originalSize !== false && $bytes >= $originalSize)) {
                if (is_file($target)) {
                    @unlink($target);
                }

                imagedestroy($resized);

                continue;
            }

            if ($variant === 'main') {
                $originalSize = $bytes;
            } else {
                $variants[$variant] = $path;
            }

            imagedestroy($resized);
        }

        imagedestroy($original);

        return $variants;
    }

    /**
     * Return the given paths that are no longer referenced by another image.
     *
     * @param  array<int, string|null>  $paths
     * @return list<string>
     */
    private function unusedPaths(array $paths, ?string $exceptImageId = null): array
    {
        $paths = array_values(array_filter($paths, static fn (?string $path): bool => $path !== null && $path !== ''));

        if ($paths === []) {
            return [];
        }

        $used = [];
        $query = Image::query();

        if ($exceptImageId !== null) {
            $query->whereKeyNot($exceptImageId);
        }

        foreach ($query->get() as $image) {
            foreach ([$image->path, $image->preview, $image->detail] as $path) {
                if ($path !== null) {
                    $used[$path] = true;
                }
            }
        }

        return array_values(array_filter(
            array_unique($paths),
            static fn (string $path): bool => ! isset($used[$path])
        ));
    }

    /**
     * @param  array<int, string|null>  $paths
     */
    private function deleteFiles(array $paths): void
    {
        foreach (array_unique($paths) as $path) {
            if (! is_string($path) || ! preg_match('~^assets/uploads/[a-f0-9]{24}(?:\.(?:jpg|png|webp)|-(?:preview|detail)\.webp)$~D', $path)) {
                continue;
            }

            $file = public_path($path);

            if (is_file($file)) {
                @unlink($file);
            }
        }
    }
}
