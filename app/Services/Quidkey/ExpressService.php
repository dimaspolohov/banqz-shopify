<?php

namespace App\Services\Quidkey;

use App\Models\Payment;
use App\Models\User;
use App\Services\Quidkey\Dto\CompletePaymentDto;
use App\Services\Quidkey\Dto\CompleteRefundDto;
use App\Services\Quidkey\Dto\CreatePaymentDto;
use Exception;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use JetBrains\PhpStorm\NoReturn;
use Osiset\BasicShopifyAPI\ResponseAccess;
use Osiset\ShopifyApp\Contracts\ShopModel as IShopModel;

class ExpressService extends ShopifyService
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * @throws Exception
     */
    public function draftOrder(array $items, CreatePaymentDto $dto, Authenticatable $store): array
    {
        $input = [
            'lineItems' => $items,
            'useCustomerDefaultAddress' => false,
            'email' => $dto->customer->email,
            'phone' => $dto->customer->phone_number,
            'billingAddress' => [
                'address1' => $dto->billingAddress->address_line1 ?? '',
                'address2' => $dto->billingAddress->address_line2 ?? '',
                'city' => $dto->billingAddress->city ?? '',
                'province' => $dto->billingAddress->state_province ?? '',
                'country' => $dto->billingAddress->country ?? '',
                'zip' => $dto->billingAddress->postal_code ?? '',
            ],
        ];

        $result = $this->byStore($store)->api()->graph(
            'mutation draftOrderCreate($input: DraftOrderInput!) {
            draftOrderCreate(input: $input) {
                userErrors { field message }
                draftOrder { id invoiceUrl }
            }
        }',
            ['input' => $input]
        );


        if ($result['errors']) {
            throw new Exception($result['errors'][0]['message']);
        }

        if(!empty($result['body']->container['data']['draftOrderCreate']['userErrors'])){
            throw new Exception($result['body']->container['data']['draftOrderCreate']['userErrors'][0]['message']);
        }

        if(empty($result['body']->container['data']['draftOrderCreate']['draftOrder'])){
            throw new Exception('Order not created, please try again later.');
        }

        return $result['body']->container['data']['draftOrderCreate']['draftOrder'];
    }


    /**
     * @throws Exception
     */
    public function success(Payment $payment): string
    {
        $result = $this->byPayment($payment)->api()->graph(
            'mutation draftOrderComplete($id: ID!) {
            draftOrderComplete(id: $id) {
                userErrors { field message }
                draftOrder { id }
            }
        }',
            ['id' => $payment->payment_id]
        );

        if ($result['errors']) {
            throw new Exception($result['errors'][0]['message']);
        }

        if (empty($result['body']->container['data']['draftOrderComplete']['draftOrder'])) {
            throw new Exception('Order not received, please back to shop and try again.');
        }

        $draftOrder = $result['body']->container['data']['draftOrderComplete']['draftOrder'];

        if (empty($draftOrder['order']['statusPageUrl'])) {
            throw new Exception('Success URL not received, please back to shop and try again.');
        }

        return $draftOrder['order']['statusPageUrl'];
    }

    /**
     * @throws Exception
     */
    public function failed(Payment $payment): void
    {
        $this->byPayment($payment)->api()->graph(
            'mutation draftOrderDelete($id: ID!) {
            draftOrderDelete(input: {id: $id}) {
                deletedId
                userErrors { field message }
            }
        }',
            ['id' => $payment->payment_id]
        );
    }
}
