<?php

namespace App\Http\Requests;

use App\Models\State;
use App\Helpers\PriceHelper;
use App\Models\ShippingService;
use Illuminate\Foundation\Http\FormRequest;

class SslCommerzRequest extends FormRequest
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
        $rules = [ 
            'bill_first_name' => 'required',
            'bill_last_name' => 'required',
            'bill_email' => 'required',
            'bill_phone' => 'required',
            'bill_address1' => 'required',
            'bill_city' => 'required',
            'bill_zip' => 'required',
        ];

        if(State::whereStatus(1)->count())
        {
            $rules['state_id'] = 'required';
        }
        if(ShippingService::whereStatus(1)->count() == 0 || PriceHelper::CheckDigital() == true){
            $rules['shipping_id'] = 'required';
        }

        return $rules;
    }
}
