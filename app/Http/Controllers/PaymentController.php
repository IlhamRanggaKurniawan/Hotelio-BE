<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Payment;
use DB;
use Illuminate\Http\Request;
use Log;

class PaymentController extends Controller
{
    public function handleWebhook(Request $request)
    {

        $orderId = $request->input('order_id');
        $statusCode = $request->input('status_code');
        $transactionStatus = $request->input('transaction_status');
        $paymentType = $request->input('payment_type');
        $grossAmount = $request->input('gross_amount');
        $signatureKey = $request->input('signature_key');

        $serverKey = config('midtrans.server_key');
        $expectedSignature = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        if ($signatureKey !== $expectedSignature) {
            Log::warning('Webhook: signature tidak valid', [
                'order_id' => $orderId,
                'signature' => $signatureKey,
            ]);

            return response()->json(['message' => 'ok'], 200);
        }

        $booking = Booking::where('booking_code', $orderId)->with('room')->first();

        if (! $booking) {
            Log::error('Webhook: booking tidak ditemukan', ['order_id' => $orderId]);

            return response()->json(['message' => 'ok'], 200);
        }

        if ($booking->status !== 'pending') {
            return response()->json(['message' => 'ok'], 200);
        }

        if (in_array($transactionStatus, ['settlement', 'capture'])) {
            DB::transaction(function () use ($booking, $paymentType, $grossAmount) {
                Payment::create([
                    'booking_id' => $booking->id,
                    'amount' => $grossAmount,
                    'method' => $paymentType,
                ]);

                $booking->status = 'confirmed';
                $booking->save();
            });
        } elseif (in_array($transactionStatus, ['cancel', 'deny', 'expire'])) {
            DB::transaction(function () use ($booking) {
                $booking->status = 'cancelled';
                $booking->save();

                $booking->room->increment('available_rooms');
            });
        }

        return response()->json(['message' => 'ok'], 200);
    }

    public function findByBookingId(Request $request, $bookingId)
    {
        $booking = Booking::findOrFail($bookingId);

        if ($request->user()->role !== 'admin' && $booking->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Akses ditolak'], 403);
        }

        $payment = Payment::where('booking_id', $bookingId)->firstOrFail();

        return response()->json($payment);
    }
}
