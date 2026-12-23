<?php

namespace App\Http\Controllers\Web;

use App\Http\Requests\StoreConsultationRequestRequest;
use App\Mail\ConsultationRequestReceivedMail;
use App\Models\ConsultationRequest;
use App\Services\AgencySettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;

class ConsultationRequestController
{
    public function store(
        StoreConsultationRequestRequest $request,
        AgencySettingService $agencySettingService
    ): RedirectResponse|JsonResponse {
        $agencySetting = $agencySettingService->get();
        $agencyEmail = $agencySetting?->email;

        abort_unless(
            is_string($agencyEmail) && filter_var($agencyEmail, FILTER_VALIDATE_EMAIL),
            503,
            'The agency email address is not configured. Please contact the agency using the details on this page.'
        );

        $validated = $request->validated();
        $validated['interest_type'] ??= ConsultationRequest::INTEREST_GENERAL;

        $consultationRequest = ConsultationRequest::query()->create($validated);
        $interestLabel = match ($consultationRequest->interest_type) {
            ConsultationRequest::INTEREST_BUY => 'Buying a property',
            ConsultationRequest::INTEREST_RENT => 'Renting a property',
            ConsultationRequest::INTEREST_LIST_PROPERTY => 'Listing a property',
            ConsultationRequest::INTEREST_GENERAL => 'General inquiry',
        };

        Mail::to($agencyEmail)->send(
            new ConsultationRequestReceivedMail($consultationRequest, $interestLabel)
        );

        $message = 'Thank you. Your inquiry has been sent to the agency.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
            ], 201);
        }

        return redirect()
            ->to(route('home').'#contact')
            ->with('consultation_request_success', $message);
    }
}
