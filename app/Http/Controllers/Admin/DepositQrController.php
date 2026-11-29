<?php

namespace App\Http\Controllers\Admin;

use App\Game\DemoQrStamper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateDepositQrRequest;
use App\Models\GameSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

/**
 * The picture shown on the wallet's "scan & pay" step. Uploads are always turned into an
 * unscannable demo image first (see DemoQrStamper).
 */
class DepositQrController extends Controller
{
    public function update(UpdateDepositQrRequest $request, DemoQrStamper $stamper): RedirectResponse
    {
        $settings = GameSetting::current();
        $previousPath = $settings->deposit_qr_path;

        $settings->update(['deposit_qr_path' => $stamper->store($request->file('qr_image'))]);

        if ($previousPath !== null) {
            Storage::disk('public')->delete($previousPath);
        }

        return back()->with('status', 'QR image saved as a demo picture. Players see it on the wallet page.');
    }

    public function destroy(): RedirectResponse
    {
        $settings = GameSetting::current();

        if ($settings->deposit_qr_path !== null) {
            Storage::disk('public')->delete($settings->deposit_qr_path);
            $settings->update(['deposit_qr_path' => null]);
        }

        return back()->with('status', 'QR image removed. Players see the built-in demo pattern again.');
    }
}
