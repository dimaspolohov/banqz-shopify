<?php

namespace App\Http\Controllers;

use App\Http\Middleware\AuthRequest;
use App\Http\Requests\PaymentCreateRequest;
use App\Http\Requests\ShopUpdateRequest;
use App\Services\Quidkey\Dto\BillingAddressDto;
use App\Services\Quidkey\Dto\CompletePaymentDto;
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
use Illuminate\Http\JsonResponse;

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

            $api = $store->api();

            $result = $api->removeMiddleware('request:auth')
                          ->addMiddleware(new AuthRequest($api), 'request:auth')
                          ->graph(
                              'mutation paymentsAppConfigure($externalHandle: String, $ready: Boolean!)
                               { paymentsAppConfigure(externalHandle: $externalHandle, ready: $ready) 
                               { userErrors { field message } paymentsAppConfiguration { ready } } }',
                              ['externalHandle' => 'quidkey-checkout', 'ready' => true]
                          );

            if ($result['errors']) {
                dd($result);
            }
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('You credentials was successfully saved!'));
    }

    public function methods(): JsonResponse
    {
        return response()->json([
            'name' => 'Quidkey Checkout',
            'handle' => 'quidkey-checkout',
            'type' => 'redirect',
            'supported_card_brands' => ["visa", "mastercard"],
            'fields' => [],
        ]);
    }

    public function payment(PaymentCreateRequest $request, PaymentService $paymentService)
    {
        $input = $request->validated();

        Log::info('Payment request received: ' . print_r($input, true));

        $billingData = $input['customer']['billing_address'];

        $dto = new CreatePaymentDto(
            customer: new CustomerDto(
                name:   !empty($billingData['given_name']) ?
                    $billingData['family_name'] . ' ' . $billingData['given_name'] :
                    $billingData['family_name'],
                email: !empty($input['customer']['email']) ? $input['customer']['email'] : 'shopify@test.ru',
                phone_number: !empty($input['customer']['phone_number']) ? $input['customer']['phone_number'] : ''
            ),
            billingAddress: new BillingAddressDto(
                address_line1: $billingData['line1'],
                city: $billingData['city'],
                state_province: $billingData['province'],
                country: $billingData['country_code'],
                postal_code: $billingData['postal_code'],
                company_name: !empty($billingData['company']) ?: '',
                address_line2: !empty($billingData['line2']) ?: '',
            ),
            amount: floatval($input['amount']),
            order_id: $input['id'],
            success_url_redirect: route('payment.success', ['id' => $input['gid']]),
            fail_url_redirect: route('payment.failed', ['id' => $input['gid']]),
            group: $input['group'],
            session_id: !empty($input['session_id']) ?: '',
            gid: $input['gid'],
            currency: $input['currency'],
            locale: $input['customer']['locale'],
            platform: 'Shopify',
            test_transaction: (bool)$input['test'],
        );

        try {
            $paymentUrl = $paymentService->create($dto, $request->header('Shopify-Shop-Domain'));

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
            'success' => true,
        ]);
    }

    public function complete(Request $request, PaymentService $paymentService): JsonResponse
    {
        Log::info('Payment webhook received: ' . print_r($request->json(), true));

        $paymentService->complete(new CompletePaymentDto(
            id: $request->gid,
            status: $request->status,
        ));

        return response()->json([
            'success' => true,
        ]);
    }

    public function success(string $id, PaymentService $paymentService)
    {
        Log::info('Success page opened by order №' . $id);

        $redirectUrl = $paymentService->success($id);

        if ($redirectUrl) {
            return redirect($redirectUrl);
        }

        return response()->json([
            'success' => true,
        ]);
    }

    public function failed(string $id, PaymentService $paymentService)
    {
        Log::info('Failed page opened by order №' . $id);

        $redirectUrl = $paymentService->failed($id);

        if ($redirectUrl) {
            return redirect($redirectUrl);
        }

        return response()->json([
            'success' => true,
        ]);
    }
}
