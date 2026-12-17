<?php

namespace App\Http\Controllers;

use App\Enums\ParticipationFormat;
use App\Http\Requests\VolunteerApplicationRequest;
use App\Models\Direction;
use App\Services\VolunteerApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VolunteerController extends Controller
{
    public function show(): View
    {
        return view('volunteer.show', [
            'directions' => Direction::query()->orderBy('sort_order')->pluck('name', 'id'),
            'formats' => ParticipationFormat::options(),
            'times' => [
                'weekday_morning' => 'Будние дни утром',
                'weekday_evening' => 'Будние дни вечером',
                'weekend' => 'Выходные дни',
            ],
        ]);
    }

    public function store(VolunteerApplicationRequest $request, VolunteerApplicationService $applications): RedirectResponse
    {
        $applications->submit($request->applicationData(), $request);

        return redirect()->route('volunteer.thanks');
    }

    public function thanks(Request $request): View|RedirectResponse
    {
        $id = $request->session()->get(VolunteerApplicationService::SESSION_KEY);

        if ($id === null) {
            return redirect()->route('volunteer.show');
        }

        return view('volunteer.thanks', ['applicationId' => $id]);
    }
}
