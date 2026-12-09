<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class StoreImageRequest extends FormRequest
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
     * @return array<string, array<int, \Illuminate\Validation\Rules\RequiredIf|string>|string>
     */
    public function rules(): array
    {
        $photo = $this->file('photo');
        $isArray = is_array($photo);

        $rules = [
            'record_id' => ['nullable', 'string', 'max:80', 'exists:images,id'],
            'label' => [
                Rule::requiredIf(fn (): bool => filled($this->input('record_id'))),
                'nullable',
                'string',
                'max:120',
            ],
        ];

        if ($isArray) {
            $rules['photo'] = [
                Rule::requiredIf(fn (): bool => blank($this->input('record_id'))),
                'nullable',
                'array',
            ];
            $rules['photo.*'] = [
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:8192',
            ];
        } else {
            $rules['photo'] = [
                Rule::requiredIf(fn (): bool => blank($this->input('record_id'))),
                'nullable',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:8192',
            ];
        }

        return $rules;
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('photo')) {
                    return;
                }

                $files = $this->file('photo');

                if ($files === null) {
                    return;
                }

                $files = is_array($files) ? $files : [$files];

                foreach ($files as $file) {
                    if (! $file instanceof UploadedFile) {
                        continue;
                    }

                    $info = @getimagesize($file->getRealPath());

                    if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
                        $validator->errors()->add('photo', 'یک تصویر JPG، PNG یا WebP انتخاب کنید.');

                        return;
                    }

                    if ($info[0] * $info[1] > 25_000_000) {
                        $validator->errors()->add('photo', 'اندازهٔ عکس باید حداکثر ۲۵ مگاپیکسل باشد.');

                        return;
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'record_id.exists' => 'عکس انتخاب‌شده پیدا نشد.',
            'label.required' => 'نام عکس را وارد کنید.',
            'label.max' => 'نام عکس حداکثر ۱۲۰ نویسه است.',
            'photo.required' => 'عکس را انتخاب کنید.',
            'photo.file' => 'یک فایل تصویر معتبر انتخاب کنید.',
            'photo.image' => 'یک فایل تصویر معتبر انتخاب کنید.',
            'photo.mimes' => 'یک تصویر JPG، PNG یا WebP انتخاب کنید.',
            'photo.max' => 'حجم عکس باید حداکثر ۸ مگابایت باشد.',
            'photo.array' => 'فایل‌های تصویر معتبر انتخاب کنید.',
            'photo.*.file' => 'یک فایل تصویر معتبر انتخاب کنید.',
            'photo.*.image' => 'یک فایل تصویر معتبر انتخاب کنید.',
            'photo.*.mimes' => 'یک تصویر JPG، PNG یا WebP انتخاب کنید.',
            'photo.*.max' => 'حجم عکس باید حداکثر ۸ مگابایت باشد.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'label' => 'نام عکس',
            'photo' => 'فایل تصویر',
        ];
    }
}
