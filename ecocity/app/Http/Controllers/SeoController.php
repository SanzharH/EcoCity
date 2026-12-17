<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Carbon\CarbonImmutable;
use Illuminate\Http\Response;

/**
 * Динамические /sitemap.xml и /robots.txt.
 */
class SeoController extends Controller
{
    /** Публичные страницы: путь => шаблон, по дате изменения которого считается lastmod. */
    private const STATIC_PAGES = [
        '/' => 'home',
        '/about' => 'about',
        '/events' => null,
        '/volunteer' => 'volunteer.show',
    ];

    /** Закрытые разделы, запрещённые к индексации. */
    private const DISALLOW = [
        '/login', '/register', '/logout', '/profile', '/teams', '/invite/', '/notifications',
        '/users', '/applications', '/reports', '/audit', '/events/new', '/volunteer/thanks',
    ];

    public function sitemap(): Response
    {
        // Все мероприятия, кроме черновиков; курсор — без загрузки всей таблицы в память
        $events = Event::query()->published()->orderBy('id')->select(['id', 'updated_at'])->cursor();
        $latestEventUpdate = Event::query()->published()->max('updated_at');

        $pages = [];
        foreach (self::STATIC_PAGES as $path => $view) {
            $pages[] = [
                'loc' => url($path),
                'lastmod' => $view === null
                    ? ($latestEventUpdate ? CarbonImmutable::parse($latestEventUpdate) : null)
                    : CarbonImmutable::createFromTimestamp(filemtime(view()->getFinder()->find($view))),
            ];
        }

        // XML-пролог добавляется здесь: в Blade его «<?» конфликтует с PHP-тегами
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".view('seo.sitemap', ['pages' => $pages, 'events' => $events])->render();

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $lines = ['User-agent: *'];

        foreach (self::DISALLOW as $path) {
            $lines[] = 'Disallow: '.$path;
        }
        $lines[] = 'Disallow: /events/*/edit';
        $lines[] = '';
        $lines[] = 'Sitemap: '.url('/sitemap.xml');

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
