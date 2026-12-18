<?php

namespace App\Http\Controllers;

use App\Http\Requests\Reports\AuditFilterRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\Dates;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

/**
 * Журнал аудита: только просмотр с фильтрами (раздел 9.3).
 */
class AuditController extends Controller
{
    public function index(AuditFilterRequest $request): View
    {
        $f = $request->validated();
        $day = fn (string $d) => CarbonImmutable::createFromFormat('Y-m-d', $d, Dates::zone())->startOfDay()->utc();

        $logs = AuditLog::query()
            ->with('user')
            ->when($f['user'] ?? null, fn ($q, $id) => $q->where('user_id', $id))
            ->when($f['type'] ?? null, fn ($q, $type) => $q->where('subject_type', $type))
            ->when($f['action'] ?? null, fn ($q, $action) => $q->where('action', $action))
            ->when($f['from'] ?? null, fn ($q, $from) => $q->where('created_at', '>=', $day($from)))
            ->when($f['to'] ?? null, fn ($q, $to) => $q->where('created_at', '<', $day($to)->addDay()))
            ->orderByDesc('id')
            ->paginate(config('ecocity.per_page.audit'))
            ->withQueryString();

        return view('audit.index', [
            'logs' => $logs,
            'filters' => $f,
            'users' => User::query()->whereIn('id', AuditLog::query()->select('user_id')->distinct())->orderBy('name')->pluck('name', 'id'),
            'types' => AuditLog::query()->whereNotNull('subject_type')->distinct()->orderBy('subject_type')->pluck('subject_type', 'subject_type'),
            'actions' => AuditLog::query()->distinct()->orderBy('action')->pluck('action', 'action'),
        ]);
    }
}
