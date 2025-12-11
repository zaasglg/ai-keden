<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookingRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'location_id' => ['nullable', 'string', 'exists:locations,id'],
            'service_id' => ['required', 'string', 'exists:services,id'],
            'vehicle_id' => ['nullable', 'string', 'exists:vehicles,id'],
            'slot_time' => ['required', 'date', 'date_format:Y-m-d\TH:i:s\Z'],
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            // Если указан location_id, проверяем что он соответствует service_id
            if ($this->filled('location_id') && $this->filled('service_id')) {
                $service = \App\Models\Service::find($this->service_id);
                if ($service && $service->location_id !== $this->location_id) {
                    $validator->errors()->add(
                        'location_id',
                        'Указанная локация не соответствует выбранной услуге.'
                    );
                }
            }
        });
    }
}
