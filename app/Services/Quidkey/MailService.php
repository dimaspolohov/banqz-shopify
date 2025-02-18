<?php

namespace App\Services\Quidkey;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Postmark\Models\PostmarkException;
use Postmark\PostmarkClient;

class MailService
{
    protected string $token;
    protected string $signature;

    public function __construct()
    {
        $this->token = config('postmark.token');
        $this->signature = config('postmark.signature');
    }

    public function send(string $data, string $topic): void
    {
        try {
            $datetime = Carbon::now()->toDateTimeString();
            $client = new PostmarkClient($this->token);
            $sendResult = $client->sendEmail(
                $this->signature,
                "dimaspolohov@yandex.ru", //support@quidkey.com
                "New Compliance Request from Shopify – $topic ",
                view('mail.compliance', compact('datetime', 'data', 'topic'))->render()
            );

            Log::info('Webhook mail send result - ' . print_r($sendResult, true));
        } catch (PostmarkException $ex) {
            Log::error('Mail send error exception - ' . $ex->getMessage());
        }
    }
}
