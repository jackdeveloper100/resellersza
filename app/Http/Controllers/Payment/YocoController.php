<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CustomerPackageController;
use App\Http\Controllers\SellerPackageController;
use App\Http\Controllers\WalletController;
use App\Models\CombinedOrder;
use App\Models\Order;
use App\Models\CustomerPackage;
use App\Models\SellerPackage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;
use Session;
use Auth;
use App\Models\User;

class YocoController extends Controller
{
    public function pay(Request $request)
    {
        // Determine payment context
        if (Session::has('payment_type')) {
            $paymentType = Session::get('payment_type');
            $paymentData = Session::get('payment_data');

            $amount = 0;
            $orderId = null;
            $description = "Yoco Payment";

            if ($paymentType == 'cart_payment') {
                $combined_order = CombinedOrder::findOrFail(Session::get('combined_order_id'));
                $amount = $combined_order->grand_total;
                $orderId = $combined_order->id;
                $description = "Cart Order #" . $orderId;
            } elseif ($paymentType == 'order_re_payment') {
                $order = Order::findOrFail($paymentData['order_id']);
                $amount = $order->grand_total;
                $orderId = $order->id;
                $description = "Re-Payment for Order #" . $orderId;
            } elseif ($paymentType == 'wallet_payment') {
                $amount = $paymentData['amount'];
                $orderId = rand(100000, 999999);
                $description = "Wallet Top-up";
            } elseif ($paymentType == 'customer_package_payment') {
                $package = CustomerPackage::findOrFail($paymentData['customer_package_id']);
                $amount = $package->amount;
                $orderId = rand(100000, 999999);
                $description = "Customer Package Purchase";
            } elseif ($paymentType == 'seller_package_payment') {
                $package = SellerPackage::findOrFail($paymentData['seller_package_id']);
                $amount = $package->amount;
                $orderId = rand(100000, 999999);
                $description = "Seller Package Purchase";
            }

            // Redirect to Yoco payment page (frontend integration)
            return view('frontend.payment.yoco', [
                'amount' => $amount,
                'order_id' => $orderId,
                'description' => $description,
                'public_key' => env('YOCO_PUBLIC_KEY'),
                'currency' => \App\Models\Currency::findOrFail(get_setting('system_default_currency'))->code,
            ]);
        }

        flash(translate('Invalid payment session.'))->error();
        return redirect()->route('home');
    }

