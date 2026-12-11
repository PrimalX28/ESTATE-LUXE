<?php

namespace App\Http\Requests;

use App\Support\AdminContractAccess;
use Illuminate\Foundation\Http\FormRequest;

class UploadContractDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return AdminContractAccess::allows($this->user());
    }

    public function rules(): array
    {
        return [
            'document' => ['bail', 'required', 'file', 'mimetypes:application/pdf', 'max:10240'],
            'document_path' => ['missing'],
        ];
    }
}
