<?php

namespace App\Http\Requests;

use App\Models\Appointment;
use App\Models\Inquiry;
use App\Models\Role;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAppointmentRequest extends FormRequest
{
    private const ELIGIBLE_INQUIRY_STATUSES = ['new', 'assigned', 'contacted'];

    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        $activeRole = $this->attributes->get('activeRole');
        if (! $activeRole instanceof Role) {
            $activeRole = AdminDashboardAccess::activeRole($user);
        }

        return $activeRole?->name === 'Admin'
            && $user->can('viewAny', Appointment::class);
    }

    public function rules(): array
    {
        return [
            'inquiry_id' => [
                'required',
                'integer',
                Rule::exists('inquiries', 'id')
                    ->where(fn ($query) => $query->whereIn('status', self::ELIGIBLE_INQUIRY_STATUSES)),
            ],
            'agent_id' => [
                Rule::requiredIf(fn (): bool => ! $this->hasEligibleCurrentAgent()),
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('is_active', true),
            ],
            'appointment_type' => [
                'required',
                'string',
                Rule::in(['property_viewing', 'consultation', 'follow_up', 'other']),
            ],
            'scheduled_at' => [
                'required',
                'date_format:Y-m-d\TH:i',
                'after:now',
            ],
            'duration_minutes' => [
                'required',
                'integer',
                'min:1',
                'max:2147483647',
            ],
            'location' => [
                'nullable',
                'string',
                'max:255',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('agent_id') || ! $this->filled('agent_id')) {
                    return;
                }

                $agentId = filter_var($this->input('agent_id'), FILTER_VALIDATE_INT);
                if ($agentId === false) {
                    return;
                }

                $hasAgentRole = User::query()
                    ->whereKey($agentId)
                    ->whereHas('roles', static function ($roles): void {
                        $roles
                            ->where('name', 'Agent')
                            ->where('guard_name', 'web');
                    })
                    ->exists();

                if (! $hasAgentRole) {
                    $validator->errors()->add('agent_id', 'The selected user must have the Agent role.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'inquiry_id.exists' => 'Select an inquiry that is new, assigned, or contacted.',
            'agent_id.required' => 'Select an active Agent, or choose an inquiry with an active current Agent.',
            'agent_id.exists' => 'The selected Agent must be active.',
            'scheduled_at.after' => 'The appointment must be scheduled for a future date and time.',
        ];
    }

    private function hasEligibleCurrentAgent(): bool
    {
        $inquiryId = filter_var($this->input('inquiry_id'), FILTER_VALIDATE_INT);
        if ($inquiryId === false || $inquiryId < 1) {
            return false;
        }

        return Inquiry::query()
            ->whereKey($inquiryId)
            ->whereIn('status', self::ELIGIBLE_INQUIRY_STATUSES)
            ->whereHas('currentAssignment.agent', static function ($agents): void {
                $agents
                    ->where('is_active', true)
                    ->whereHas('roles', static function ($roles): void {
                        $roles
                            ->where('name', 'Agent')
                            ->where('guard_name', 'web');
                    });
            })
            ->exists();
    }
}
