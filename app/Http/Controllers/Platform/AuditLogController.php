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
 * Dnevnik sprememb celotne platforme (filter po podjetju).
 */
class AuditLogController extends Controller
{
    use PresentsAuditLogs;

    public function index(Request $request): Response
    {
        $company = $request->integer('company') > 0 ? Company::find($request->integer('company')) : null;

        $query = AuditLog::query()->when($company, fn ($q) => $q->where('company_id', $company?->id));

        return Inertia::render('platform/audit/index', [
            ...$this->auditLogProps($request, $query, withCompany: true),
            'company' => $company ? ['id' => $company->id, 'name' => $company->name] : null,
        ]);
    }
}
