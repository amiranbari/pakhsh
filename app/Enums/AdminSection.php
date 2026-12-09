<?php

namespace App\Enums;

enum AdminSection: string
{
    case Products = 'products';
    case Categories = 'categories';
    case Brands = 'brands';
    case Distributors = 'distributors';
    case Images = 'images';
    case Settings = 'settings';
    case Sms = 'sms';
    case Quality = 'quality';

    public function label(): string
    {
        return match ($this) {
            self::Products => 'محصولات',
            self::Categories => 'دسته‌بندی‌ها',
            self::Brands => 'برندها',
            self::Distributors => 'پخش‌ها',
            self::Images => 'کتابخانهٔ عکس',
            self::Settings => 'سئو و برند',
            self::Sms => 'ارسال پیامک',
            self::Quality => 'کنترل کیفیت',
        };
    }

    public function singular(): string
    {
        return match ($this) {
            self::Products => 'محصول',
            self::Categories => 'دسته‌بندی',
            self::Brands => 'برند',
            self::Distributors => 'پخش',
            self::Images => 'عکس',
            self::Settings => 'تنظیمات',
            self::Sms => 'پیامک',
            self::Quality => 'کنترل کیفیت',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Products => 'package',
            self::Categories => 'tree',
            self::Brands => 'tag',
            self::Distributors => 'pin',
            self::Images => 'image',
            self::Settings => 'search',
            self::Sms => 'chat',
            self::Quality => 'eye',
        };
    }

    public function hasRecords(): bool
    {
        return ! in_array($this, [self::Sms, self::Settings, self::Quality], true);
    }

    public function isImages(): bool
    {
        return $this === self::Images;
    }

    public function isSms(): bool
    {
        return $this === self::Sms;
    }

    public function isSettings(): bool
    {
        return $this === self::Settings;
    }

    public function isQuality(): bool
    {
        return $this === self::Quality;
    }

    /**
     * @return list<string>
     */
    public static function recordValues(): array
    {
        return array_map(
            static fn (self $section): string => $section->value,
            array_values(array_filter(self::cases(), static fn (self $section): bool => $section->hasRecords()))
        );
    }
}
