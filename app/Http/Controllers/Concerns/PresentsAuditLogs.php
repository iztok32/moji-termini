<?php

namespace App\Http\Controllers\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Skupni seznam zapisov dnevnika (iskanje po opisu in akterju, filter po vrsti dogodka in obdobju, listanje).
 */
trait PresentsAuditLogs
{
    /**
     * Skupine dogodkov za filter: predpona akcije => oznaka (paketi in superadmini samo na platformi).
     *
     * @return array<string, string>
     */
    protected static function auditGroups(bool $platform = false): array
    {
        return [
            'role' => __('Vloge'),
            'member' => __('Zaposleni'),
            'invitation' => __('Vabila'),
            'company' => __('Podjetje'),
            'superadmin' => __('Vstopi in prevzemi pogleda'),
            ...($platform ? ['plan' => __('Paketi'), 'user' => __('Superadmini')] : []),
        ];
    }

    /**
     * @param  Builder<AuditLog>  $query
     * @return array<string, mixed> props za stran: logs (paginator), filters, groups
     */
    protected function auditLogProps(Request $request, Builder $query, bool $withCompany): array
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'group' => ['nullable', 'string', 'max:50'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $groups = self::auditGroups($withCompany);
        $search = trim((string) ($filters['q'] ?? ''));
        $group = array_key_exists($filters['group'] ?? '', $groups) ? (string) $filters['group'] : '';

        $logs = $query
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->whereRaw('lower(description) like ?', ['%'.mb_strtolower($search).'%'])
                ->orWhereRaw('lower(user_name) like ?', ['%'.mb_strtolower($search).'%'])))
            ->when($group !== '', fn ($q) => $q->where('action', 'like', $group.'.%'))
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->whereDate('created_at', '<=', $to))
            ->when($withCompany, fn ($q) => $q->with('company:id,name'))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString()
            ->through(fn (AuditLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'description' => $log->description,
                'changes' => $log->changes,
                'user_name' => $log->user_name,
                'company' => $withCompany && $log->company ? ['id' => $log->company->id, 'name' => $log->company->name] : null,
                'ip' => $log->ip,
                'created_at' => $log->created_at->format('Y-m-d\TH:i'),
            ]);

        return [
            'logs' => $logs,
            'filters' => [
                'q' => $search,
                'group' => $group,
                'from' => $filters['from'] ?? '',
                'to' => $filters['to'] ?? '',
            ],
            'groups' => array_map(
                fn (string $value, string $label) => ['value' => $value, 'label' => $label],
                array_keys($groups),
                array_values($groups),
            ),
        ];
    }
}
