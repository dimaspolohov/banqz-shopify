<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaymentCreateRequest;
use App\Http\Requests\ShopUpdateRequest;
use App\Services\Quidkey\Dto\BillingAddressDto;
use App\Services\Quidkey\Dto\CreatePaymentDto;
use App\Services\Quidkey\Dto\CustomerDto;
use App\Services\Quidkey\PaymentService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ShopifyController extends Controller
{
    public function __construct()
    {
    }

    public function index(): Factory|View|Application
    {
        $store = Auth::user();
        return view('welcome', compact('store'));
    }

    public function store(ShopUpdateRequest $request): RedirectResponse
    {
        try {
            $store = Auth::user();
            $store->client_id = $request->client_id;
            $store->client_secret = $request->client_secret;
            $store->save();
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('You credentials was successfully saved!'));
    }

    public function methods(): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            'name' => 'Quidkey Checkout',
            'handle' => 'quidkey-checkout',
            'type' => 'redirect',
            'supported_card_brands' => ["visa", "mastercard"],
            'fields' => [],
        ]);
    }

    public function payment() //PaymentCreateRequest $request, PaymentService $paymentService
    {
        Log::info('Payment request received');
        return response()->json([
            'message' => 'OK',
        ]);

        $input = $request->validated();
        $billingData = $input['customer']['billing_address'];

        $dto = new CreatePaymentDto(
            customer: new CustomerDto(
                name: $billingData['given_name'] . ' ' . $billingData['family_name'],
                email: $input['customer']['email'],
                phone_number: $input['customer']['phone_number']
            ),
            billingAddress: new BillingAddressDto(
                address_line1: $billingData['line1'],
                city: $billingData['city'],
                state_province: $billingData['province'],
                country: $billingData['country_code'],
                postal_code: $billingData['postal_code'],
                company_name: $billingData['company'],
                address_line2: $billingData['line2'],
            ),
            amount: floatval($input['amount']),
            order_id: $input['id'],
            group: $input['group'],
            session_id: $input['session_id'],
            gid: $input['gid'],
            currency: $input['currency'],
            locale: $input['customer']['locale'],
            platform: 'Shopify',
            test_transaction: $input['test'],
        );

        try {
            $paymentUrl = $paymentService->create($dto);

            Log::info('Payment successfully created, payment url - ' . $paymentUrl);

            return response()->json([
                'redirect_url' => $paymentUrl,
            ]);
        } catch (Exception $exception) {
            Log::error('Unable to create payment, error received - ' . $exception->getMessage());
            abort(400, $exception->getMessage());
        }
    }

    public function refund(Request $request)
    {
        return response()->json([
            'message' => 'OK',
        ]);
    }
}
