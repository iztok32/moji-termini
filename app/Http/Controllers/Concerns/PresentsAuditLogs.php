<?php

namespace App\Http\Controllers\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Skupni seznam zapisov dnevnika (iskanje po opisu in akterju, filter po vrsti dogodka, listanje).
 */
trait PresentsAuditLogs
{
    /**
     * Skupine dogodkov za filter: predpona akcije => oznaka.
     *
     * @return array<string, string>
     */
    protected static function auditGroups(): array
    {
        return [
            'role' => __('Vloge'),
            'member' => __('Zaposleni'),
            'invitation' => __('Vabila'),
            'company' => __('Podjetje'),
            'superadmin' => __('Vstopi superadmina'),
            'user' => __('Superadmini'),
        ];
    }

    /**
     * @param  Builder<AuditLog>  $query
     * @return array<string, mixed> props za stran: logs (paginator), filters, groups
     */
    protected function auditLogProps(Request $request, Builder $query, bool $withCompany): array
    {
        $search = trim($request->string('q')->toString());
        $group = $request->string('group')->toString();

        $logs = $query
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->whereRaw('lower(description) like ?', ['%'.mb_strtolower($search).'%'])
                ->orWhereRaw('lower(user_name) like ?', ['%'.mb_strtolower($search).'%'])))
            ->when(array_key_exists($group, self::auditGroups()), fn ($q) => $q->where('action', 'like', $group.'.%'))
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
            'filters' => ['q' => $search, 'group' => array_key_exists($group, self::auditGroups()) ? $group : ''],
            'groups' => array_map(
                fn (string $value, string $label) => ['value' => $value, 'label' => $label],
                array_keys(self::auditGroups()),
                array_values(self::auditGroups()),
            ),
        ];
    }
}
