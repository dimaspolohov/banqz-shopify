<?php

namespace App\Http\Controllers;

use App\Http\Requests\ShopUpdateRequest;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Auth;

class ShopifyController extends Controller
{
    private Authenticatable $store;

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

    public function payment(Request $request)
    {
    }

    public function refund(Request $request)
    {
    }
}
