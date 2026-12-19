<?php

namespace App\Http\Controllers\Web;

use App\Http\Requests\StoreConsultationRequestRequest;
use App\Models\ConsultationRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class ConsultationRequestController
{
    public function store(StoreConsultationRequestRequest $request): RedirectResponse|JsonResponse
    {
        ConsultationRequest::query()->create($request->validated());

        $message = 'Thank you. Your inquiry has been saved.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
            ], 201);
        }

        return redirect()
            ->to(route('home') . '#contact')
            ->with('consultation_request_success', $message);
    }
}
