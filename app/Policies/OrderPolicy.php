<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function create(User $user): bool
    {
        return $user->role === UserRole::CUSTOMER;
    }

    public function view(User $user, Order $order): bool
    {
        return $user->role === UserRole::ADMIN
            || $user->id === $order->user_id;
    }
}
