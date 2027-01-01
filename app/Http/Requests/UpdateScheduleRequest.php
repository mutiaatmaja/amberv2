<?php

namespace App\Http\Requests;

use App\Models\Schedule;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateScheduleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Pemilik jadwal tidak divalidasi karena tidak boleh berpindah saat jam diubah.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            ...array_fill_keys(array_values(Schedule::SESSIONS), ['required', 'date_format:H:i']),
        ];
    }

    /**
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $this->validateScheduleTimeline($validator);
            },
        ];
    }

    private function validateScheduleTimeline(Validator $validator): void
    {
        $column = Schedule::firstOutOfOrderColumn($this->only(array_values(Schedule::SESSIONS)));

        if ($column) {
            $validator->errors()->add(
                $column,
                'Jam '.Schedule::TIME_LABELS[$column].' tidak sesuai urutan. Urutannya: '.implode(', ', Schedule::TIME_LABELS).'.',
            );
        }
    }
}
