<?php

namespace App\Http\Controllers\Payment;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;
use App\Models\CombinedOrder;
use App\Models\CustomerPackage;
use App\Models\SellerPackage;
use Illuminate\Support\Facades\Log;

class OzowPaymentController extends Controller
{
     public function pay(Request $request)
    {
        return $this->redirectToOzow($request);
    }
    public function redirectToOzow(Request $request)
{
    if (!Session::has('payment_type') || !Session::has('combined_order_id')) {
        abort(403, 'No payment session found.');
    }

    $payment_type = Session::get('payment_type');

    $siteCode     = env('OZOW_SITE_CODE');
    $apiKey       = env('OZOW_API_KEY');
    $privateKey   = env('OZOW_PRIVATE_KEY');
    $apiUrl       = env('OZOW_BASE_URL');

    $currencyCode = 'ZAR';
    $countryCode  = 'ZA';
    $transactionReference = 'TX-' . time();
    $bankReference        = $transactionReference;

    // Use .env for clean and consistent routing
    $cancelUrl  = env('OZOW_CANCEL_URL');
    $errorUrl   = env('OZOW_ERROR_URL');
    $successUrl = env('OZOW_SUCCESS_URL');
    $notifyUrl  = env('OZOW_NOTIFY_URL');

    $isTest = env('OZOW_SANDBOX_MODE') ? 'true' : 'false';

    try {
        if ($payment_type === 'cart_payment') {
            $combined_order = CombinedOrder::findOrFail(Session::get('combined_order_id'));
            $amount = $combined_order->grand_total;
        } elseif ($payment_type === 'wallet_payment') {
            $amount = Session::get('payment_data')['amount'];
        } elseif ($payment_type === 'customer_package_payment') {
            $package = CustomerPackage::findOrFail(Session::get('payment_data')['customer_package_id']);
            $amount = $package->amount;
        } elseif ($payment_type === 'seller_package_payment') {
            $package = SellerPackage::findOrFail(Session::get('payment_data')['seller_package_id']);
            $amount = $package->amount;
        } else {
            abort(403, 'Unsupported payment type.');
        }
    } catch (\Exception $e) {
        Log::error('Ozow amount fetch failed', ['error' => $e->getMessage()]);
        return redirect()->route('checkout')->with('error', 'Payment amount could not be determined.');
    }

    $amount = number_format($amount, 2, '.', '');

    $hashString = 
        trim($siteCode) .
        trim($countryCode) .
        trim($currencyCode) .
        trim($amount) .
        trim($transactionReference) .
        trim($bankReference) .
        trim($cancelUrl) .
        trim($errorUrl) .
        trim($successUrl) .
        trim($notifyUrl) .
        trim($isTest) .
        trim($privateKey);

    // Convert to lowercase before hashing
    $hashString = strtolower($hashString);

    $hashCheck = hash('sha512', $hashString);

    $data = [
        'siteCode'             => $siteCode,
        'countryCode'          => $countryCode,
        'currencyCode'         => $currencyCode,
        'amount'               => $amount,
        'transactionReference' => $transactionReference,
        'bankReference'        => $bankReference,
        'cancelUrl'            => $cancelUrl,
        'errorUrl'             => $errorUrl,
        'successUrl'           => $successUrl,
        'notifyUrl'            => $notifyUrl,
        'isTest'               => $isTest,
        'hashCheck'            => $hashCheck,
    ];

    Log::info('Ozow Request Payload (lowercase hash)', ['hashString' => $hashString, 'data' => $data]);

    Log::info('Ozow Payment Request', [
        'data'    => $data,
        'url'     => $apiUrl,
        'headers' => ['ApiKey' => $apiKey]
    ]);

    $response = Http::withHeaders([
        'Content-Type' => 'application/json',
        'ApiKey'       => $apiKey
    ])->post($apiUrl, $data);

    if ($response->successful() && isset($response['url'])) {
        Session::put('ozow_transaction_reference', $transactionReference);
        Session::put('ozow_amount', $amount);
        return redirect($response['url']);
    }

    Log::error('Ozow payment initiation failed', ['response' => $response->body()]);
    return redirect()->route('checkout')->with('error', 'Unable to initiate Ozow payment.');
}