    /**
     * Create a Yoco Checkout session (New Checkout API)
     */
    public function createCheckout(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'currency' => 'required|string',
            'description' => 'required|string',
        ]);

        $amount = $request->amount;
        $currency = $request->currency;
        $description = $request->description;

        // Convert amount to cents
        $amountInCents = intval($amount * 100);

        try {
            // Get payment context from session
            $paymentType = Session::get('payment_type');
            $paymentData = Session::get('payment_data');

            
            // Build metadata
            $metadata = [
                'description' => $description,
                'payment_type' => $paymentType,
                'user_id' => Auth::id() ?? 'guest',
            ];

            // Add specific metadata based on payment type
            if ($paymentType == 'cart_payment') {
                $metadata['combined_order_id'] = Session::get('combined_order_id');
            } elseif ($paymentType == 'order_re_payment') {
                $metadata['order_id'] = $paymentData['order_id'];
            } elseif ($paymentType == 'customer_package_payment') {
                $metadata['customer_package_id'] = $paymentData['customer_package_id'];
            } elseif ($paymentType == 'seller_package_payment') {
                $metadata['seller_package_id'] = $paymentData['seller_package_id'];
            }

            // Call Yoco Checkout API
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . env('YOCO_SECRET_KEY'),
                'Content-Type' => 'application/json',
            ])->post('https://payments.yoco.com/api/checkouts', [
                'amount' => $amountInCents,
                'currency' => $currency,
                'cancelUrl' => route('yoco.cancel'),
                'successUrl' => route('yoco.success'),
                'failureUrl' => route('yoco.failure'),
                'metadata' => $metadata,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                
                // Store checkout ID in session for verification
                Session::put('yoco_checkout_id', $data['id']);
                
                Log::info('Yoco Checkout Created', [
                    'checkout_id' => $data['id'],
                    'amount' => $amountInCents,
                    'metadata' => $metadata,
                ]);
                
                // Redirect to Yoco's hosted checkout page
                return redirect($data['redirectUrl']);
            } else {
                Log::error('Yoco Checkout API Error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                
                flash(translate('Unable to create checkout. Please try again.'))->error();
                return back();
            }
        } catch (\Exception $e) {
            Log::error('Yoco Checkout Exception', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            flash(translate('An error occurred. Please try again.'))->error();
            return back();
        }
    }

    // Callback after payment success (Checkout API redirect - actual processing happens in webhook)
    public function success(Request $request)
    {
        try {
            $checkoutId = Session::get('yoco_checkout_id');
    
            if (!$checkoutId) {
                flash('Invalid session.')->error();
                return redirect()->route('home');
            }
    
            // Fetch checkout details from Yoco
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . env('YOCO_SECRET_KEY'),
            ])->get("https://payments.yoco.com/api/checkouts/{$checkoutId}");
    
            if (!$response->successful()) {
                flash('Unable to verify payment.')->error();
                return redirect()->route('home');
            }
    
            $checkout = $response->json();
    
            if (($checkout['status'] ?? null) === 'completed') {
                $payload = $checkout;
                $metadata = $payload['metadata'] ?? [];
                $paymentType = $metadata['payment_type'] ?? null;
                $payment_details = json_encode($payload);

                // Process payment here just like in webhook
                if ($paymentType == 'cart_payment' && isset($metadata['combined_order_id'])) {
                    (new CheckoutController)->checkout_done($metadata['combined_order_id'], $payment_details);
                    return redirect()->route('order_confirmed');
                } elseif ($paymentType == 'order_re_payment' && isset($metadata['order_id'])) {
                    $payment_data = ['order_id' => $metadata['order_id']];
                    (new CheckoutController)->orderRePaymentDone($payment_data, $payment_details);
                } elseif ($paymentType == 'wallet_payment') {
                    $payment_data = [
                        'amount' => $payload['amount'] / 100,
                        'user_id' => $metadata['user_id'],
                    ];
                    (new WalletController)->wallet_payment_done($payment_data, $payment_details);
                } elseif ($paymentType == 'customer_package_payment' && isset($metadata['customer_package_id'])) {
                    $payment_data = ['customer_package_id' => $metadata['customer_package_id']];
                    (new CustomerPackageController)->purchase_payment_done($payment_data, $payment_details);
                } elseif ($paymentType == 'seller_package_payment' && isset($metadata['seller_package_id'])) {
                    $payment_data = ['seller_package_id' => $metadata['seller_package_id']];
                    (new SellerPackageController)->purchase_payment_done($payment_data, $payment_details);
                }
    
                flash('Payment successful!')->success();
            } else {
                flash('Payment not completed.')->error();
            }
    
            return redirect()->route('home');
        } catch (\Exception $e) {
            Log::error('Yoco success verification failed', ['error' => $e->getMessage()]);
            flash('Something went wrong.')->error();
            return redirect()->route('home');
        }
    }


    public function cancel()
    {
        flash(translate('Payment cancelled.'))->error();
        return redirect()->route('home');
    }

    public function failure()
    {
        flash(translate('Payment failed.'))->error();
        return redirect()->route('home');
    }

    /**
     * Webhook handler for Yoco Checkout API
     * This is called by Yoco when payment status changes
     */
    public function webhook(Request $request)
    {
        try {
            $event = $request->all();
            
            Log::info('Yoco Checkout Webhook Received', $event);

            // Verify the webhook (optional but recommended)
            // $signature = $request->header('X-Yoco-Signature');
            // ... implement signature verification ...

            if (isset($event['type']) && $event['type'] === 'payment.notification') {
                $payload = $event['payload'] ?? [];
                $status = $payload['status'] ?? null;
                $checkoutId = $payload['id'] ?? null;
                $paymentId = $payload['paymentId'] ?? null;
                $metadata = $payload['metadata'] ?? [];

                if ($status === 'completed' && $paymentId) {
                    Log::info('Yoco Payment Completed via Webhook', [
                        'checkout_id' => $checkoutId,
                        'payment_id' => $paymentId,
                        'metadata' => $metadata,
                    ]);

                    // Process the payment based on payment type
                    $paymentType = $metadata['payment_type'] ?? null;
                    $payment_details = json_encode($payload);

                    if ($paymentType == 'cart_payment' && isset($metadata['combined_order_id'])) {
                        (new CheckoutController)->checkout_done($metadata['combined_order_id'], $payment_details);
                    } elseif ($paymentType == 'order_re_payment' && isset($metadata['order_id'])) {
                        $payment_data = ['order_id' => $metadata['order_id']];
                        (new CheckoutController)->orderRePaymentDone($payment_data, $payment_details);
                    } elseif ($paymentType == 'wallet_payment') {
                        // Handle wallet payment
                        $payment_data = [
                            'amount' => $payload['amount'] / 100,
                            'user_id' => $metadata['user_id'],
                        ];
                        (new WalletController)->wallet_payment_done($payment_data, $payment_details);
                    } elseif ($paymentType == 'customer_package_payment' && isset($metadata['customer_package_id'])) {
                        $payment_data = ['customer_package_id' => $metadata['customer_package_id']];
                        (new CustomerPackageController)->purchase_payment_done($payment_data, $payment_details);
                    } elseif ($paymentType == 'seller_package_payment' && isset($metadata['seller_package_id'])) {
                        $payment_data = ['seller_package_id' => $metadata['seller_package_id']];
                        (new SellerPackageController)->purchase_payment_done($payment_data, $payment_details);
                    }
                }
            }

            return response()->json(['received' => true], 200);
            
        } catch (\Exception $e) {
            Log::error('Yoco Webhook Exception', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return response()->json(['error' => 'Webhook processing failed'], 500);
        }
    }
}
    