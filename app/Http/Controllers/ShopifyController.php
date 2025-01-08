<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaymentCreateRequest;
use App\Http\Requests\ShopUpdateRequest;
use App\Services\Quidkey\Dto\BillingAddressDto;
use App\Services\Quidkey\Dto\CreatePaymentDto;
use App\Services\Quidkey\Dto\CustomerDto;
use App\Services\Quidkey\PaymentService;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Auth;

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

    public function payment(PaymentCreateRequest $request, PaymentService $paymentService)
    {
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
                address_line2: $billingData['line2'],
                city: $billingData['city'],
                state_province: $billingData['province'],
                country: $billingData['country_code'],
                postal_code: $billingData['postal_code'],
                company_name: $billingData['company'],
            ),
            amount: floatval($input['amount']),
            order_id: $input['id'],
            group: $input['group'],
            session_id: $input['session_id'],
            gid: $input['gid'],
            currency: $input['currency'],
            locale: $input['merchant_locale'],
            platform: 'Shopify',
            test_transaction: config('quidkey.api.test'),
        );

        try {
            $paymentUrl = $paymentService->create($dto);
        } catch (\Exception $exception) {
        }
    }

    public function refund(Request $request)
    {
    }
}
