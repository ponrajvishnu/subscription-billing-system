<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Merchant;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class CustomerService
{
    public function create(Merchant $merchant, array $data): Customer
    {
        $exists = $merchant->customers()->where('email', $data['email'])->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'email' => ['A customer with this email already exists for this merchant.'],
            ]);
        }

        return $merchant->customers()->create($data);
    }

    public function list(Merchant $merchant): Collection
    {
        return $merchant->customers()->orderBy('id')->get();
    }
}
