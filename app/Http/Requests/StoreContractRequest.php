<?php

namespace App\Http\Requests;

use App\Support\AdminContractAccess;
use Illuminate\Foundation\Http\FormRequest;

class StoreContractRequest extends FormRequest
{
    public function authorize(): bool
    {
        return AdminContractAccess::allows($this->user());
    }

    public function rules(): array
    {
        return [
            'deal_id' => ['bail', 'required', 'integer', 'min:1', 'exists:deals,id'],
            'contract_number' => ['missing'],
            'contract_type' => ['missing'],
            'document_path' => ['missing'],
            'status' => ['missing'],
            'version_number' => ['missing'],
            'amends_contract_id' => ['missing'],
            'signed_at' => ['missing'],
            'signed_date' => ['missing'],
            'cancellation_reason' => ['missing'],
            'start_date' => ['missing'],
            'end_date' => ['missing'],
            'notes' => ['missing'],
        ];
    }
}
