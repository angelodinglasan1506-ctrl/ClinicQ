<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\QueueRecord;
use App\Models\User;

class ConsultationRecordPolicy
{
    public function create(User $user, QueueRecord $queueRecord): bool
    {
        return ($user->hasPermission(Permission::RecordNursingAssessments)
                || $user->hasPermission(Permission::RecordConsultations))
            && $queueRecord->queue_date->isToday()
            && $queueRecord->status === 'in_consultation';
    }
}
