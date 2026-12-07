<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSmsRechargeRequestRequest;
use App\Services\School\StoreSmsRechargeRequestService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class SmsRechargeRequestController extends Controller
{
    /**
     * Receives an SMS recharge request a school's admin sent.
     */
    public function __invoke(StoreSmsRechargeRequestRequest $request, StoreSmsRechargeRequestService $storeRequest): JsonResponse
    {
        $rechargeRequest = $storeRequest->handle($request->attributes->get('school'), $request->validated());

        return response()->json(
            [
                'message' => 'Recharge request received.',
                'id' => $rechargeRequest->id,
                'status' => $rechargeRequest->status->value,
            ],
            $rechargeRequest->wasRecentlyCreated ? Response::HTTP_CREATED : Response::HTTP_OK,
        );
    }
}
