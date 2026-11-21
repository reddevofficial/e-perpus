<?php

namespace App\Http\Middleware;

use App\Models\ScannerDevice;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Scanner device authorization.
 *
 * Tablets are not user accounts. A tablet is paired once with a device code
 * and PIN, and the resulting device id lives in the server side session.
 * Every scan request must resolve to an active device.
 */
class EnsureScannerDevice
{
    public function handle(Request $request, Closure $next): Response
    {
        $deviceId = $request->session()->get('scanner_device_id');

        $device = $deviceId
            ? ScannerDevice::query()->active()->find($deviceId)
            : null;

        if (! $device) {
            $request->session()->forget('scanner_device_id');

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'unauthorized',
                    'message' => 'This scanner is not paired. Pair the tablet first.',
                ], 419);
            }

            return redirect()
                ->route('scanner.index')
                ->with('status', 'This scanner is not paired. Enter the device code and PIN.');
        }

        $request->attributes->set('scanner_device', $device);

        return $next($request);
    }
}
