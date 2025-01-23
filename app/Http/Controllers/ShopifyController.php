<?php

namespace App\Http\Controllers;

use App\Http\Middleware\AuthPaymentsRequest;
use App\Http\Requests\PaymentCompleteRequest;
use App\Http\Requests\PaymentCreateRequest;
use App\Http\Requests\ShopUpdateRequest;
use App\Models\Payment;
use App\Services\Quidkey\Dto\BillingAddressDto;
use App\Services\Quidkey\Dto\CompletePaymentDto;
use App\Services\Quidkey\Dto\CreatePaymentDto;
use App\Services\Quidkey\Dto\CustomerDto;
use App\Services\Quidkey\PaymentService;
use App\Services\Quidkey\ShopifyService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\JsonResponse;

class ShopifyController extends Controller
{
    public function __construct(private ShopifyService $shopifyService)
    {
    }

    public function index(): Factory|View|Application
    {
        $store = Auth::user();
        return view('welcome', compact('store'));
    }

    public function store(ShopUpdateRequest $request): Application|Factory|View
    {
        try {
            $store = Auth::user();
            $store->client_id = $request->client_id;
            $store->client_secret = $request->client_secret;
            $store->save();

            $date = Carbon::now()->subDays(60)->toDateString();

            /*$result = $this->shopifyService->byStore($store)->api()
                            ->graph(
                                '{ orders (first: 100, query: "updated_at:>' . $date . '") { edges { node { customer { paymentMethods { nodes { instrument { CustomerCreditCard { brand } } } } } } } } }'
                            );
            dd($result);*/
            $result = $this->shopifyService->byStore($store)->payment()->api()
                          ->graph(
                              'mutation paymentsAppConfigure($externalHandle: String, $ready: Boolean!)
                               { paymentsAppConfigure(externalHandle: $externalHandle, ready: $ready) 
                               { userErrors { field message } paymentsAppConfiguration { ready } } }',
                              ['externalHandle' => 'quidkey-checkout', 'ready' => true]
                          );

            if ($result['errors']) {
                return view('welcome', ['store' => $store, 'formErrors' => $result['errors']]);
            }
        } catch (\Exception $e) {
            return view('welcome', ['store' => $store, 'formErrors' => [['message' => $e->getMessage()]]]);
        }

        $storeName = explode('.', $store->name)[0];
        $app_link = "https://admin.shopify.com/store/" . $storeName .
                    "/settings/payments/alternative-providers/" . config('shopify-app.provider_id');

        return view('welcome', [
            'store' => $store,
            'success' => 'Credentials was saved, activate you app <a target="_blank" href="' . $app_link . '">here</a>'
        ]);
    }

    public function methods(): JsonResponse
    {
        return response()->json([
            'name' => 'Quidkey Checkout',
            'handle' => 'quidkey-checkout',
            'type' => 'redirect',
            'supported_currencies' => ["GBP"],
            'supported_card_brands' => ["visa", "mastercard"],
            'fields' => [],
        ]);
    }

    public function customization(Request $request): void
    {
        Log::info('Payment customization received: ' . print_r($request->json(), true));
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
            group: $input['group'],
            session_id: !empty($input['session_id']) ?: '',
            gid: $input['gid'],
            currency: $input['currency'],
            locale: $input['customer']['locale'],
            platform: 'Shopify',
            test_transaction: (bool)$input['test'],
        );

        try {
            $paymentUrl = $paymentService
                ->create($dto, $request->header('Shopify-Shop-Domain'), $input['payment_method']['data']['cancel_url']);

            Log::info('Payment successfully created, payment url - ' . $paymentUrl);

            return response()->json([
                'redirect_url' => $paymentUrl,
            ]);
        } catch (Exception $exception) {
            Log::error('Unable to create payment, error received - ' . $exception->getMessage());
            abort(400, $exception->getMessage());
        }
    }

    public function complete(PaymentCompleteRequest $request, PaymentService $paymentService): JsonResponse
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

    /**
     * @throws Exception
     */
    public function success(Payment $payment, PaymentService $paymentService): Factory|View|string
    {
        if ($payment->status != Payment::STATUS_COMPLETED) {
            $fail_url = $paymentService->failed('Payment not completed please try again.', $payment);
            return view(
                'success',
                ['fail_url' => $fail_url, 'formErrors' => [['message' => 'Payment not completed please try again.']]]
            );
        }

        try {
            $redirectUrl = $paymentService->success($payment);
            if ($redirectUrl) {
                return redirect($redirectUrl);
            }

            $fail_url = $paymentService->failed('Payment processing failed please try again.', $payment);
            return view(
                'success',
                ['fail_url' => $fail_url, 'formErrors' => [['message' => 'Failed to complete payment.']]]
            );
        } catch (Exception $exception) {
            return view(
                'success',
                ['fail_url' => $payment->cancel_url, 'formErrors' => [['message' => $exception->getMessage()]]]
            );
        }
    }
}
