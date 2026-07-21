<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\CustomerPackageController;
use App\Http\Controllers\SellerPackageController;
use App\Models\CombinedOrder;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class YocoController extends Controller
{
    /**
     * Initiate Yoco payment from mobile app
     * URL: /api/v2/yoco/initiate
     */
    public function initiate(Request $request)
    {
        $payment_type = $request->payment_type;
        $combined_order_id = $request->combined_order_id;
        $amount = $request->amount;
        $user_id = $request->user_id;
        $order_id = $request->order_id;
        $package_id = $request->package_id;

        // Determine amount and description based on payment type
        $description = "Yoco Payment";

        if ($payment_type == 'cart_payment') {
            $combined_order = CombinedOrder::findOrFail($combined_order_id);
            $amount = $combined_order->grand_total;
            $description = "Cart Order #" . $combined_order_id;
        } elseif ($payment_type == 'order_re_payment') {
            $order = Order::findOrFail($order_id);
            $amount = $order->grand_total;
            $description = "Re-Payment for Order #" . $order_id;
        } elseif ($payment_type == 'wallet_payment') {
            $description = "Wallet Top-up";
        } elseif ($payment_type == 'customer_package_payment') {
            $description = "Customer Package Purchase";
        } elseif ($payment_type == 'seller_package_payment') {
            $description = "Seller Package Purchase";
        }

        // Convert amount to cents
        $amountInCents = intval($amount * 100);
        $currency = \App\Models\Currency::findOrFail(get_setting('system_default_currency'))->code ?? 'ZAR';

        // Build metadata
        $metadata = [
            'description' => $description,
            'payment_type' => $payment_type,
            'user_id' => $user_id,
            'source' => 'mobile_app',
        ];

        // Add specific metadata based on payment type
        if ($payment_type == 'cart_payment') {
            $metadata['combined_order_id'] = $combined_order_id;
        } elseif ($payment_type == 'order_re_payment') {
            $metadata['order_id'] = $order_id;
        } elseif ($payment_type == 'customer_package_payment' || $payment_type == 'seller_package_payment') {
            $metadata['package_id'] = $package_id;
        }

        $token = Str::random(32);

        try {
            // Call Yoco Checkout API
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . env('YOCO_SECRET_KEY'),
                'Content-Type' => 'application/json',
            ])->post('https://payments.yoco.com/api/checkouts', [
                'amount' => $amountInCents,
                'currency' => $currency,
                'cancelUrl' => url('/api/v2/yoco/cancel') . '?token=' . $token,
                'successUrl' => url('/api/v2/yoco/return') . '?token=' . $token,
                'failureUrl' => url('/api/v2/yoco/cancel') . '?token=' . $token,
                'metadata' => $metadata,
            ]);

            if ($response->successful()) {
                $data = $response->json();

                Cache::put('yoco_checkout_' . $token, $data['id'], now()->addHours(2));

                Log::info('Yoco API Checkout Created', [
                    'checkout_id' => $data['id'],
                    'token' => $token,
                    'amount' => $amountInCents,
                    'metadata' => $metadata,
                ]);

                // Redirect to Yoco's hosted checkout page
                return redirect($data['redirectUrl']);
            } else {
                Log::error('Yoco API Checkout Error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return response()->json([
                    'result' => false,
                    'message' => 'Unable to create Yoco checkout',
                    'error' => $response->body(),
                ], 400);
            }
        } catch (\Exception $e) {
            Log::error('Yoco API Exception', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'result' => false,
                'message' => 'An error occurred: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Handle Yoco payment return (success)
     */
    public function return(Request $request)
    {
        $token = $request->token;
        $checkoutId = $request->id;

        if (!$checkoutId && $token) {
            $checkoutId = Cache::get('yoco_checkout_' . $token);
        }

        Log::info('Yoco return hit', [
            'token' => $token,
            'checkout_id' => $checkoutId,
            'query' => $request->all(),
        ]);

        if (!$checkoutId) {
            return view('frontend.payment.yoco_result', [
                'success' => false,
                'message' => 'Invalid checkout session',
            ]);
        }

        try {
            // Fetch checkout details from Yoco
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . env('YOCO_SECRET_KEY'),
            ])->get("https://payments.yoco.com/api/checkouts/{$checkoutId}");

            if (!$response->successful()) {
                return view('frontend.payment.yoco_result', [
                    'success' => false,
                    'message' => 'Unable to verify payment',
                ]);
            }

            $checkout = $response->json();

            if (($checkout['status'] ?? null) === 'completed') {
                $metadata = $checkout['metadata'] ?? [];
                $paymentType = $metadata['payment_type'] ?? null;
                $payment_details = json_encode($checkout);

                // Process payment based on type
                if ($paymentType == 'cart_payment' && isset($metadata['combined_order_id'])) {
                    checkout_done($metadata['combined_order_id'], $payment_details);
                } elseif ($paymentType == 'order_re_payment' && isset($metadata['order_id'])) {
                    order_re_payment_done($metadata['order_id'], 'Yoco', $payment_details);
                } elseif ($paymentType == 'wallet_payment') {
                    $amount = $checkout['amount'] / 100;
                    wallet_payment_done($metadata['user_id'], $amount, 'Yoco', $payment_details);
                } elseif ($paymentType == 'customer_package_payment' && isset($metadata['package_id'])) {
                    customer_purchase_payment_done($metadata['user_id'], $metadata['package_id'], 'Yoco', $payment_details);
                } elseif ($paymentType == 'seller_package_payment' && isset($metadata['package_id'])) {
                    seller_purchase_payment_done($metadata['user_id'], $metadata['package_id'], 'Yoco', $payment_details);
                }

                return view('frontend.payment.yoco_result', [
                    'success' => true,
                    'message' => 'Payment successful!',
                ]);
            } else {
                return view('frontend.payment.yoco_result', [
                    'success' => false,
                    'message' => 'Payment not completed',
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Yoco return verification failed', ['error' => $e->getMessage()]);
            return view('frontend.payment.yoco_result', [
                'success' => false,
                'message' => 'Something went wrong',
            ]);
        }
    }

    /**
     * Handle Yoco payment cancel
     */
    public function cancel(Request $request)
    {
        return view('frontend.payment.yoco_result', [
            'success' => false,
            'message' => 'Payment was cancelled',
        ]);
    }
}
