<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = AuditLog::with('user')->latest('created_at');

        if ($userId = $request->query('user_id')) {
            $query->where('user_id', $userId);
        }

        if ($action = trim((string) $request->query('action'))) {
            $query->where('action', 'like', "%{$action}%");
        }

        if ($from = $request->query('from_date')) {
            $query->whereDate('created_at', '>=', $from);
        }

        if ($to = $request->query('to_date')) {
            $query->whereDate('created_at', '<=', $to);
        }

        return view('audit_logs.index', [
            'logs' => $query->paginate(25)->withQueryString(),
            'users' => User::orderBy('name')->get(),
        ]);
    }
}
