<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\DateValueFormatter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        $action = $request->string('action')->toString();
        $entityType = $request->string('entity_type')->toString();
        $actor = $request->string('actor')->toString();

        $logs = AuditLog::query()
            ->with('actor:id,name,email')
            ->when($action !== '', fn ($query) => $query->where('action', 'like', "%{$action}%"))
            ->when($entityType !== '', fn ($query) => $query->where('entity_type', 'like', "%{$entityType}%"))
            ->when($actor !== '', fn ($query) => $query
                ->whereHas('actor', fn ($userQuery) => $userQuery
                    ->where('name', 'like', "%{$actor}%")
                    ->orWhere('email', 'like', "%{$actor}%")))
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn ($log): array => [
                'id' => $log->id,
                'action' => $log->action,
                'entity_type' => $log->entity_type,
                'entity_id' => $log->entity_id,
                'actor' => $log->actor instanceof User ? [
                    'id' => $log->actor->id,
                    'name' => $log->actor->name,
                    'email' => $log->actor->email,
                ] : null,
                'ip_address' => $log->ip_address,
                'created_at' => DateValueFormatter::toIso8601String($log->created_at),
            ]);

        return Inertia::render('management/AuditLogs/Index', [
            'logs' => $logs,
            'filters' => [
                'action' => $action,
                'entity_type' => $entityType,
                'actor' => $actor,
            ],
        ]);
    }
}
