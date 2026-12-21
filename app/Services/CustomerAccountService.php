<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\User;

/**
 * Links website accounts to customer records.
 */
class CustomerAccountService
{
    /**
     * Finds (or creates) the customer profile for a website account.
     */
    public function customerForUser(User $user): Customer
    {
        return Customer::query()->firstOrCreate(
            ['user_id' => $user->id],
            ['type' => 'individual', 'name' => $user->name, 'email' => $user->email],
        );
    }
}
