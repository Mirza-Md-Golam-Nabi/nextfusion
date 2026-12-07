<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSmsVendorAlertRequest;
use App\Services\School\StoreSmsVendorAlertService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class SmsVendorAlertController extends Controller
{
    /**
     * Receives a school's report that an SMS vendor account refused its SMS
     * for an account-level reason (IP not whitelisted, wrong API key...).
     */
    public function __invoke(StoreSmsVendorAlertRequest $request, StoreSmsVendorAlertService $storeAlert): JsonResponse
    {
        $alert = $storeAlert->handle($request->attributes->get('school'), $request->validated());

        return response()->json(
            ['message' => 'Alert received.', 'id' => $alert->id, 'report_count' => $alert->report_count],
            $alert->wasRecentlyCreated ? Response::HTTP_CREATED : Response::HTTP_OK,
        );
    }
}
