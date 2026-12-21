<?php

namespace App\Http\Controllers\Web;

use App\Http\Requests\StorePropertyMandateSubmissionRequest;
use App\Mail\PropertyMandateSubmissionMail;
use App\Services\AgencySettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Mail;

class PropertyMandateSubmissionController
{
    public function store(
        StorePropertyMandateSubmissionRequest $request,
        AgencySettingService $agencySettingService
    ): JsonResponse {
        $agencyEmail = $agencySettingService->get()?->email;

        abort_unless(
            is_string($agencyEmail) && filter_var($agencyEmail, FILTER_VALIDATE_EMAIL),
            503,
            'The agency email address is not configured. Please contact the agency using the details on this page.'
        );

        $submission = $request->validated();
        $tenureLabel = match ($submission['tenure']) {
            'sale' => 'Buy / Sale',
            'lease' => 'Rent / Lease',
            'off_market' => 'Off-Market',
        };

        Mail::to($agencyEmail)->send(
            new PropertyMandateSubmissionMail($submission, $tenureLabel)
        );

        return response()->json([
            'message' => 'Your property submission has been sent to the agency.',
        ], 201);
    }
}
