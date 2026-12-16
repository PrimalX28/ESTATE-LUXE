<?php

namespace App\Contracts;

use App\Models\Inquiry;
use App\Models\InquiryMessage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface InquiryInterface extends BaseInterface
{
    public function getPaginatedInquiriesByRole(
        string $role,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator;

    public function findByIdForRole(int $id, string $role): ?Inquiry;

    public function createForCustomer(
        int $propertyId,
        int $propertyListingId,
        int $customerId,
        ?string $subject,
        string $message
    ): Inquiry;

    /**
     * @return Collection<int, mixed>
     */
    public function getAvailableAgents(): Collection;

    /**
     * @return array<string, int>
     */
    public function getManagementStatisticsByRole(string $role): array;

    public function assignAgent(int $inquiryId, int $agentId): Inquiry;

    public function unassignAgent(int $inquiryId): Inquiry;

    public function updateStatus(
        int $inquiryId,
        string $status,
        ?string $reason = null
    ): Inquiry;

    public function confirmAgreementAsCustomer(
        int $inquiryId,
        int $customerId,
        string $agreedAmount,
        string $agreedCurrency
    ): Inquiry;

    public function confirmAgreementAsAgent(
        int $inquiryId,
        int $agentId,
        int $assignmentId,
        string $agreedAmount,
        string $agreedCurrency
    ): Inquiry;

    /**
     * @return Collection<int, InquiryMessage>
     */
    public function getMessages(int $inquiryId): Collection;

    public function sendMessage(int $inquiryId, string $message): InquiryMessage;
}
