<?php

namespace App\Http\Requests;

use App\ContactAudience;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContactMessageRequest extends FormRequest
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
            'audience' => ['required', Rule::enum(ContactAudience::class)],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'restaurant_name' => ['nullable', 'required_if:audience,restaurants', 'string', 'max:150'],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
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
            'audience.required' => 'Selecciona el motivo de contacto.',
            'name.required' => 'Indica tu nombre.',
            'email.required' => 'Indica tu correo electrónico.',
            'email.email' => 'Indica un correo electrónico válido.',
            'restaurant_name.required_if' => 'Indica el nombre de tu restaurante o negocio.',
            'subject.required' => 'Indica un asunto para tu solicitud.',
            'message.required' => 'Escribe tu mensaje o consulta.',
            'message.min' => 'El mensaje debe tener al menos 10 caracteres.',
        ];
    }
}
