<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($pages as $page)
    <url>
        <loc>{{ $page['loc'] }}</loc>
@if ($page['lastmod'])
        <lastmod>{{ $page['lastmod']->toAtomString() }}</lastmod>
@endif
    </url>
@endforeach
@foreach ($events as $event)
    <url>
        <loc>{{ url('/events/'.$event->id) }}</loc>
        <lastmod>{{ $event->updated_at->toAtomString() }}</lastmod>
    </url>
@endforeach
</urlset>
