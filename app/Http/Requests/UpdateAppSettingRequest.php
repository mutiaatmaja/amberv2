<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateAppSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'early_tolerance_minutes' => ['required', 'integer', 'min:0', 'max:180'],
            'late_tolerance_minutes' => ['required', 'integer', 'min:0', 'max:180'],
            'auto_checkout_grace_minutes' => ['required', 'integer', 'min:0', 'max:240'],
            'require_gps' => ['required', 'boolean'],
            'limit_gps_radius' => ['required', 'boolean'],
            'work_latitude' => [Rule::requiredIf($this->boolean('limit_gps_radius')), 'nullable', 'numeric', 'between:-90,90'],
            'work_longitude' => [Rule::requiredIf($this->boolean('limit_gps_radius')), 'nullable', 'numeric', 'between:-180,180'],
            'gps_radius_meters' => ['sometimes', 'required', 'integer', 'min:50', 'max:5000'],
            'show_map' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->boolean('limit_gps_radius') && ! $this->boolean('require_gps')) {
                    $validator->errors()->add('limit_gps_radius', 'Batasi Radius GPS hanya bisa aktif jika Wajib GPS juga aktif.');
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'require_gps' => $this->boolean('require_gps'),
            'limit_gps_radius' => $this->boolean('limit_gps_radius'),
            'show_map' => $this->boolean('show_map'),
        ]);
    }
}
