<?php

namespace App\Http\Requests;

use App\Enums\VehicleType;
use App\Models\Courier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCourierRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(array_filter([
            'courier_code' => is_string($this->courier_code) ? trim($this->courier_code) : null,
            'name' => is_string($this->name) ? trim($this->name) : null,
            'email' => is_string($this->email) ? strtolower(trim($this->email)) : null,
            'phone' => is_string($this->phone) ? trim($this->phone) : null,
        ], static fn (mixed $value): bool => $value !== null));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Courier $courier */
        $courier = $this->route('courier');

        return [
            'courier_code' => ['sometimes', 'required', 'string', 'max:30', Rule::unique('couriers', 'courier_code')->ignore($courier->id)],
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:150'],
            'email' => ['sometimes', 'required', 'email:rfc', 'max:150', Rule::unique('couriers', 'email')->ignore($courier->id)],
            'phone' => ['sometimes', 'required', 'string', 'min:8', 'max:20', 'regex:/^[0-9+\-\s]+$/', Rule::unique('couriers', 'phone')->ignore($courier->id)],
            'level' => ['sometimes', 'required', 'integer', 'between:'.Courier::MIN_LEVEL.','.Courier::MAX_LEVEL],
            'vehicle_type' => ['sometimes', 'required', 'string', Rule::enum(VehicleType::class)],
            'license_plate' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
            'registered_at' => ['sometimes', 'date'],
        ];
    }
}
