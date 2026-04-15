<?php

use App\Services\LumaEventService;

function fakeEvents(): array
{
    return [
        [
            'api_id' => 'evt-1',
            'name' => 'Laravel NYC Meetup',
            'description' => 'A meetup in NYC',
            'cover_url' => null,
            'url' => 'https://lu.ma/nyc-meetup',
            'start_at' => '2026-05-01T18:00:00.000Z',
            'end_at' => '2026-05-01T21:00:00.000Z',
            'timezone' => 'America/New_York',
            'country_code' => 'US',
            'format' => 'in-person',
            'guest_count' => 150,
            'tags' => [['name' => 'Meetup', 'color' => '#ff0000']],
        ],
        [
            'api_id' => 'evt-2',
            'name' => 'React Virtual Workshop',
            'description' => 'A virtual workshop',
            'cover_url' => null,
            'url' => 'https://lu.ma/react-workshop',
            'start_at' => '2026-05-10T15:00:00.000Z',
            'end_at' => '2026-05-10T17:00:00.000Z',
            'timezone' => 'America/Chicago',
            'country_code' => 'US',
            'format' => 'virtual',
            'guest_count' => 300,
            'tags' => [['name' => 'Workshop', 'color' => '#00ff00']],
        ],
        [
            'api_id' => 'evt-3',
            'name' => 'London Tech Conference',
            'description' => 'A conference in London',
            'cover_url' => null,
            'url' => 'https://lu.ma/london-conf',
            'start_at' => '2026-06-15T09:00:00.000Z',
            'end_at' => '2026-06-15T18:00:00.000Z',
            'timezone' => 'Europe/London',
            'country_code' => 'GB',
            'format' => 'in-person',
            'guest_count' => 500,
            'tags' => [['name' => 'Conference', 'color' => '#0000ff']],
        ],
        [
            'api_id' => 'evt-4',
            'name' => 'US Hybrid Meetup',
            'description' => 'A hybrid event',
            'cover_url' => null,
            'url' => 'https://lu.ma/hybrid',
            'start_at' => '2026-07-01T18:00:00.000Z',
            'end_at' => null,
            'timezone' => 'America/Los_Angeles',
            'country_code' => 'US',
            'format' => 'hybrid',
            'guest_count' => 75,
            'tags' => [['name' => 'Meetup', 'color' => '#ff0000']],
        ],
    ];
}

beforeEach(function () {
    $this->withoutVite();

    $mock = Mockery::mock(LumaEventService::class);
    $mock->shouldReceive('getAll')->andReturn(fakeEvents());
    $mock->shouldReceive('getFilterOptions')->andReturnUsing(function (array $events) {
        $countryCodes = collect($events)->pluck('country_code')->filter()->unique()->sort()->values();

        $countries = $countryCodes->map(fn (string $code) => [
            'code' => $code,
            'name' => $code,
        ])->sortBy('name')->values()->all();

        $tags = collect($events)->pluck('tags')->flatten(1)->unique('name')->sortBy('name')->values()->all();

        return [
            'countries' => $countries,
            'tags' => $tags,
            'formats' => ['in-person', 'virtual', 'hybrid'],
        ];
    });

    $this->app->instance(LumaEventService::class, $mock);
});

test('events page renders successfully', function () {
    $this->get('/events')
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('events/index')
            ->has('filters')
            ->has('countries')
            ->has('tags')
            ->has('formats')
        );
});

test('events page defaults to US country filter', function () {
    $this->get('/events')
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->where('filters.country', 'US')
        );
});

test('country filter returns only matching events', function () {
    $this->get('/events?country=GB')
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->where('filters.country', 'GB')
            ->loadDeferredProps(fn ($reload) => $reload
                ->where('events.total', 1)
            )
        );
});

test('tag filter narrows results', function () {
    $this->get('/events?country=US&tag=Workshop')
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->where('filters.tag', 'Workshop')
            ->loadDeferredProps(fn ($reload) => $reload
                ->where('events.total', 1)
            )
        );
});

test('format filter narrows results', function () {
    $this->get('/events?country=US&format=virtual')
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->where('filters.format', 'virtual')
            ->loadDeferredProps(fn ($reload) => $reload
                ->where('events.total', 1)
            )
        );
});

test('events are sorted by guest count descending', function () {
    $this->get('/events?country=US')
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->loadDeferredProps(fn ($reload) => $reload
                ->where('events.data.0.guest_count', 300)
                ->where('events.data.1.guest_count', 150)
                ->where('events.data.2.guest_count', 75)
            )
        );
});

test('no country param defaults to US', function () {
    $this->get('/events')
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->where('filters.country', 'US')
            ->loadDeferredProps(fn ($reload) => $reload
                ->where('events.total', 3)
            )
        );
});
