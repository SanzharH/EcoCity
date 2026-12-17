<?php

namespace App\Http\Controllers;

use App\Models\Direction;
use App\Services\HomePageService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Публичные информационные страницы.
 */
class PageController extends Controller
{
    public function home(Request $request, HomePageService $home): View
    {
        return view('home', [
            'heroAction' => $home->heroAction($request->user()),
            'events' => $home->upcomingEvents(),
        ]);
    }

    public function about(): View
    {
        // Число опубликованных (не черновых) мероприятий по каждому направлению — одним запросом
        $directions = Direction::query()
            ->withCount(['events as published_events_count' => fn ($q) => $q->published()])
            ->orderBy('sort_order')
            ->get();

        return view('about', ['directions' => $directions]);
    }
}
