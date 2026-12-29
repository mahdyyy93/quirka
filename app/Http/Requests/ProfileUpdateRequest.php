<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Support\ImageFraming;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            'photo' => [
                Rule::requiredIf(fn () => $this->user()->isArtist() && ! $this->user()->hasProfilePhoto()),
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
            ...ImageFraming::rules('photo_framing'),
            'remove_photo' => [
                'sometimes',
                'boolean',
                function (string $attribute, mixed $value, Closure $fail) {
                    if ($value && $this->user()->isArtist()) {
                        $fail(__('Artists must keep a profile picture. Upload a new one to replace it.'));
                    }
                },
            ],
        ];
    }
}
