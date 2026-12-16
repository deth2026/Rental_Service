<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Shop;
use App\Models\Booking;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    private function resolveUniqueTransactionId(string $transactionId, ?int $currentPaymentId = null): string
    {
        $normalized = trim($transactionId);
        if ($normalized === '') {
            $normalized = 'TXN' . strtoupper(substr(bin2hex(random_bytes(6)), 0, 12));
        }

        $candidate = $normalized;
        $suffix = 1;

        while (true) {
            $existing = Payment::where('transaction_id', $candidate)->first();

            if (!$existing || ($currentPaymentId !== null && (int) $existing->id === $currentPaymentId)) {
                return $candidate;
            }

            $candidate = sprintf('%s-%02d', $normalized, $suffix);
            $suffix++;
        }
    }

    private function isAdmin($user): bool
    {
        $role = strtolower((string) ($user->role ?? $user->user_type ?? ''));
        return $role === 'admin';
    }

    private function ownedShopIds($user)
    {
        if (!$user) {
            return collect();
        }

        return Shop::where('owner_id', $user->id)->pluck('id');
    }

    private function userCanAccessPayment($user, Payment $payment): bool
    {
        if (!$user) {
            return false;
        }

        if ($this->isAdmin($user)) {
            return true;
        }

        $shopIds = $this->ownedShopIds($user);
        if ($shopIds->isEmpty()) {
            return false;
        }

        $payment->loadMissing(['booking.vehicle']);

        $bookingShopId = $payment->booking?->shop_id;
        $vehicleShopId = $payment->booking?->vehicle?->shop_id;

        return $shopIds->contains($bookingShopId) || $shopIds->contains($vehicleShopId);
    }

    private function formatShopPayment(Payment $payment): array
    {
        $payment->loadMissing(['booking.user', 'booking.shop', 'booking.vehicle.shop']);

        $booking = $payment->booking;
        
        // If booking doesn't exist, create a minimal response with available data
        if (!$booking) {
            return [
                'id' => (int) $payment->id,
                'payment_id' => (int) $payment->id,
                'booking_id' => $payment->booking_id,
                'shop_id' => null,
                'transaction_id' => $payment->transaction_id,
                'amount' => (float) ($payment->amount ?? 0),
                'total_price' => (float) ($payment->amount ?? 0),
                'payment_method' => $payment->payment_method,
                'raw_status' => $payment->payment_status ?? 'pending',
                'booking_status' => 'pending',
                'payment_status' => $payment->payment_status ?? 'pending',
                'status' => $payment->payment_status ?? 'pending',
                'paid_at' => $payment->paid_at,
                'created_at' => $payment->created_at,
                'vehicle_id' => null,
                'user_id' => null,
                'booking' => null,
            ];
        }

        $vehicle = $booking->vehicle;
        $customer = $booking->user;
        $status = $payment->payment_status ?? $booking->status ?? 'pending';
        $vehicleName = trim(implode(' ', array_filter([
            $vehicle?->brand,
            $vehicle?->model,
        ])));

        if ($vehicleName === '') {
            $vehicleName = $vehicle?->name ?? $vehicle?->title ?? 'Unknown Vehicle';
        }

        $shopId = $booking?->shop_id ?? $vehicle?->shop_id;

        return [
            'id' => (int) $payment->id,
            'payment_id' => (int) $payment->id,
            'booking_id' => $payment->booking_id,
            'shop_id' => $shopId,
            'transaction_id' => $payment->transaction_id,
            'amount' => (float) ($payment->amount ?? 0),
            'total_price' => (float) ($payment->amount ?? 0),
            'payment_method' => $payment->payment_method,
            'raw_status' => $status,
            'booking_status' => $booking?->status ?? 'pending',
            'payment_status' => $status,
            'status' => $status,
            'paid_at' => $payment->paid_at,
            'created_at' => $payment->created_at,
            'vehicle_id' => $booking?->vehicle_id,
            'user_id' => $booking?->user_id,
            'booking' => $booking ? [
                'id' => (int) $booking->id,
                'shop_id' => $shopId,
                'status' => $booking->status ?? 'pending',
                'total_price' => (float) ($booking->total_price ?? 0),
                'user' => [
                    'name' => $customer?->name ?? 'Unknown User',
                    'email' => $customer?->email ?? '',
                ],
                'vehicle' => [
                    'id' => $vehicle?->id,
                    'shop_id' => $vehicle?->shop_id,
                    'title' => $vehicleName,
                    'name' => $vehicleName,
                    'brand' => $vehicle?->brand ?? '',
                    'model' => $vehicle?->model ?? '',
                    'type' => $vehicle?->type ?? '',
                ],
            ] : null,
        ];
    }

    public function index(Request $request)
    {
        // Admin only: everyone else uses /shop-payments or their bookings.
        if (!$this->isAdmin($request->user())) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        return response()->json(Payment::paginate(15));
    }

    public function shopPayments(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json([]);
        }

        $query = Payment::query()->with(['booking.user', 'booking.shop', 'booking.vehicle.shop']);

        if (!$this->isAdmin($user)) {
            $shopIds = $this->ownedShopIds($user);

            if ($shopIds->isEmpty()) {
                \Log::warning('PaymentController.shopPayments: No shops found for user', ['user_id' => $user->id]);
                return response()->json([]);
            } else {
                // Filter payments by booking shop_id or vehicle shop_id
                $query->whereHas('booking', function ($bookingQuery) use ($shopIds) {
                    $bookingQuery->whereIn('shop_id', $shopIds)
                        ->orWhereHas('vehicle', function ($vehicleQuery) use ($shopIds) {
                            $vehicleQuery->whereIn('shop_id', $shopIds);
                        });
                });
            }
        }

        $payload = $query
            ->orderByDesc('paid_at')
            ->orderByDesc('created_at')
            ->get()
            ->map(function (Payment $payment) {
                return $this->formatShopPayment($payment);
            })
            ->values();

        return response()->json($payload);
    }

    public function store(Request $request)
    {
        $payload = $request->validate([
            'booking_id' => 'required|integer|exists:bookings,id',
            'transaction_id' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0',
            'payment_method' => 'required|string|max:50',
            'payment_status' => 'nullable|string|in:pending,paid,failed',
            'paid_at' => 'nullable|date',
        ]);

        // Only the booking's customer, its shop owner or an admin may record a payment.
        $user = $request->user();
        $booking = Booking::with('vehicle')->find($payload['booking_id']);
        $isCustomer = $booking && (int) $booking->user_id === (int) $user->id;
        $shopIds = $this->ownedShopIds($user);
        $isShopOwner = $booking && ($shopIds->contains($booking->shop_id) || $shopIds->contains($booking->vehicle?->shop_id));
        if (!$this->isAdmin($user) && !$isCustomer && !$isShopOwner) {
            return response()->json(['message' => 'Unauthorized to pay for this booking.'], 403);
        }

        // A customer's own submission is "pending" until the shop confirms the money arrived.
        if (!$this->isAdmin($user) && !$isShopOwner) {
            $payload['payment_status'] = 'pending';
            $payload['paid_at'] = null;
        }

        $existingPayment = Payment::where('booking_id', $payload['booking_id'])->first();
        $payload['transaction_id'] = $this->resolveUniqueTransactionId(
            $payload['transaction_id'],
            $existingPayment?->id
        );

        $previouslyPaid = $existingPayment && strtolower((string) ($existingPayment->payment_status ?? '')) === 'paid';
        if ($existingPayment) {
            $existingPayment->update($payload);
            $record = $existingPayment->fresh();
        } else {
            $record = Payment::create($payload);
        }

        $nowPaid = strtolower((string) ($record->payment_status ?? '')) === 'paid';
        if ($nowPaid && !$previouslyPaid) {
            NotificationService::paymentReceived($record);
        }

        if ($record->booking_id && $nowPaid) {
            Booking::where('id', $record->booking_id)->update(['payment_status' => 'paid']);
        }

        return response()->json($record, 201);
    }

    public function show(Request $request, Payment $payment)
    {
        if (!$this->userCanAccessPayment($request->user(), $payment)) {
            return response()->json([
                'message' => 'Unauthorized to access this payment.',
            ], 403);
        }

        return response()->json($payment->load(['booking.user', 'booking.shop', 'booking.vehicle']));
    }

    public function update(Request $request, Payment $payment)
    {
        if (!$this->userCanAccessPayment($request->user(), $payment)) {
            return response()->json([
                'message' => 'Unauthorized to update this payment.',
            ], 403);
        }

        $payload = $request->validate([
            'transaction_id' => 'sometimes|string|max:255',
            'amount' => 'sometimes|numeric|min:0',
            'payment_method' => 'sometimes|string|max:50',
            'payment_status' => 'nullable|string|in:pending,paid,failed',
            'paid_at' => 'nullable|date',
        ]);

        if (array_key_exists('transaction_id', $payload)) {
            $payload['transaction_id'] = $this->resolveUniqueTransactionId(
                $payload['transaction_id'],
                $payment->id
            );
        }

        $previouslyPaid = strtolower((string) ($payment->payment_status ?? '')) === 'paid';
        $payment->update($payload);
        $nowPaid = strtolower((string) ($payment->payment_status ?? '')) === 'paid';
        if ($nowPaid && !$previouslyPaid) {
            NotificationService::paymentReceived($payment->fresh());
        }

        if ($payment->booking_id && $nowPaid) {
            Booking::where('id', $payment->booking_id)->update(['payment_status' => 'paid']);
        }

        return response()->json($payment->fresh());
    }

    public function destroy(Request $request, Payment $payment)
    {
        if (!$this->userCanAccessPayment($request->user(), $payment)) {
            return response()->json([
                'message' => 'Unauthorized to delete this payment.',
            ], 403);
        }

        $payment->delete();

        return response()->json(['message' => 'Payment deleted successfully']);
    }
}
