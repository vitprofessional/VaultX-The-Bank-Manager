<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BankEmployee;
use App\Support\AuditLabels;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        if (!Schema::hasTable('audit_logs')) {
            return redirect()->route('home')->with('error', 'Audit log টেবিল নেই। আগে php artisan migrate চালান।');
        }

        $query = $this->filtered($request);
        $logs = (clone $query)->orderByDesc('id')->paginate(30)->withQueryString();

        $today = now()->startOfDay();
        $todayLogs = AuditLog::where('created_at', '>=', $today)->get(['employee_id', 'employee_name', 'action']);
        $busiest = $todayLogs->whereNotNull('employee_id')->groupBy('employee_name')->map->count()->sortDesc();

        return view('adminPanel.auditLog', [
            'logs' => $logs,
            'employees' => BankEmployee::orderBy('name')->get(['id', 'name']),
            'kpi' => [
                'today' => $todayLogs->count(),
                'todayUsers' => $todayLogs->pluck('employee_id')->filter()->unique()->count(),
                'danger' => $todayLogs->filter(fn ($l) => AuditLabels::isDanger($l->action) && !in_array($l->action, ['auth.login_failed', 'auth.login_blocked'], true))->count(),
                'failed' => AuditLog::whereIn('action', ['auth.login_failed', 'auth.login_blocked'])->where('created_at', '>=', now()->subDay())->count(),
                'busyName' => $busiest->keys()->first(),
                'busyCount' => $busiest->first() ?? 0,
            ],
        ]);
    }

    public function csv(Request $request)
    {
        if (!Schema::hasTable('audit_logs')) {
            return redirect()->route('home');
        }

        $rows = $this->filtered($request)->orderByDesc('id')->limit(5000)->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // Excel-এ বাংলা ঠিক দেখানোর জন্য
            fputcsv($out, ['সময়', 'ইউজার', 'ভূমিকা', 'মডিউল', 'কাজ', 'বিবরণ', 'আইপি']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->created_at->format('Y-m-d H:i:s'),
                    $r->employee_name,
                    AuditLabels::ROLES[$r->employee_role] ?? '',
                    AuditLabels::module($r->action)[0],
                    AuditLabels::action($r->action),
                    $this->csvSafe((string) $r->description),
                    $r->ip_address,
                ]);
            }
            fclose($out);
        }, 'audit-log-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filtered(Request $request)
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'employee' => ['nullable', 'integer'],
            'module' => ['nullable', 'string', 'max:20'],
            'kind' => ['nullable', 'string', 'max:20'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $moduleKeys = AuditLabels::MODULE_FILTER[$request->module][1] ?? null;
        $kindActions = $request->filled('kind') ? AuditLabels::kindActions($request->kind) : null;
        $q = trim((string) $request->q);

        return AuditLog::query()
            ->when($request->filled('from'), fn ($x) => $x->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($x) => $x->whereDate('created_at', '<=', $request->to))
            ->when($request->filled('employee'), fn ($x) => $x->where('employee_id', $request->employee))
            ->when($moduleKeys, fn ($x) => $x->where(function ($w) use ($moduleKeys) {
                foreach ($moduleKeys as $key) {
                    $w->orWhere('action', 'like', $key . '.%');
                }
            }))
            ->when($kindActions !== null, fn ($x) => $x->whereIn('action', $kindActions ?: ['-']))
            ->when($q !== '', fn ($x) => $x->where(function ($w) use ($q) {
                $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
                $w->where('description', 'like', $like)
                    ->orWhere('employee_name', 'like', $like)
                    ->orWhere('new_values', 'like', $like)
                    ->orWhere('old_values', 'like', $like);
            }));
    }

    /** CSV-তে =,+,-,@ দিয়ে শুরু হলে Excel সূত্র ভেবে চালিয়ে দিতে পারে */
    private function csvSafe(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }
}
