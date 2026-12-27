<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $action = trim((string) $request->query('action', ''));
        $query = AuditLog::with('user')->orderByDesc('created_at');

        if ($action !== '') {
            $query->where('action', 'like', '%'.$action.'%');
        }

        return view('admin.audit.index', [
            'logs' => $query->paginate(30)->withQueryString(),
            'actionFilter' => $action,
        ]);
    }
}
