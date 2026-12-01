<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use App\Models\Order;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendOrderConfirmation implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    // One initial attempt + three retries.
    public int $tries = 4;

    public array $backoff = [10, 30, 60];

    public function __construct(
        public Order $order
    ) {}

    public function handle(): void
    {
        $this->order->loadMissing(['user', 'items']);

        Mail::raw(
            "Hello {$this->order->user->name},\n\n"
            . "Your order #{$this->order->id} has been placed successfully.\n"
            . "Order total: {$this->order->total}\n"
            . "Status: {$this->order->status->value}\n\n"
            . "Thank you for shopping with us!",
            function ($message) {
                $message->to($this->order->user->email)
                    ->subject("Order Confirmation #{$this->order->id}");
            }
        );
    }
}

