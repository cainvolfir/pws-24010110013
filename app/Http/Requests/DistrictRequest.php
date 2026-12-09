<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DistrictRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $wajib = $this->isMethod('patch') ? 'sometimes' : 'required';

        return [
            'city_id' => [$wajib, 'integer', Rule::exists('cities', 'id')->whereNull('deleted_at')],
            'code' => [$wajib, 'string', 'max:10', Rule::unique('districts', 'code')->ignore($this->route('district'))],
            'name' => [$wajib, 'string', 'max:100'],
        ];
    }
}