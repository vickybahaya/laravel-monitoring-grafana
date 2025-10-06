<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRouterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $routerId = $this->route('router')->id;

        return [
            'name' => 'sometimes|required|string|max:255',
            'ip_address' => [
                'sometimes',
                'required',
                'ip',
                Rule::unique('routers', 'ip_address')->ignore($routerId),
            ],
            'port' => 'sometimes|required|integer|min:1|max:65535',
            'username' => 'sometimes|required|string|max:255',
            'password' => 'sometimes|required|string|max:255',
            'category_id' => 'sometimes|required|exists:router_categories,id',
            'location' => 'nullable|string|max:255',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ];
    }
}
