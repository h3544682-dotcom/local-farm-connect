<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SimulatePaymentSuccess implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $orderId;

    /**
     * Create a new job instance.
     */
    public function __construct($orderId)
    {
        $this->orderId = $orderId;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Safety check for production environments
        if (app()->environment('production')) {
            Log::warning("SimulatePaymentSuccess job skipped in production environment.");
            return;
        }

        $order = Order::find($this->orderId);

        if (!$order) {
            Log::error("SimulatePaymentSuccess Job: Order #{$this->orderId} not found.");
            return;
        }

        if ($order->status !== 'pending_payment') {
            Log::info("SimulatePaymentSuccess Job: Order #{$order->order_number} already processed (Status: {$order->status}).");
            return;
        }

        // Generate mock receipt
        $receipt = 'SIM-' . $order->id . '-' . time();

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

        Log::info("SimulatePaymentSuccess Job: Order #{$order->order_number} marked as PAID automatically (Simulated). Receipt: {$receipt}");

        // Notify Buyer and Farmer
        try {
            $order->buyer->notify(new \App\Notifications\OrderPaidNotification($order));
            $order->farmer->notify(new \App\Notifications\NewOrderAlertNotification($order));
        } catch (\Exception $e) {
            Log::error("Failed to send payment notifications: " . $e->getMessage());
        }
    }
}
