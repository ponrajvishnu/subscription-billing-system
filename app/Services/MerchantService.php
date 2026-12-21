<?php

namespace App\Services;

use App\Models\Merchant;

class MerchantService
{
    public function create(array $data): Merchant
    {
        return Merchant::create($data);
    }

    public function find(int $id): Merchant
    {
        return Merchant::findOrFail($id);
    }
}
