<?php

namespace App\Http\Controllers;

use App\Domain\Kernel\Contracts\AuditServiceInterface;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function __construct(private readonly AuditServiceInterface $audit) {}

    // -------------------------------------------------------------------------
    // Audit trail browsing (Phase E)
    // -------------------------------------------------------------------------

    public function index(Request $request): View|JsonResponse
    {
        $query = AuditLog::query()
            ->with('actor')
            ->latest();

        // Filters
        if ($request->filled('action')) {
            $query->where('action', $request->string('action'));
        }

        if ($request->filled('entity_type')) {
            $query->where('entity_type', $request->string('entity_type'));
        }

        if ($request->filled('actor_id')) {
            $query->where('actor_id', $request->integer('actor_id'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date('date_to'));
        }

        $logs = $query->paginate(50);

        if ($request->expectsJson()) {
            return response()->json($logs);
        }

        // Get filter options for the view
        $actions = AuditLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        $entityTypes = AuditLog::query()
            ->select('entity_type')
            ->distinct()
            ->orderBy('entity_type')
            ->pluck('entity_type');

        return view('audit.index', compact('logs', 'actions', 'entityTypes'));
    }

    public function show(AuditLog $auditLog): View|JsonResponse
    {
        $auditLog->load('actor');

        if (request()->expectsJson()) {
            return response()->json($auditLog);
        }

        return view('audit.show', compact('auditLog'));
    }
}