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
use App\Services\Quidkey\Dto\PredictBankDto;
use App\Services\Quidkey\ExpressService;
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

class ExpressController extends Controller
{
    public function __construct(private ExpressService $shopifyService, private PaymentService $paymentService)
    {
    }

    public function payment(ExpressCreateRequest $request): JsonResponse
    {
        $input = $request->validated();
        Log::info('Express Payment request received: ' . print_r($input, true));

        $shopDomain = $request->header('x-forwarded-host');
        $store = User::where('name', $shopDomain)->first();

        $firstName = !empty($input['customer']['first_name']) ? $input['customer']['first_name'] : '';
        $lastName = !empty($input['customer']['last_name']) ? $input['customer']['last_name'] : '';

        if(!empty($input['line_items'])){
            $formattedItems = collect($input['line_items'])->map(function ($item) {
                return [
                    'variantId' => "gid://shopify/ProductVariant/" . $item['variant_id'],
                    'quantity'   => $item['quantity'],
                ];
            })->toArray();

            $amount = 0;

            foreach ($input['line_items'] as $item){
                if (!isset($item['variant_id']) || !isset($item['quantity'])) {
                    return response()->json(['error' => 'Invalid line item data'], 400);
                }
                $amount += floatval($item['price']) * $item['quantity'];
            }

            try {
                $dto = new CreatePaymentDto(
                    amount: $amount,
                    selected_bank_id: !empty($input['predictedBank']) ? $input['predictedBank'] : '',
                    customer: new CustomerDto(
                        name: !empty($firstName) && !empty($lastName) ?
                            $lastName . ' ' . $firstName :
                            $lastName,
                        email: !empty($input['customer']['email']) ? $input['customer']['email'] : '',
                        phone_number: !empty($input['customer']['phone_number']) ? $input['customer']['phone_number'] : '',
                        id: !empty($input['customer']['id']) ? $input['customer']['id'] : ''
                    ),
                    billingAddress: new BillingAddressDto(
                        address_line1: !empty($input['customer']['address1']) ? $input['customer']['address1'] : '',
                        city: !empty($input['customer']['city']) ? $input['customer']['city'] : '',
                        state_province: !empty($input['customer']['province']) ? $input['customer']['province'] : '',
                        country: !empty($input['customer']['country']) ? $input['customer']['country'] : 'GB',
                        postal_code: !empty($input['customer']['zip']) ? $input['customer']['zip'] : '',
                        address_line2: !empty($input['customer']['address2']) ? $input['customer']['address2'] : '',
                    ),
                    test_transaction: config('quidkey.api.test'),
                );
                $order = $this->shopifyService->draftOrder($formattedItems, $dto, $store);

                $dto->order_id = $order['id'];
                $dto->gid = $order['id'];

                unset($dto->customer->id);

                $paymentUrl = $this->paymentService
                    ->create($dto, $shopDomain, $order['invoiceUrl'], true);
            }catch (Exception $exception){
                Log::error('Unable to create express order, error received - ' . $exception->getMessage());
                return response()->json(['error' => 'Unable to create express order, error received - ' . $exception->getMessage()], 404);
            }

            return response()->json([
                'redirectUrl' => $paymentUrl,
            ]);
        }else{
            $dto = new PredictBankDto(
                customer_country: !empty($input['customer']['country']) ? $input['customer']['country'] : 'GB',
                phone_number: !empty($input['customer']['phone_number']) ? $input['customer']['phone_number'] : '',
                email: !empty($input['customer']['email']) ? $input['customer']['email'] : ''
            );

            try {
                $banks = $this->paymentService->predict($dto, $shopDomain);

                return response()->json($banks[0]);
            }catch (Exception $exception){
                Log::error('Unable to predict bank, error received - ' . $exception->getMessage());
                return response()->json(['error' => 'Unable to predict bank, error received - ' . $exception->getMessage()], 404);
            }

        }
    }

    public function success(Payment $payment): RedirectResponse|Redirector
    {
        try {
            if ($payment->status != Payment::STATUS_COMPLETED) {
                $this->shopifyService->failed($payment);
                return redirect($payment->cancel_url);
            }

            $redirectUrl = $this->shopifyService->success($payment);
            if ($redirectUrl) {
                return redirect($redirectUrl);
            }

            $this->shopifyService->failed($payment);
            return redirect($payment->cancel_url);
        } catch (Exception $exception) {
            Log::error('Success payment error - ' . $exception->getMessage());
            return redirect($payment->cancel_url);
        }
    }
}
