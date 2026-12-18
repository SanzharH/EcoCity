<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Http\Requests\Reports\ReportPeriodRequest;
use App\Models\Event;
use App\Services\ReportService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(ReportPeriodRequest $request, ReportService $reports): View
    {
        $period = $request->period();

        return view('reports.index', [
            'period' => $period,
            'summary' => $reports->summary($period['from'], $period['to']),
            'top' => $reports->topVolunteers($period['from'], $period['to']),
            'statuses' => EventStatus::cases(),
            'events' => Event::query()->published()->orderByDesc('starts_at')->get(['id', 'title', 'starts_at']),
        ]);
    }

    public function event(Event $event, ReportService $reports): View
    {
        Gate::authorize('viewReports', Event::class);

        return view('reports.event', ['event' => $event] + $reports->eventReport($event));
    }

    public function eventCsv(Event $event, ReportService $reports): StreamedResponse
    {
        Gate::authorize('viewReports', Event::class);

        return $reports->eventCsv($event);
    }
}
