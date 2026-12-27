<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Traçabilité administrative uniquement (Art. 41 Loi n° 2013-450 — ARTCI).
 * Refuse explicitement toute écriture déclenchée depuis les routes anonymes /evaluer*.
 */
class AuditLoggerService
{
    /**
     * @param  array<string, mixed>  $details
     */
    public function log(
        string $action,
        ?User $user = null,
        ?string $cibleType = null,
        ?int $cibleId = null,
        array $details = [],
        ?Request $request = null,
    ): AuditLog {
        $req = $request ?? (app()->bound('request') ? app('request') : null);

        if ($req instanceof Request && $req->is('evaluer', 'evaluer/*')) {
            throw new RuntimeException('Interdiction ARTCI : audit_logs ne doit jamais tracer /evaluer/*.');
        }

        return AuditLog::create([
            'user_id' => $user?->id,
            'action' => $action,
            'cible_type' => $cibleType,
            'cible_id' => $cibleId,
            'details_json' => $details === [] ? null : $details,
            'ip_admin' => $req instanceof Request ? $req->ip() : null,
            'created_at' => now(),
        ]);
    }
}
