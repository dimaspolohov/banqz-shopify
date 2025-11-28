<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExpressCreateRequest;
use App\Http\Requests\PaymentCompleteRequest;
use App\Http\Requests\PaymentCreateRequest;
use App\Http\Requests\RefundCompleteRequest;
use App\Http\Requests\RefundCreateRequest;
use App\Http\Requests\ShopUpdateRequest;
use App\Models\Payment;
use App\Models\User;
use App\Services\Quidkey\ApiService;
use App\Services\Quidkey\Dto\BillingAddressDto;
use App\Services\Quidkey\Dto\CompletePaymentDto;
use App\Services\Quidkey\Dto\CreatePaymentDto;
use App\Services\Quidkey\Dto\CreateRefundDto;
use App\Services\Quidkey\Dto\CustomerDto;
use App\Services\Quidkey\IntegrationService;
use App\Services\Quidkey\PaymentService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\JsonResponse;
use Osiset\ShopifyApp\Objects\Values\ShopDomain;

class ShopifyController extends Controller
{
    public function __construct(private IntegrationService $shopifyService, private PaymentService $paymentService)
    {
    }

    public function index(): Factory|View|Application
    {
        $store = Auth::user();
        return view('welcome', compact('store'));
    }

    public function refundComplete(RefundCompleteRequest $request): JsonResponse
    {
        $input = $request->validated();

        Log::info('Refund complete request received: ' . print_r($input, true));

        $payment = Payment::where('payment_id', '=', $input['id'])->firstOrFail();

        try {
            if ($input['status'] == 'approved') {
                $this->shopifyService->refundApprove($payment);
                $payment->status = Payment::STATUS_REFUND_REFUNDED;
            } else {
                $this->shopifyService->refundReject($payment, $input['reason']);
                $payment->status = Payment::STATUS_REFUND_REJECTED;
            }

            $payment->save();

            Log::info('Refund successfully completed');

            return response()->json();
        } catch (Exception $exception) {
            Log::error('Unable to refund payment, error received - ' . $exception->getMessage());
            abort(400, $exception->getMessage());
        }
    }

    public function refund(RefundCreateRequest $request): JsonResponse
    {
        $input = $request->validated();

        Log::info('Refund request received: ' . print_r($input, true));

        $dto = new CreateRefundDto(
            id: $input['id'],
            gid: $input['gid'],
            payment_id: $input['payment_id'],
            amount: $input['amount'],
            test: $input['test'],
            currency: $input['currency'],
            merchant_locale: $input['merchant_locale'],
            proposed_at: $input['proposed_at']
        );

        try {
            $this->paymentService->refund($dto, $request->header('Shopify-Shop-Domain'));

            Log::info('Refund successfully created');

            return response()->json([], 201);
        } catch (Exception $exception) {
            Log::error('Unable to refund payment, error received - ' . $exception->getMessage());
            abort(400, $exception->getMessage());
        }
    }

    public function store(ShopUpdateRequest $request): Application|Factory|View|RedirectResponse
    {
        $store = Auth::user();
        if(empty($store)){
            $shop = ShopDomain::fromRequest($request);
            $store = User::where('name', $shop->toNative())->first();
        }

        if(empty($store)){
            return view('welcome', ['store' => $store, 'formErrors' => [['message' => 'Store not found. Please re-install the app.']]]);
        }

        if(!empty($request->client_id)){
            $store->client_id = $request->client_id;
        }

        if(!empty($request->client_secret)){
            $store->client_secret = $request->client_secret;
        }
        $store->save();

        try {
            $apiService = new ApiService($store);

            $apiService->getToken();
        } catch (\Exception $e) {
            return view('welcome', ['store' => $store, 'formErrors' => [['message' => 'Connection failed. Please check your credentials or contact us at <a href="mailto:support@quidkey.com">support@quidkey.com.</a>']]]);
        }

        try {
            $this->shopifyService->activate($store);
        } catch (\Exception $e) {
            return view('welcome', ['store' => $store, 'formErrors' => [['message' => 'Shopify activation failed. Please check your credentials or contact us at <a href="mailto:support@quidkey.com">support@quidkey.com.</a>']]]);
        }

        $api_key = config('shopify-app.api_key');

        $app_link = "https://{$store->name}/services/payments_partners/gateways/{$api_key}/settings";

        return view('welcome', [
            'store' => $store,
            'app_link' => $app_link,
            'success' => true,
        ]);
    }

    public function payment(PaymentCreateRequest $request): JsonResponse
    {
        $input = $request->validated();

        Log::info('Payment request received: ' . print_r($input, true));

        $billingData = $input['customer']['billing_address'];

        $dto = new CreatePaymentDto(
            amount: floatval($input['amount']),
            order_id: $input['id'],
            gid: $input['gid'],
            customer: new CustomerDto(
                name:   !empty($billingData['given_name']) ?
                    $billingData['family_name'] . ' ' . $billingData['given_name'] :
                    $billingData['family_name'],
                email: !empty($input['customer']['email']) ? $input['customer']['email'] : '',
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
            group: $input['group'],
            session_id: !empty($input['session_id']) ?: '',
            currency: $input['currency'],
            locale: $input['customer']['locale'],
            test_transaction: (bool)$input['test'],
        );

        try {
            unset($dto->customer->id);
            $paymentUrl = $this->paymentService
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

    public function complete(PaymentCompleteRequest $request): JsonResponse
    {
        Log::info('Payment webhook received: ' . print_r($request->json(), true));

        $this->paymentService->complete(new CompletePaymentDto(
            id: $request->gid,
            status: $request->status,
        ));

        return response()->json([
            'success' => true,
        ]);
    }


    public function success(Payment $payment): RedirectResponse|Redirector
    {
        try {
            if ($payment->status != Payment::STATUS_COMPLETED) {
                $fail_url = $this->shopifyService->failed('Payment not completed please try again.', $payment);
                return redirect($fail_url);
            }

            $redirectUrl = $this->shopifyService->success($payment);
            if ($redirectUrl) {
                return redirect($redirectUrl);
            }

            $fail_url = $this->shopifyService->failed('Payment processing failed please try again.', $payment);
            return redirect($fail_url);
        } catch (Exception $exception) {
            Log::error('Success payment error - ' . $exception->getMessage());
            return redirect($payment->cancel_url);
        }
    }
}
