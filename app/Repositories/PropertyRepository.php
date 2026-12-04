<?php

namespace App\Repositories;

use App\Contracts\PropertyInterface;
use App\Models\Property;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

class PropertyRepository extends BaseRepository implements PropertyInterface
{
    public function __construct()
    {
        parent::__construct('Property');
    }

    public function getPaginatedProperties(array $filters = []): LengthAwarePaginator
    {
        $query = $this->model->newQuery();
        $this->applyDefaultSelects($query);

        if (!empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (!empty($filters['approval_status'])) {
            $query->where('approval_status', $filters['approval_status']);
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];

            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('property_code', 'like', "%{$search}%");
            });
        }

        return $query->latest()->paginate(10);
    }

    public function getBySlug(string $slug): ?Property
    {
        $query = $this->model->newQuery();
        $this->applyDefaultSelects($query);

        return $query->where('slug', $slug)->first();
    }

    public function getByPropertyCode(string $propertyCode): ?Property
    {
        $query = $this->model->newQuery();
        $this->applyDefaultSelects($query);

        return $query->where('property_code', $propertyCode)->first();
    }

    public function getApprovedProperties(): LengthAwarePaginator
    {
        $query = $this->model->newQuery();
        $this->applyDefaultSelects($query);

        return $query->where('approval_status', 'approved')
            ->latest()
            ->paginate(10);
    }

    
    public function allByRole(string $role)
    {
        $query = $this->model->newQuery();
        $this->applyDefaultSelects($query);

        // Load the currently assigned agent.
        $query->with([
            'assignments' => function ($assignmentQuery) {
                $assignmentQuery
                    ->whereNull('unassigned_at')
                    ->with('agent:id,name');
            },
        ]);

        if ($role === 'Agent') {
            $agentId = Auth::id();

            $query->where(function ($q) use ($agentId) {
                $q->where('created_by', $agentId)
                    ->orWhereHas('assignments', function ($assignmentQuery) use ($agentId) {
                        $assignmentQuery
                            ->where('agent_id', $agentId)
                            ->whereNull('unassigned_at');
                    });
            });
        }

        return $query->latest()->paginate(10);
    }

}
