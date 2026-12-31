<?php

namespace App\Http\Requests;

use App\Models\Schedule;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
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
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $schedule = $this->route('schedule');

        return [
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id'),
                Rule::unique('schedules', 'user_id')->ignore($schedule?->id),
                function (string $attribute, mixed $value, Closure $fail): void {
                    $user = User::query()->with('roles')->find($value);

                    if (! $user || ! $user->hasRole('satpam')) {
                        $fail('Jadwal hanya dapat diberikan untuk pengguna dengan role Satpam.');
                    }
                },
            ],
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
