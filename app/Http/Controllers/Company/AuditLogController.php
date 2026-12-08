<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Concerns\PresentsAuditLogs;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dnevnik sprememb aktivnega podjetja.
 */
class AuditLogController extends Controller
{
    use PresentsAuditLogs;

    public function index(Request $request): Response
    {
        $query = AuditLog::query()->where('company_id', $this->company($request)->id);

        return Inertia::render('company/audit/index', $this->auditLogProps($request, $query, withCompany: false));
    }
}
