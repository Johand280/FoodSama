<?php

namespace App\Http\Requests;

use App\Support\PseBanks;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InitiatePsePaymentRequest extends FormRequest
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
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'bank_code' => ['required', 'string', Rule::in(array_keys(PseBanks::all()))],
            'person_type' => ['required', 'string', Rule::in(array_keys(PseBanks::personTypes()))],
            'document_type' => ['required', 'string', Rule::in(array_keys(PseBanks::documentTypes()))],
            'document_number' => ['required', 'string', 'min:5', 'max:30', 'regex:/^[0-9A-Za-z.-]+$/'],
            'payer_email' => ['required', 'email', 'max:255'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bank_code.required' => 'Selecciona tu banco o billetera PSE.',
            'bank_code.in' => 'El banco seleccionado no es válido para PSE.',
            'person_type.required' => 'Selecciona el tipo de persona.',
            'document_type.required' => 'Selecciona el tipo de documento.',
            'document_number.required' => 'Indica el número de documento del titular.',
            'document_number.regex' => 'El número de documento solo puede contener letras, números, puntos o guiones.',
            'payer_email.required' => 'Indica el correo electrónico para el comprobante PSE.',
            'payer_email.email' => 'Indica un correo electrónico válido.',
        ];
    }
}
