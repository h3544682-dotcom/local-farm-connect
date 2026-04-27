<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Services\MpesaService;
use App\Services\SMSService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MpesaController extends Controller
{
    protected $mpesaService;

    public function __construct(MpesaService $mpesaService)
    {
        $this->mpesaService = $mpesaService;
    }

    public function stkPush(Request $request)
    {
        $request->validate([
            'order_id' => 'required|exists:orders,id',
            'phone' => 'required',
            'amount' => 'required|numeric',
        ]);

        $response = $this->mpesaService->stkPush(
            $request->phone,
            $request->amount,
            $request->order_id
        );

        if (isset($response['ResponseCode']) && $response['ResponseCode'] == '0') {
            // Create payment record
            Payment::create([
                'order_id' => $request->order_id,
                'checkout_request_id' => $response['CheckoutRequestID'],
                'amount' => $request->amount,
                'status' => 'pending',
                'payment_method' => 'mpesa_stk',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'STK Push sent. Please check your phone.',
                'checkout_request_id' => $response['CheckoutRequestID']
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Failed to initiate M-Pesa payment: ' . ($response['errorMessage'] ?? 'Unknown error')
        ], 400);
    }

    public function stkCallback(Request $request)
    {
        $callbackData = $request->all();
        Log::info('M-Pesa STK Callback Received', $callbackData);

        if (!isset($callbackData['Body']['stkCallback'])) {
            Log::error('M-Pesa Callback: Invalid JSON structure');
            return response()->json(['ResultCode' => 1, 'ResultDesc' => 'Invalid structure']);
        }

        $stkCallback = $callbackData['Body']['stkCallback'];
        $resultCode = $stkCallback['ResultCode'];
        $checkoutRequestId = $stkCallback['CheckoutRequestID'];
        
        $payment = Payment::where('checkout_request_id', $checkoutRequestId)->first();

        if (!$payment) {
            Log::error('M-Pesa Callback: Payment not found', ['checkout_request_id' => $checkoutRequestId]);
            return response()->json(['ResultCode' => 1, 'ResultDesc' => 'Payment not found']);
        }

        if ($resultCode == 0) {
            // Success
            $metadata = $callbackData['Body']['stkCallback']['CallbackMetadata']['Item'];
            $receipt = null;
            foreach ($metadata as $item) {
                if ($item['Name'] == 'MpesaReceiptNumber') {
                    $receipt = $item['Value'];
                    break;
                }
            }

            $payment->update([
                'status' => 'completed',
                'mpesa_receipt_number' => $receipt,
            ]);

            $order = $payment->order;
            $order->update(['status' => 'paid']);
            
            // Notify Buyer and Farmer
            try {
                $order->buyer->notify(new \App\Notifications\OrderPaidNotification($order));
                $order->farmer->notify(new \App\Notifications\NewOrderAlertNotification($order));
            } catch (\Exception $e) {
                Log::error("Failed to send payment notifications: " . $e->getMessage());
            }

            Log::info('Payment Successful', ['order_id' => $payment->order_id, 'receipt' => $receipt]);
        } else {
            // Failed
            $payment->update(['status' => 'failed']);
            $payment->order->update(['status' => 'payment_failed']);
            Log::warning('Payment Failed', ['order_id' => $payment->order_id, 'result_code' => $resultCode]);
        }

        return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Success']);
    }

    public function b2cCallback(Request $request)
    {
        Log::info('M-Pesa B2C Callback Received (Simulated)', $request->all());
        
        $callbackData = $request->all();
        // Simulating the failure case to trigger admin SMS
        if (isset($callbackData['Result']['ResultCode']) && $callbackData['Result']['ResultCode'] != 0) {
            $conversationId = $callbackData['Result']['ConversationID'] ?? null;
            $payout = $conversationId ? \App\Models\Payout::where('b2c_conversation_id', $conversationId)->with('order.farmer')->first() : null;

            $admin = \App\Models\User::where('role', 'admin')->first();
            if ($admin) {
                try {
                    $admin->notify(new \App\Notifications\AdminAlertNotification($payout ? $payout->order : null, 'payout_failure'));
                } catch (\Exception $e) {
                    Log::error("Failed to notify admin of payout failure: " . $e->getMessage());
                }
            }
        }

        return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Success']);
    }
}
