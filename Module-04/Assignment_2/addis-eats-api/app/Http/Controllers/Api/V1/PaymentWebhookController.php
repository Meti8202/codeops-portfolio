<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Payments\ConfirmPaymentAction;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentWebhookController extends Controller
{
    public function __invoke(Request $request, ConfirmPaymentAction $action): JsonResponse
    {
        $data = $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'reference' => ['required', 'string', 'max:120'],
            'amount' => ['required', 'integer', 'min:1'],
            'gateway' => ['sometimes', 'in:telebirr'],
        ]);
        $payment = $action->execute($data['order_id'], $data['reference'], $data['amount'], $data['gateway'] ?? 'telebirr');
        return response()->json(['data' => ['reference' => $payment->reference, 'status' => $payment->status]], 200);
    }
}
