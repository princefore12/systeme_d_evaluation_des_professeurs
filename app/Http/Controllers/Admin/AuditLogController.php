<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLoggerService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    public function __construct(
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function index(Request $request): View
    {
        $filters = $this->extractFilters($request);
        $query = $this->buildFilteredQuery($filters);

        $kpis = [
            'total' => AuditLog::count(),
            'today' => AuditLog::whereDate('created_at', now()->toDateString())->count(),
            'cames' => AuditLog::where('action', 'like', '%cames%')->count(),
        ];

        return view('admin.audit.index', [
            'logs' => $query->paginate(30)->withQueryString(),
            'actionFilter' => $filters['action'],
            'filters' => $filters,
            'users' => User::orderBy('nom_complet')->get(['id', 'username', 'nom_complet']),
            'actionsList' => AuditLog::query()->select('action')->distinct()->orderBy('action')->pluck('action'),
            'kpis' => $kpis,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $filters = $this->extractFilters($request);

        $this->auditLogger->log(
            action: 'export_audit_csv',
            user: $request->user(),
            details: array_filter($filters, fn (string $v): bool => $v !== ''),
            request: $request,
        );

        $query = $this->buildFilteredQuery($filters);
        $filename = 'journal-audit-utt-loko-iter-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // BOM UTF-8 pour ouverture correcte dans Excel
            fwrite($handle, "\xEF\xBB\xBF");

            // Mode RFC 4180 strict ($escape = '') pour empêcher tout contournement via \" en tableur
            fputcsv($handle, [
                'Date / Heure',
                'Utilisateur',
                'Action',
                'Type de cible',
                'ID cible',
                'Détails JSON',
                'Adresse IP admin',
            ], ';', '"', '');

            foreach ($query->cursor() as $log) {
                $details = $log->details_json ? (string) json_encode($log->details_json, JSON_UNESCAPED_UNICODE) : '';
                fputcsv($handle, [
                    $this->safeCsvCell($log->created_at?->format('d/m/Y H:i:s') ?? ''),
                    $this->safeCsvCell($log->user?->username ?? 'Système'),
                    $this->safeCsvCell($log->action),
                    $this->safeCsvCell($log->cible_type ? class_basename($log->cible_type) : ''),
                    $this->safeCsvCell($log->cible_id !== null ? (string) $log->cible_id : ''),
                    $this->safeCsvCell($details),
                    $this->safeCsvCell((string) ($log->ip_admin ?? '')),
                ], ';', '"', '');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @return array{action: string, user_id: string, date_debut: string, date_fin: string}
     */
    private function extractFilters(Request $request): array
    {
        return [
            'action' => trim((string) $request->query('action', '')),
            'user_id' => trim((string) $request->query('user_id', '')),
            'date_debut' => trim((string) $request->query('date_debut', '')),
            'date_fin' => trim((string) $request->query('date_fin', '')),
        ];
    }

    /**
     * @param  array{action: string, user_id: string, date_debut: string, date_fin: string}  $filters
     */
    private function buildFilteredQuery(array $filters): Builder
    {
        $query = AuditLog::with('user')->orderByDesc('created_at');

        if ($filters['action'] !== '') {
            $escaped = addcslashes($filters['action'], '%_\\');
            $query->whereRaw("action LIKE ? ESCAPE '\\'", ['%'.$escaped.'%']);
        }

        if ($filters['user_id'] !== '' && ctype_digit($filters['user_id'])) {
            $query->where('user_id', (int) $filters['user_id']);
        }

        if ($filters['date_debut'] !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['date_debut']) === 1) {
            $query->whereDate('created_at', '>=', $filters['date_debut']);
        }

        if ($filters['date_fin'] !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['date_fin']) === 1) {
            $query->whereDate('created_at', '<=', $filters['date_fin']);
        }

        return $query;
    }

    /**
     * Neutralise toute injection de formule tableur (CWE-1236).
     */
    private function safeCsvCell(string $value): string
    {
        if ($value === '') {
            return '';
        }

        $trimmed = (string) preg_replace('/^[\s\x00-\x1F\p{Cf}]+/u', '', $value);
        $firstChar = $value[0];
        $firstSignificant = $trimmed[0] ?? '';

        if (
            in_array($firstSignificant, ['=', '+', '-', '@'], true)
            || in_array($firstChar, ["\t", "\r", "\n"], true)
        ) {
            return "'".$value;
        }

        return $value;
    }
}
