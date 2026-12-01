<?php

namespace App\Http\Requests;

use App\PaymentGatewayProvider;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePaymentGatewayRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()?->isOwner() === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'payment_gateway' => ['required', Rule::enum(PaymentGatewayProvider::class)],
            'pse_enabled' => ['nullable', 'boolean'],
            'payment_public_key' => ['nullable', 'string', 'max:255'],
            'payment_integrity_secret' => ['nullable', 'string', 'max:255'],
            'payment_events_secret' => ['nullable', 'string', 'max:255'],
        ];
    }
}
