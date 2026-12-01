<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Jobs\SendOrderConfirmation;

class OrderService
{
    public function placeOrder(User $user, array $items): Order
    {
        return DB::transaction(function () use ($user, $items) {

            // Get product IDs in a consistent order to reduce deadlock risk.
            $productIds = collect($items)
                ->pluck('product_id')
                ->sort()
                ->values();

            // Lock all requested product rows until the transaction finishes.
            $products = Product::whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // Check that every product exists and is active.
            foreach ($items as $item) {
                $product = $products->get($item['product_id']);

                if (!$product || !$product->status) {
                    throw ValidationException::withMessages([
                        'products' => [
                            "Product ID {$item['product_id']} is unavailable."
                        ],
                    ]);
                }

                // Check stock while holding the row lock.
                if ($product->stock_quantity < $item['quantity']) {
                    throw ValidationException::withMessages([
                        'products' => [
                            "Insufficient stock for product: {$product->name}."
                        ],
                    ]);
                }
            }

            $order = Order::create([
                'user_id' => $user->id,
                'total' => '0.00',
                'status' => OrderStatus::PENDING,
            ]);

            $totalCents = 0;

            foreach ($items as $item) {
                $product = $products->get($item['product_id']);
                $quantity = (int) $item['quantity'];

                // Work in integer cents to avoid floating-point money calculations.
                $unitPriceCents = (int) round(
                    (float) $product->price * 100
                );

                $lineTotalCents = $unitPriceCents * $quantity;

                $totalCents += $lineTotalCents;

                // Reduce stock while still inside the transaction.
                $product->stock_quantity -= $quantity;
                $product->save();

                // Save historical product details and price.
                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity' => $quantity,
                    'unit_price' => $product->price,
                    'line_total' => $this->formatMoney($lineTotalCents),
                ]);
            }

            $order->total = $this->formatMoney($totalCents);
            $order->save();

            $order->load('items');

            // Execute the queued job only after the transaction commits.
            SendOrderConfirmation::dispatch($order)->afterCommit();

            return $order;
        });
    }

    private function formatMoney(int $cents): string
    {
        return intdiv($cents, 100)
            . '.'
            . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    public function listFor(User $user)
    {
        return $user->orders()
            ->with('items')
            ->latest()
            ->paginate(10);
    }
}
