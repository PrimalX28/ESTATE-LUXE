<?php

namespace App\Contracts;

use App\Models\Property;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface PropertyInterface extends BaseInterface
{
    public function getPaginatedProperties(array $filters = []): LengthAwarePaginator;

    public function getBySlug(string $slug): ?Property;

    public function getByPropertyCode(string $propertyCode): ?Property;

    public function getApprovedProperties(): LengthAwarePaginator;
}
