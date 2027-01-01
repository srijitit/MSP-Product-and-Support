<?php

namespace App\Http\Controllers;

use App\Models\QrCodeAsset;
use App\Models\StoreSetting;
use App\Services\QrCodeUrlBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class QrCodeController extends Controller
{
    public function index(): View
    {
        return view('admin.qr-codes.index', [
            'brandSettings' => StoreSetting::current(),
            'customerUrl' => config('qr.customer_url'),
            'qrCodeAssets' => QrCodeAsset::query()->latest()->get(),
        ]);
    }

    public function store(Request $request, QrCodeUrlBuilder $urlBuilder): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'customer_url' => ['required', 'string', 'max:2048', 'url:http,https'],
            'source' => ['nullable', 'string', 'max:60', 'regex:/^[a-zA-Z0-9][a-zA-Z0-9_-]*$/'],
            'utm_source' => ['nullable', 'string', 'max:100'],
            'utm_medium' => ['nullable', 'string', 'max:100'],
            'utm_campaign' => ['nullable', 'string', 'max:100'],
        ]);
        $urlParts = parse_url($validated['customer_url']);

        if (isset($urlParts['user']) || isset($urlParts['pass'])) {
            throw ValidationException::withMessages([
                'customer_url' => 'The customer URL must not contain login credentials.',
            ]);
        }

        QrCodeAsset::query()->create([
            ...$validated,
            'destination_url' => $urlBuilder->build($validated['customer_url'], $validated),
        ]);

        return redirect()->route('admin.qr-codes')->with('success', 'QR asset saved.');
    }

    public function destroy(QrCodeAsset $qrCodeAsset): RedirectResponse
    {
        $qrCodeAsset->delete();

        return redirect()->route('admin.qr-codes')->with('success', 'QR asset deleted.');
    }
}
