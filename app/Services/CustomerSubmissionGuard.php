<?php

namespace App\Services;

use App\Enums\RequestStatus;
use App\Models\ServiceRequest;
use App\Support\MobileNumber;

class CustomerSubmissionGuard
{
    public function openRequestForMobile(string $mobile): ?ServiceRequest
    {
        $mobile = MobileNumber::normalize($mobile);

        if ($mobile === null) {
            return null;
        }

        return ServiceRequest::query()
            ->whereHas('customer', fn ($query) => $query->where('mobile', $mobile))
            ->whereIn('status', [
                RequestStatus::PendingAssignment->value,
                RequestStatus::AwaitingUnitClaim->value,
            ])
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->first();
    }
}
