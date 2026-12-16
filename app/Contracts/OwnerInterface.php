<?php

namespace App\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface OwnerInterface extends BaseInterface
{
    public function getPaginatedOwners(): LengthAwarePaginator;
}
