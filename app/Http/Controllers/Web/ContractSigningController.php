<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\SignContractRequest;
use App\Services\ContractService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContractSigningController extends Controller
{
    public function __construct(ContractService $contractService)
    {
        parent::__construct($contractService);
    }

    public function listing(string $roleSlug): View
    {
        return view('contracts.signing.index', [
            'contracts' => $this->contractService()->getContractsForCurrentSigner(),
            'roleSlug' => $roleSlug,
        ]);
    }

    public function details(string $roleSlug, int $contract): View
    {
        return view('contracts.signing.show', [
            'contract' => $this->contractService()->getContractForCurrentSigner($contract),
            'roleSlug' => $roleSlug,
        ]);
    }

    public function sign(SignContractRequest $request, string $roleSlug, int $contract): RedirectResponse
    {
        $this->contractService()->signContractForCurrentUser($contract);

        return redirect()
            ->route('role.contract-signing.show', ['roleSlug' => $roleSlug, 'contract' => $contract])
            ->with('success', 'Your Contract acknowledgement has been recorded.');
    }

    public function viewDocument(string $roleSlug, int $contract): StreamedResponse
    {
        $document = $this->contractService()->getContractDocumentForCurrentSigner($contract);

        return Storage::disk('private')->response(
            $document->document_path,
            'contract-'.$document->id.'.pdf',
            $this->documentResponseHeaders(),
            'inline'
        );
    }

    public function downloadDocument(string $roleSlug, int $contract): StreamedResponse
    {
        $document = $this->contractService()->getContractDocumentForCurrentSigner($contract);

        return Storage::disk('private')->download(
            $document->document_path,
            'contract-'.$document->id.'.pdf',
            $this->documentResponseHeaders()
        );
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
