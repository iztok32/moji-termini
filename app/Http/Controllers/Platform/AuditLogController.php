<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Concerns\PresentsAuditLogs;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Company;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dnevnik sprememb celotne platforme (filter po podjetju ali samo dogodki platforme brez podjetja).
 */
class AuditLogController extends Controller
{
    use PresentsAuditLogs;

    public function index(Request $request): Response
    {
        $value = $request->string('company')->toString();
        $platformOnly = $value === 'none';
        $company = ctype_digit($value) ? Company::find((int) $value) : null;

        $query = AuditLog::query()
            ->when($company, fn ($q) => $q->where('company_id', $company?->id))
            ->when($platformOnly, fn ($q) => $q->whereNull('company_id'));

        $props = $this->auditLogProps($request, $query, withCompany: true);
        $props['filters']['company'] = $company ? (string) $company->id : ($platformOnly ? 'none' : '');

        return Inertia::render('platform/audit/index', [
            ...$props,
            'company' => $company ? ['id' => $company->id, 'name' => $company->name] : null,
            'companies' => Company::query()
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (Company $c) => ['value' => (string) $c->id, 'label' => $c->name])
                ->values(),
        ]);
    }
}
