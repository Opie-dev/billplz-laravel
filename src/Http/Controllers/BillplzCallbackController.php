<?php

declare(strict_types=1);

namespace Billplz\Laravel\Http\Controllers;

use Billplz\Client;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Throwable;

/**
 * Browser return handler: reads the bill id from the query string, optionally fetches bill state, returns JSON.
 * Replace with your own controller if you need a redirect or a view instead.
 */
final class BillplzCallbackController extends Controller
{
    public function __construct(private readonly Client $billplz) {}

    public function __invoke(Request $request): JsonResponse
    {
        $queryKey = (string) config('billplz.callback_bill_id_query', 'id');
        $billId = (string) $request->query($queryKey, '');

        $state = 'unknown';
        if ($billId !== '') {
            try {
                $bill = $this->billplz->bills()->get($billId);
                $state = $bill->state;
            } catch (Throwable) {
            }
        }

        return response()->json([
            'bill_id' => $billId !== '' ? $billId : null,
            'state' => $state,
        ]);
    }
}
