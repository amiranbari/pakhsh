<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SaveRecordRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>|string>
     */
    public function rules(): array
    {
        $section = (string) $this->route('section');

        $rules = [
            'record_id' => ['nullable', 'string', 'max:80'],
            'name' => ['required', 'string', 'max:120'],
        ];

        return [
            'brands' => [
                ...$rules,
                'image' => ['nullable', 'string', 'max:80', 'exists:images,id'],
            ],
            'categories' => [
                ...$rules,
                'image' => ['nullable', 'string', 'max:80', 'exists:images,id'],
                'parent' => ['nullable', 'string', 'max:80', 'exists:categories,id'],
                'brand' => ['nullable', 'string', 'max:80', 'exists:brands,id'],
            ],
            'products' => [
                ...$rules,
                'code' => ['nullable', 'string', 'max:80'],
                'image' => ['required', 'string', 'max:80', 'exists:images,id'],
                'brand' => ['required', 'string', 'max:80', 'exists:brands,id'],
                'category' => ['required', 'string', 'max:80', 'exists:categories,id'],
                'type' => ['nullable', 'string', 'max:120'],
                'model' => ['nullable', 'string', 'max:120'],
                'description' => ['required', 'string', 'max:3000'],
            ],
            'distributors' => [
                ...$rules,
                'intro' => ['nullable', 'string', 'max:3000'],
                'name_en' => ['nullable', 'string', 'max:120'],
                'accent' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/D'],
                'theme' => ['nullable', 'string', 'in:logo,cover'],
                'cover' => ['nullable', 'string', 'max:80', 'exists:images,id'],
                'image' => ['nullable', 'string', 'max:80', 'exists:images,id'],
                'brands' => ['nullable', 'array'],
                'brands.*' => ['string', 'max:80', 'distinct', 'exists:brands,id'],
            ],
        ][$section] ?? $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            '*.required' => 'فیلدهای الزامی و طول متن‌ها را بررسی کنید.',
            '*.max' => 'طول متن واردشده بیش از حد مجاز است.',
            '*.exists' => 'یکی از گزینه‌های انتخاب‌شده در کاتالوگ وجود ندارد.',
            '*.array' => 'برندهای پخش را دوباره انتخاب کنید.',
            '*.distinct' => 'برندهای پخش را دوباره انتخاب کنید.',
            'brand.required' => 'برند را انتخاب کنید.',
            'category.required' => 'دسته‌بندی را انتخاب کنید.',
            'image.required' => 'عکس محصول را انتخاب کنید.',
            'description.required' => 'توضیحات محصول را وارد کنید.',
            'description.max' => 'توضیحات محصول حداکثر ۳۰۰۰ نویسه است.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'نام',
            'code' => 'کد محصول',
            'image' => 'عکس',
            'brand' => 'برند',
            'category' => 'دسته‌بندی',
            'parent' => 'دستهٔ بالادست',
            'type' => 'گروه محصول',
            'model' => 'مدل یا کد کالا',
            'description' => 'توضیحات و مشخصات محصول',
            'intro' => 'معرفی مجموعه',
            'brands' => 'برندهای پخش',
            'name_en' => 'نام لاتین',
            'accent' => 'رنگ تأکیدی',
            'theme' => 'نوع صفحهٔ اول',
            'cover' => 'تصویر پس‌زمینه',
        ];
    }
}
