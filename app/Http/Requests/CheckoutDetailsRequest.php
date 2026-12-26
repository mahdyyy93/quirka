<?php

namespace App\Http\Requests;

use App\Models\DiscountCode;
use App\Services\Auth\EmailLogin;
use App\Support\EgyptianPhone;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Delivery and payment fields shared by cart checkout and "Order now". Signed-in customers' name and
 * email come from their account; guests (Order now only) enter them and may only pay cash on delivery.
 * The phone is normalized to E.164.
 */
class CheckoutDetailsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $user = $this->user();

        if ($this->input('payment_method') === 'cash_on_delivery') {
            $this->merge(['payment_method' => 'cod']);
        }

        $this->merge([
            'name' => $user ? $user->name : $this->input('name'),
            'email' => $user ? $user->email : EmailLogin::normalizeEmail((string) $this->input('email')),
            'phone' => EgyptianPhone::normalize((string) $this->input('phone')) ?? $this->input('phone'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'payment_method' => ['required', 'string', $this->user() ? 'in:cod,instapay' : 'in:cod'],
            'payment_reference' => ['nullable', 'string', 'max:255'],
            'submit_token' => ['required', 'uuid'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^\+201[0125]\d{8}$/'],
            'address_line_1' => ['required', 'string', 'max:500'],
            'city_id' => ['required', 'string', 'in:'.implode(',', array_keys(config('shop.cities', [])))],
            'notes' => ['nullable', 'string', 'max:1000'],
            'discount_code' => ['nullable', 'string', 'max:32'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter an Egyptian mobile number, e.g. 010 1234 5678.',
            'payment_method.in' => 'Guests can order with cash on delivery. Sign in to pay by Instapay.',
        ];
    }

    /**
     * @return array{payment_method: string, payment_reference: ?string, submit_token: string, name: string, email: string, phone: string, address_line_1: string, city_id: string, notes: ?string, discount_code: ?string}
     */
    public function details(): array
    {
        $validated = $this->validated();

        return [
            'payment_method' => $validated['payment_method'],
            'payment_reference' => $validated['payment_reference'] ?? null,
            'submit_token' => $validated['submit_token'],
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'address_line_1' => $validated['address_line_1'],
            'city_id' => $validated['city_id'],
            'notes' => $validated['notes'] ?? null,
            'discount_code' => filled($validated['discount_code'] ?? null) ? DiscountCode::normalize($validated['discount_code']) : null,
        ];
    }
}
