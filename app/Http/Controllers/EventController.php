<?php

namespace App\Http\Controllers;

use App\Services\LumaEventService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    public function __construct(
        private LumaEventService $eventService,
    ) {}

    public function __invoke(Request $request): Response
    {
        $countryParam = $request->query('country', 'US');
        $country = $countryParam === 'all' ? null : $countryParam;
        $tag = $request->query('tag');
        $format = $request->query('format');

        $allEvents = $this->eventService->getAll();
        $filterOptions = $this->eventService->getFilterOptions($allEvents);

        return Inertia::render('events/index', [
            'filters' => [
                'country' => $country,
                'tag' => $tag,
                'format' => $format,
            ],
            ...$filterOptions,
            'events' => Inertia::defer(function () use ($allEvents, $country, $tag, $format, $request) {
                $filtered = collect($allEvents);

                if ($country) {
                    $filtered = $filtered->where('country_code', $country);
                }

                if ($tag) {
                    $filtered = $filtered->filter(
                        fn (array $event) => collect($event['tags'])->contains('name', $tag),
                    );
                }

                if ($format) {
                    $filtered = $filtered->where('format', $format);
                }

                $filtered = $filtered->sortByDesc('guest_count')->values();

                $page = (int) $request->query('page', 1);
                $perPage = 24;

                return new LengthAwarePaginator(
                    items: $filtered->forPage($page, $perPage)->values(),
                    total: $filtered->count(),
                    perPage: $perPage,
                    currentPage: $page,
                    options: ['path' => $request->url(), 'query' => $request->query()],
                );
            }),
        ]);
    }
}
