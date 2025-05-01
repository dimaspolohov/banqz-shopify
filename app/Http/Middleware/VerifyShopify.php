<?php

namespace App\Http\Middleware;

use App\Models\User;
use Assert\AssertionFailedException;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Osiset\ShopifyApp\Exceptions\SignatureVerificationException;
use Osiset\ShopifyApp\Objects\Values\NullableSessionId;
use Osiset\ShopifyApp\Objects\Values\SessionToken;
use Osiset\ShopifyApp\Objects\Values\ShopDomain;
use Osiset\ShopifyApp\Util;
use Closure;

/**
 * Rewrite original method to fix request variable name
 */
class VerifyShopify extends \Osiset\ShopifyApp\Http\Middleware\VerifyShopify
{
    /**
     * Undocumented function.
     *
     * @param Request $request The request object.
     * @param Closure $next    The next action.
     *
     * @throws SignatureVerificationException If HMAC verification fails.
     *
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {

        // Verify the HMAC (if available)
        $hmacResult = $this->verifyHmac($request);
        if ($hmacResult === false) {
            // Invalid HMAC
            throw new SignatureVerificationException('Unable to verify signature.');
        }

        // Continue if current route is an auth or billing route
        if (Str::contains($request->getRequestUri(), ['/authenticate', '/billing'])) {
            return $next($request);
        }

        if (!Util::useNativeAppBridge()) {
            $storeResult = !$this->isApiRequest($request) && $this->checkPreviousInstallation($request);

            if ($storeResult) {
                return $next($request);
            }
        }

        $tokenSource = $this->getAccessTokenFromRequest($request);

        if ($tokenSource === null && !$this->checkPreviousInstallation($request)) {
            //Check if there is a store record in the database
            return $this->handleInvalidShop($request);
        }

        $shop = ShopDomain::fromRequest($request);
        $shop = $this->shopQuery->getByDomain($shop, [], true);

        // Override auth guard
        if (($guard = Util::getShopifyConfig('shop_auth_guard'))) {
            $this->auth->setDefaultDriver($guard);
        }

        // All is well, login the shop
        $this->auth->login($shop);

        return $next($request);
    }

    /**
     * Verify HMAC data, if present.
     *
     * @param Request $request The request object.
     *
     * @throws SignatureVerificationException
     *
     * @return bool|null
     */
    protected function verifyHmac(Request $request): ?bool
    {
        $hmac = $this->getHmacFromRequest($request);
        if ($hmac['source'] === null) {
            return false;
        }

        // We have HMAC, validate it
        $data = $this->getRequestData($request, $hmac['source']);

        return $this->apiHelper->verifyRequest($data);
    }

    /**
     * Get the token from request (if available).
     *
     * @param  Request  $request  The request object.
     *
     * @return string|null
     */
    protected function getAccessTokenFromRequest(Request $request): ?string
    {
        $token = !empty($request->get('id_token')) ? $request->get('id_token') : $request->get('token');

        if (empty($token) && !empty($request->get('session'))) {
            $token = $request->get('session');
        }
        if (Util::getShopifyConfig('turbo_enabled')) {
            if ($request->bearerToken()) {
                // Bearer tokens collect.
                // Turbo does not refresh the page, values are attached to the same header.
                $bearerTokens = Collection::make(explode(',', $request->header('Authorization', '')));
                return Str::substr(trim($bearerTokens->last()), 7);
            }

            return $token;
        }

        return $this->isApiRequest($request) ? $request->bearerToken() : $token;
    }
}
