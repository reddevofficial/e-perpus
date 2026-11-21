<?php

namespace App\Http\Controllers\Scanner;

use App\Exceptions\AttendanceDatabaseUnavailableException;
use App\Exceptions\BorrowingNotAllowedException;
use App\Exceptions\DuplicateBorrowingRequestException;
use App\Exceptions\StudentInactiveException;
use App\Exceptions\StudentNotFoundException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Scanner\PairScannerRequest;
use App\Http\Requests\Scanner\ScanRequest;
use App\Models\BorrowingRequest;
use App\Models\ScannerDevice;
use App\Services\ActivityLogger;
use App\Services\Borrowing\BorrowingRequestService;
use App\Services\Settings\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

/**
 * Tablet scanner endpoints.
 *
 * The browser only ever sends the UUID encoded in the QR code. Names,
 * numbers, classes and stock levels are never accepted from the client.
 */
class ScannerController extends Controller
{
    public function __construct(
        private readonly BorrowingRequestService $requests,
        private readonly SettingsService $settings,
        private readonly ActivityLogger $logger,
    ) {}

    public function index(Request $request): View
    {
        $device = $request->attributes->get('scanner_device')
            ?? (($id = $request->session()->get('scanner_device_id')) ? ScannerDevice::active()->find($id) : null);

        return view('scanner.index', [
            'device' => $device,
            'library' => [
                'name' => $this->settings->get('library.name', config('library.name')),
                'school' => $this->settings->get('library.school', config('library.school')),
                'tagline' => $this->settings->get('library.tagline', config('library.tagline')),
            ],
            'autoResetSeconds' => max(3, $this->settings->getInt('scanner.auto_reset_seconds', 6)),
            'duplicateWindowMs' => max(1, $this->settings->getInt('scanner.duplicate_window_seconds', 10)) * 1000,
        ]);
    }

    public function pair(PairScannerRequest $request): RedirectResponse
    {
        $code = strtoupper(trim($request->validated('code')));
        $device = ScannerDevice::query()->active()->where('code', $code)->first();

        if (! $device || ! $device->verifyPairingCode($request->validated('pin'))) {
            $this->logger->log(
                action: 'scanner.pairing_failed',
                description: "Failed scanner pairing attempt for device code {$code}.",
                properties: ['ip' => $request->ip()],
            );

            return back()
                ->withInput($request->only('code'))
                ->withErrors(['code' => 'The device code or pairing PIN is incorrect.']);
        }

        $request->session()->regenerate();
        $request->session()->put('scanner_device_id', $device->getKey());
        $device->markSeen($request->ip());

        $this->logger->log(
            action: 'scanner.paired',
            description: "Scanner device {$device->code} paired at {$request->ip()}.",
            subject: $device,
        );

        return redirect()->route('scanner.index');
    }

    public function unpair(Request $request): RedirectResponse
    {
        $device = $request->attributes->get('scanner_device');

        if ($device) {
            $this->logger->log(
                action: 'scanner.unpaired',
                description: "Scanner device {$device->code} unpaired.",
                subject: $device,
            );
        }

        $request->session()->forget('scanner_device_id');

        return redirect()->route('scanner.index');
    }

    public function scan(ScanRequest $request): JsonResponse
    {
        /** @var ScannerDevice $device */
        $device = $request->attributes->get('scanner_device');
        $uuid = strtolower(trim($request->validated('uuid')));

        // Repeated QR reads from the same camera frame must not create a
        // second request. Cache::add is atomic.
        $dedupeKey = "scanner:dedupe:{$device->getKey()}:{$uuid}";
        $window = max(1, $this->settings->getInt('scanner.duplicate_window_seconds', 10));

        if (! Cache::add($dedupeKey, true, now()->addSeconds($window))) {
            return response()->json([
                'status' => 'duplicate',
                'message' => 'This card was just scanned. Please wait a moment.',
            ], 409);
        }

        try {
            $requestModel = $this->requests->createFromScan($uuid, $device, $request->ip());

            $device->markSeen($request->ip());

            return response()->json([
                'status' => 'success',
                'message' => 'Borrowing request created. Please proceed to the library desk.',
                'request' => $this->requestPayload($requestModel),
            ], 201);
        } catch (DuplicateBorrowingRequestException $e) {
            return response()->json([
                'status' => 'duplicate',
                'message' => 'This student already has a pending borrowing request.',
                'request' => $this->requestPayload($e->existingRequest),
            ], 409);
        } catch (StudentNotFoundException $e) {
            Cache::forget($dedupeKey);

            return response()->json([
                'status' => 'invalid',
                'message' => 'Student card not recognized. Please see the library staff.',
            ], 404);
        } catch (StudentInactiveException $e) {
            Cache::forget($dedupeKey);

            return response()->json([
                'status' => 'inactive',
                'message' => 'This student is not active and cannot borrow books.',
            ], 403);
        } catch (BorrowingNotAllowedException $e) {
            Cache::forget($dedupeKey);

            return response()->json([
                'status' => 'blocked',
                'message' => $e->getMessage(),
            ], 422);
        } catch (AttendanceDatabaseUnavailableException $e) {
            Cache::forget($dedupeKey);

            Log::error('Scanner could not verify student: attendance database unavailable.');

            return response()->json([
                'status' => 'unavailable',
                'message' => 'Student verification is temporarily unavailable. Please contact library staff.',
            ], 503);
        } catch (Throwable $e) {
            Cache::forget($dedupeKey);
            report($e);

            return response()->json([
                'status' => 'error',
                'message' => 'The scan could not be processed. Please try again.',
            ], 500);
        }
    }

    private function requestPayload(BorrowingRequest $request): array
    {
        return [
            'number' => $request->request_number,
            'student' => [
                'name' => $request->student_name_snapshot,
                'number' => $request->student_number_snapshot,
                'class' => $request->student_class_snapshot,
            ],
            'requested_at' => $request->requested_at?->toIso8601String(),
            'status' => $request->status->value,
        ];
    }
}
