<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;

class AuditLogController extends Controller
{
    /**
     * Show audit logs for team
     */
    public function index(Request $request): View
    {
        $query = Auth::user()->team->auditLogs();

        // Filters
        if ($request->filled('action')) {
            $query->byAction($request->action);
        }

        if ($request->filled('model_type')) {
            $query->byModel($request->model_type);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $logs = $query->latest('created_at')->paginate(50);

        return view('portal.audit-logs', [
            'logs' => $logs,
            'actions' => ['created', 'updated', 'deleted', 'viewed', 'exported'],
            'modelTypes' => ['Leak', 'Target', 'User', 'Keyword', 'AlertLog'],
        ]);
    }

    /**
     * Show audit log details
     */
    public function show(AuditLog $auditLog): View
    {
        if ($auditLog->team_id !== Auth::user()->team_id) {
            abort(403);
        }

        return view('portal.audit-log-detail', [
            'log' => $auditLog->load('user'),
        ]);
    }

    /**
     * Export audit logs as CSV
     */
    public function export(Request $request)
    {
        $query = Auth::user()->team->auditLogs();

        if ($request->filled('action')) {
            $query->byAction($request->action);
        }

        if ($request->filled('model_type')) {
            $query->byModel($request->model_type);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $logs = $query->get();

        $filename = 'audit_logs_' . now()->format('Y-m-d_H-i-s') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=$filename",
        ];

        $callback = function () use ($logs) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Date', 'User', 'Action', 'Model Type', 'Model ID', 'IP Address', 'Description']);
            
            foreach ($logs as $log) {
                fputcsv($file, [
                    $log->created_at->format('Y-m-d H:i:s'),
                    $log->user?->name ?? 'System',
                    $log->action,
                    $log->model_type,
                    $log->model_id,
                    $log->ip_address,
                    $log->description,
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
