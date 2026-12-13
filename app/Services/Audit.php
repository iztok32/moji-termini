<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Zapisovanje v revizijski dnevnik. Akter je prijavljeni uporabnik (ali podani).
 */
final class Audit
{
    /**
     * @param  array<string, mixed>  $changes
     */
    public static function record(
        string $action,
        ?Company $company,
        string $description,
        ?Model $subject = null,
        array $changes = [],
        ?User $actor = null,
    ): AuditLog {
        $impersonator = null;

        if ($actor === null) {
            $actor = Auth::user() instanceof User ? Auth::user() : null;
            // Med prevzemom pogleda je ob uporabniku zapisan še superadmin, ki je dejanje izvedel
            $impersonator = $actor ? Impersonation::impersonator() : null;
        }

        return AuditLog::create([
            'company_id' => $company?->id,
            'user_id' => $actor?->id,
            'user_name' => $impersonator ? "{$impersonator->name} → {$actor->name}" : $actor?->name,
            'action' => $action,
            'subject_type' => $subject ? Str::snake(class_basename($subject)) : null,
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'changes' => $changes === [] ? null : $changes,
            'ip' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }

    /**
     * Razlika dveh naborov atributov: samo spremenjeni ključi kot [ključ => [prej, potem]].
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array<string, array{0: mixed, 1: mixed}>
     */
    public static function diff(array $before, array $after): array
    {
        $diff = [];

        foreach ($after as $key => $value) {
            if (($before[$key] ?? null) !== $value) {
                $diff[$key] = [$before[$key] ?? null, $value];
            }
        }

        return $diff;
    }
}
