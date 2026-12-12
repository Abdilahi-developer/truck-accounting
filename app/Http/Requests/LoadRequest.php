<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\EquipmentType;
use App\Enums\LoadStatus;
use Illuminate\Foundation\Http\FormRequest;

class LoadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // LoadPolicy enforced via controller/middleware
    }

    public function rules(): array
    {
        return [
            'internal_load_number'  => ['nullable', 'string', 'max:32'],
            'broker_id'             => ['required', 'integer', 'exists:brokers,id'],
            'driver_id'             => ['required', 'integer', 'exists:drivers,id'],
            'truck_id'              => ['required', 'integer', 'exists:trucks,id'],
            'trailer_id'            => ['nullable', 'integer', 'exists:trailers,id'],
            'broker_reference'      => ['nullable', 'string', 'max:64'],
            'equipment_type'        => ['required', 'in:' . implode(',', array_column(EquipmentType::cases(), 'value'))],
            'commodity'             => ['nullable', 'string', 'max:120'],
            'weight_lbs'            => ['nullable', 'integer', 'min:0', 'max:80000'],
            'pickup_city'           => ['nullable', 'string', 'max:80'],
            'pickup_state'          => ['nullable', 'string', 'size:2'],
            'pickup_zip'            => ['nullable', 'string', 'max:10'],
            'pickup_at'             => ['nullable', 'date'],
            'delivery_city'         => ['nullable', 'string', 'max:80'],
            'delivery_state'        => ['nullable', 'string', 'size:2'],
            'delivery_zip'          => ['nullable', 'string', 'max:10'],
            'delivery_at'           => ['nullable', 'date'],
            'loaded_miles'          => ['required', 'integer', 'min:0', 'max:5000'],
            'deadhead_miles'        => ['nullable', 'integer', 'min:0', 'max:2000'],
            // Form collects dollars; LoadController converts to integer cents.
            'rate_dollars'          => ['required', 'numeric', 'min:0', 'max:1000000'],
            'status'                => ['nullable', 'in:' . implode(',', array_column(LoadStatus::cases(), 'value'))],
            'notes'                 => ['nullable', 'string', 'max:2000'],
            'accessorials'          => ['nullable', 'array'],
            'accessorials.*.type'   => ['nullable', 'in:' . implode(',', array_column(\App\Enums\AccessorialType::cases(), 'value'))],
            'accessorials.*.amount_dollars' => ['nullable', 'numeric', 'min:0'],
            'accessorials.*.paid_by'        => ['nullable', 'in:broker,dispatcher'],
            'accessorials.*.passes_to_driver' => ['nullable'],
        ];
    }
}
