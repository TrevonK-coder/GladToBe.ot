<?php

namespace App\Support;

use App\Models\VendorActivityLog;

class VendorActivity
{
    /**
     * @param array<string, mixed>|null $metadata
     */
    public static function log(
        int $vendorUserId,
        ?int $actorUserId,
        string $action,
        string $description,
        ?string $entityType = null,
        ?int $entityId = null,
        ?array $metadata = null,
    ): void {
        VendorActivityLog::query()->create([
            'vendor_user_id' => $vendorUserId,
            'actor_user_id' => $actorUserId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'description' => $description,
            'metadata' => $metadata,
        ]);
    }
}