    public function success(Request $request)
    {
        $transactionReference = Session::get('ozow_transaction_reference');
        if (!$transactionReference) {
            return redirect()->route('checkout')->with('error', 'Missing transaction reference.');
        }

        $verifyUrl = env('OZOW_VERIFY_URL');
        $siteCode = env('OZOW_SITE_CODE');
        $privateKey = env('OZOW_PRIVATE_KEY');

        // $verifyData = [
        //     'siteCode' => $siteCode,
        //     'transactionReference' => $transactionReference,
        // ];
        // ksort($verifyData);
        // $dataString = implode('', $verifyData);
        // $verifyData['hashCheck'] = hash_hmac('sha256', $dataString, $privateKey);

         // Build verify hash: siteCode + transactionReference + privateKey (lowercased) -> SHA512
    $verifyString = strtolower(trim($siteCode) . trim($transactionReference) . trim($privateKey));
    $verifyData = [
        'siteCode'             => $siteCode,
        'transactionReference' => $transactionReference,
        'hashCheck'            => hash('sha512', $verifyString),
    ];

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
        ])->post($verifyUrl, $verifyData);

        if (!$response->successful() || !$response['isSuccessful']) {
            Log::warning('Ozow verification failed', ['response' => $response->body()]);
            return redirect()->route('checkout')->with('error', 'Payment not successful.');
        }

        $payment_type = Session::get('payment_type');
        $payment_data = json_encode($request->all());

        if ($payment_type == 'cart_payment') {
            return (new \App\Http\Controllers\CheckoutController)->checkout_done(Session::get('combined_order_id'), $payment_data);
        } elseif ($payment_type == 'wallet_payment') {
            return (new \App\Http\Controllers\WalletController)->wallet_payment_done(Session::get('payment_data'), $payment_data);
        } elseif ($payment_type == 'customer_package_payment') {
            return (new \App\Http\Controllers\CustomerPackageController)->purchase_payment_done(Session::get('payment_data'), $payment_data);
        } elseif ($payment_type == 'seller_package_payment') {
            return (new \App\Http\Controllers\SellerPackageController)->purchase_payment_done(Session::get('payment_data'), $payment_data);
        }

        return redirect()->route('checkout')->with('error', 'Invalid payment session.');
    }

  public function notify(Request $request)
{
    Log::info('Ozow Notification Received', $request->all());

    $transactionReference = $request->input('transactionReference');

    if (!$transactionReference) {
        Log::warning('Ozow Notification Missing transactionReference.');
        return response()->json(['status' => 'error', 'message' => 'Missing transactionReference'], 400);
    }

    $verifyUrl = env('OZOW_VERIFY_URL');
    $siteCode = env('OZOW_SITE_CODE');
    $privateKey = env('OZOW_PRIVATE_KEY');

    // $verifyData = [
    //     'siteCode' => $siteCode,
    //     'transactionReference' => $transactionReference,
    // ];

    // ksort($verifyData);
    // $dataString = implode('', $verifyData);
    // $verifyData['hashCheck'] = hash_hmac('sha256', $dataString, $privateKey);
     // Build verify hash: siteCode + transactionReference + privateKey (lowercased) -> SHA512
    $verifyString = strtolower(trim($siteCode) . trim($transactionReference) . trim($privateKey));
    $verifyData = [
        'siteCode'             => $siteCode,
        'transactionReference' => $transactionReference,
        'hashCheck'            => hash('sha512', $verifyString),
    ];

    $response = Http::withHeaders([
        'Content-Type' => 'application/json',
    ])->post($verifyUrl, $verifyData);

    if (!$response->successful()) {
        Log::error('Ozow verification failed (network error)', ['response' => $response->body()]);
        return response()->json(['status' => 'error', 'message' => 'Verification failed'], 500);
    }

    $responseData = $response->json();
    Log::info('Ozow Verify Response', $responseData);

    if (!isset($responseData['isSuccessful']) || !$responseData['isSuccessful']) {
        Log::warning('Ozow payment not successful yet', ['status' => $responseData['status'] ?? 'unknown']);
        return response()->json(['status' => 'pending', 'message' => 'Payment not successful'], 200);
    }

    // ⚠Try to find and update your order by transactionReference
    $order = CombinedOrder::where('transaction_reference', $transactionReference)->first();

    if ($order) {
        $order->payment_status = 'paid';
        $order->save();

        Log::info('Ozow payment marked as paid for order ID: ' . $order->id);

        return response()->json(['status' => 'success', 'message' => 'Payment verified and order updated'], 200);
    }

    Log::error('No order found for transactionReference: ' . $transactionReference);
    return response()->json(['status' => 'error', 'message' => 'Order not found'], 404);
}

}