<?php

namespace App\Modules\Moderation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Moderation\Models\AuditLog;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

// Issue #12: the audit log page. Only admins can open it (AuditLogPolicy).
// There are no buttons to change or delete entries, because nobody can.
class AuditLogController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', AuditLog::class);

        return view('moderation::audit-log', [
            // Newest first, 50 to a page, with who did it and who it affected.
            'entries' => AuditLog::query()->with(['actor', 'targetUser'])->latest()->latest('id')->paginate(50),
        ]);
    }
}
