<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AmendContractRequest;
use App\Http\Requests\StoreContractRequest;
use App\Http\Requests\UploadContractDocumentRequest;
use App\Services\ContractService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContractController extends Controller
{
    public function __construct(ContractService $contractService)
    {
        parent::__construct($contractService);
    }

    public function management(string $roleSlug): View
    {
        return view('admin.contracts.index', [
            'contracts' => $this->contractService()->getPaginatedContractsForAdmin(),
            'roleSlug' => $roleSlug,
        ]);
    }

    public function details(string $roleSlug, int $contract): View
    {
        return view('admin.contracts.show', [
            'contract' => $this->contractService()->getContractDetailsForAdmin($contract),
            'roleSlug' => $roleSlug,
        ]);
    }

    public function uploadDocument(UploadContractDocumentRequest $request, string $roleSlug, int $contract): RedirectResponse
    {
        $this->contractService()->uploadDocumentForAdmin($contract, $request->file('document'));

        return redirect()
            ->route('role.contracts.show', ['roleSlug' => $roleSlug, 'contract' => $contract])
            ->with('success', 'Contract PDF uploaded successfully.');
    }

    public function viewDocument(string $roleSlug, int $contract): StreamedResponse
    {
        $document = $this->contractService()->getContractDocumentForAdmin($contract);

        return Storage::disk('private')->response(
            $document->document_path,
            'contract-'.$document->id.'.pdf',
            $this->documentResponseHeaders(),
            'inline'
        );
    }

    public function downloadDocument(string $roleSlug, int $contract): StreamedResponse
    {
        $document = $this->contractService()->getContractDocumentForAdmin($contract);

        return Storage::disk('private')->download(
            $document->document_path,
            'contract-'.$document->id.'.pdf',
            $this->documentResponseHeaders()
        );
    }

    public function create(string $roleSlug): View
    {
        return view('admin.contracts.create', [
            'deals' => $this->contractService()->getEligibleDealsForInitialContractCreation(),
            'roleSlug' => $roleSlug,
        ]);
    }

    public function storeInitial(StoreContractRequest $request, string $roleSlug): RedirectResponse
    {
        $this->contractService()->createInitialForDeal((int) $request->validated('deal_id'));

        return redirect()
            ->route('role.contracts.index', ['roleSlug' => $roleSlug])
            ->with('success', 'Initial Contract created successfully.');
    }

    public function storeAmendment(AmendContractRequest $request, string $roleSlug, int $contract): RedirectResponse
    {
        $amendment = $this->contractService()->createAmendmentForAdmin($contract);

        return redirect()
            ->route('role.contracts.show', ['roleSlug' => $roleSlug, 'contract' => $amendment->getKey()])
            ->with('success', 'Contract amendment created as a new draft version.');
    }

    private function contractService(): ContractService
    {
        return $this->service;
    }

    private function documentResponseHeaders(): array
    {
        return [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ];
    }
}
