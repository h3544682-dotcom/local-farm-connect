<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentSimulationController extends Controller
{
    /**
     * Simulate a successful M-Pesa payment.
     * Only works in local/sandbox environments for safety.
     */
    public function markAsPaid(Request $request)
    {
        // Safety guard
        if (!app()->environment('local') && config('services.mpesa.env') !== 'sandbox') {
            return response()->json(['error' => 'Simulation only allowed in sandbox/local environment'], 403);
        }

        $request->validate([
            'order_id' => 'required|exists:orders,id'
        ]);

        $order = Order::find($request->order_id);

        if ($order->status !== 'pending_payment') {
            return response()->json(['message' => 'Order already processed', 'status' => $order->status]);
        }

        $receipt = 'SIM-ORDER-' . $order->id . '-' . time();

        // Update Order
        $order->update([
            'status' => 'paid',
            'mpesa_receipt' => $receipt
        ]);

        // Update Payment
        $payment = Payment::where('order_id', $order->id)->first();
        if ($payment) {
            $payment->update([
                'status' => 'completed',
                'mpesa_receipt_number' => $receipt
            ]);
        }

        // Notify Buyer and Farmer
        try {
            $order->buyer->notify(new \App\Notifications\OrderPaidNotification($order));
            $order->farmer->notify(new \App\Notifications\NewOrderAlertNotification($order));
        } catch (\Exception $e) {
            Log::error("Simulation Notification Error: " . $e->getMessage());
        }

        Log::info("Manual Simulation: Order #{$order->order_number} marked as PAID. Receipt: {$receipt}");

        return response()->json([
            'success' => true,
            'message' => 'Payment simulated successfully',
            'status' => 'paid',
            'receipt' => $receipt,
            'redirect_url' => route('buyer.order.show', $order->id)
        ]);
    }
}
