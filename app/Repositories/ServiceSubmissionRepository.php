<?php

namespace App\Repositories;

use App\Enums\ServiceSubmissionStatus;
use App\Enums\ServiceSubmissionType;
use App\Models\ServiceSubmission;
use Illuminate\Support\Collection;

class ServiceSubmissionRepository
{
    public function create(string $serviceTitle, string $description, int $price, ServiceSubmissionStatus $status, ServiceSubmissionType $type, int $categoryId, int $userId, ?int $serviceId = null): ServiceSubmission
    {
        return ServiceSubmission::create([
            'description' => $description,
            'service_title' => $serviceTitle,
            'price' => $price,
            'status' => $status,
            'type' => $type,
            'category_id' => $categoryId,
            'user_id' => $userId,
            'service_id' => $serviceId,
        ]);
    }

    public function updateTitle(ServiceSubmission $serviceSubmission, string $submissionTitle): ServiceSubmission
    {
        $serviceSubmission->update([
            'submission_title' => $submissionTitle,
        ]);

        return $serviceSubmission;
    }

    public function markAsApproved(ServiceSubmission $serviceSubmission, ServiceSubmissionStatus $status, int $serviceId): ServiceSubmission
    {
        $serviceSubmission->update([
            'service_id' => $serviceId,
            'status' => $status,
        ]);

        return $serviceSubmission;
    }

    public function markAsDenied(ServiceSubmission $serviceSubmission, ServiceSubmissionStatus $status, string $rejectionReason): ServiceSubmission
    {
        $serviceSubmission->update([
            'status' => $status,
            'rejection_reason' => $rejectionReason,
        ]);

        return $serviceSubmission;
    }

    public function getByIdForUpdate(int $id): ?ServiceSubmission
    {
        return ServiceSubmission::query()->lockForUpdate()->find($id);
    }

    public function getById(int $id): ?ServiceSubmission
    {
        return ServiceSubmission::query()->find($id);
    }

    /**
     * @param  array{
     *     service_title?: string,
     *     description?: string,
     *     price?: int,
     *     category_id?: int,
     * }  $data
     */
    public function update(ServiceSubmission $submission, array $data): ServiceSubmission
    {
        $submission->update($data);

        return $submission;
    }

    public function delete(ServiceSubmission $submission): bool
    {
        return $submission->delete();
    }

    public function versionIncrement(int $id): int
    {
        return ServiceSubmission::query()->where('id', $id)->increment('version');
    }

    /**
     * @return Collection<int, ServiceSubmission>
     */
    public function getAll(int $userId): Collection
    {
        return ServiceSubmission::query()->where('user_id', $userId)->get();
    }
}
