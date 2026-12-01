<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function process(array $data): array
    {
        return DB::transaction(function () use ($data) {

            // Check whether this transaction has already been processed.
            $existingPayment = Payment::where(
                'transaction_id',
                $data['transaction_id']
            )->lockForUpdate()->first();

            if ($existingPayment) {
                return [
                    'order' => $existingPayment->order,
                    'duplicate' => true,
                ];
            }

            // Lock the order to prevent simultaneous payment updates.
            $order = Order::whereKey($data['order_id'])
                ->lockForUpdate()
                ->firstOrFail();

            // Only pending orders can be paid.
            if ($order->status !== OrderStatus::PENDING) {
                throw ValidationException::withMessages([
                    'order_id' => ['This order cannot be paid.'],
                ]);
            }

            // Verify the webhook amount against the order total.
            if (
                number_format((float) $order->total, 2, '.', '') !==
                number_format((float) $data['amount'], 2, '.', '')
            ) {
                throw ValidationException::withMessages([
                    'amount' => ['Payment amount does not match the order total.'],
                ]);
            }

            Payment::create([
                'order_id' => $order->id,
                'transaction_id' => $data['transaction_id'],
                'amount' => $data['amount'],
            ]);

            $order->status = OrderStatus::PAID;
            $order->save();

            return [
                'order' => $order->refresh(),
                'duplicate' => false,
            ];
        }, attempts: 3);
    }
}
