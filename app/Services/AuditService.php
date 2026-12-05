<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Request;

class AuditService
{
    public function log(
        string   $action,
        int|null $userId = null,
        array    $meta   = [],
        ?string  $model  = null,
        int|null $modelId = null
    ): void {
        AuditLog::create([
            'user_id'    => $userId ?? auth()->id(),
            'action'     => $action,
            'model_type' => $model,
            'model_id'   => $modelId,
            'old_values' => isset($meta['old']) ? json_encode($meta['old']) : null,
            'new_values' => isset($meta['new']) ? json_encode($meta['new']) : null,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'extra'      => !empty($meta) && !isset($meta['old']) && !isset($meta['new'])
                                ? json_encode($meta)
                                : null,
        ]);
    }

    public function logModelChange(string $event, object $model, array $old = [], array $new = []): void
    {
        $this->log(
            action:  $event,
            meta:    ['old' => $old, 'new' => $new],
            model:   class_basename($model),
            modelId: $model->id ?? null
        );
    }
}
