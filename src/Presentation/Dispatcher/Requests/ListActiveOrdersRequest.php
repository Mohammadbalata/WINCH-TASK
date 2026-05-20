<?php

declare(strict_types=1);

namespace Presentation\Dispatcher\Requests;

use Domain\Ordering\Enums\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListActiveOrdersRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'status' => ['nullable', 'string', Rule::enum(OrderStatus::class)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function authorize(): bool
    {
        return true;
    }

    public function resolvedStatus(): OrderStatus
    {
        $value = $this->validated()['status'] ?? OrderStatus::Pending->value;

        return OrderStatus::from($value);
    }

    public function resolvedPerPage(): int
    {
        return (int) ($this->validated()['per_page'] ?? 15);
    }
}
