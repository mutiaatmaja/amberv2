<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAccountEmailRequest extends FormRequest
{
    /**
     * Dipisah dari form password karena keduanya berada di halaman yang sama.
     */
    protected $errorBag = 'updateEmail';

    public function authorize(): bool
    {
        return $this->user()->can('updateOwnEmail', User::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user()->id)],
            'current_password' => ['required', 'current_password'],
        ];
    }
}
