<?php

namespace App\Http\Controllers;

use App\Http\Requests\Applications\ApplicationFilterRequest;
use App\Http\Requests\Applications\RejectApplicationRequest;
use App\Models\VolunteerApplication;
use App\Services\ApplicationReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Заявки волонтёров — только администратор.
 */
class ApplicationController extends Controller
{
    public function index(ApplicationFilterRequest $request): View
    {
        Gate::authorize('viewAny', VolunteerApplication::class);

        $status = $request->status();
        $search = $request->search();

        $applications = VolunteerApplication::query()
            ->with('direction')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($search, fn ($q) => $q->where(fn ($w) => $w
                ->where('full_name', 'like', '%'.addcslashes($search, '%_\\').'%')
                ->orWhere('email', 'like', '%'.addcslashes(mb_strtolower($search), '%_\\').'%')))
            ->oldest('created_at')
            ->oldest('id')
            ->paginate(config('ecocity.per_page.applications'))
            ->withQueryString();

        return view('applications.index', [
            'applications' => $applications,
            'status' => $status?->value ?? 'all',
            'search' => $search,
        ]);
    }

    public function show(VolunteerApplication $application): View
    {
        Gate::authorize('view', $application);

        $application->load(['direction', 'reviewer', 'user']);

        return view('applications.show', ['application' => $application]);
    }

    public function approve(Request $request, VolunteerApplication $application, ApplicationReviewService $review): RedirectResponse
    {
        Gate::authorize('review', $application);

        $result = $review->approve($application, $request->user());

        $redirect = redirect()->route('applications.show', $application)
            ->with('status', __('messages.application_approved', ['id' => $application->id, 'email' => $result['user']->email]));

        if ($result['team_requested']) {
            return $redirect->with('info', __('messages.application_team_requested', ['team' => $result['team']->name]));
        }

        if ($application->participation_format->value === 'team') {
            // Команда с таким названием не найдена — администратор видит предупреждение
            return $redirect->with('warning', __('messages.application_team_not_found', ['team' => $application->team_name]));
        }

        return $redirect;
    }

    public function reject(RejectApplicationRequest $request, VolunteerApplication $application, ApplicationReviewService $review): RedirectResponse
    {
        $review->reject($application, $request->user(), $request->validated('reason'));

        return redirect()->route('applications.show', $application)
            ->with('status', __('messages.application_rejected', ['id' => $application->id]));
    }
}
