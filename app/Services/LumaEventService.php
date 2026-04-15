<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use LaravelGtm\LumaSdk\Enums\ApprovalStatus;
use LaravelGtm\LumaSdk\LumaSdk;
use LaravelGtm\LumaSdk\Requests\Calendars\ListCalendarEventsRequest;
use LaravelGtm\LumaSdk\Requests\Events\ListGuestsRequest;
use LaravelGtm\LumaSdk\Responses\CalendarEventEntry;
use Saloon\RateLimitPlugin\Exceptions\RateLimitReachedException;

class LumaEventService
{
    public function __construct(
        private LumaSdk $luma,
    ) {}

    /**
     * Get all calendar events, transformed and cached.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        return Cache::remember('luma_events', 1800, function () {
            $entries = $this->fetchAllCalendarEvents();

            return array_map(function (CalendarEventEntry $entry) {
                $event = $entry->event;

                return [
                    'api_id' => $event->apiId,
                    'name' => $event->name,
                    'description' => $event->descriptionMd,
                    'cover_url' => $event->coverUrl,
                    'url' => $event->url,
                    'start_at' => $event->startAt->toString(),
                    'end_at' => $event->endAt?->toString(),
                    'timezone' => $event->timezone,
                    'country_code' => CountryDetector::detect($event->geoLatitude, $event->geoLongitude),
                    'format' => $this->deriveFormat($event),
                    'guest_count' => $this->countApprovedGuests($event->apiId),
                    'tags' => array_map(
                        fn ($tag) => ['name' => $tag->name, 'color' => $tag->color],
                        $entry->tags,
                    ),
                ];
            }, $entries);
        });
    }

    /**
     * Extract unique filter options from the event list.
     *
     * @param  array<int, array<string, mixed>>  $events
     * @return array{countries: array<int, array{code: string, name: string}>, tags: array<int, array{name: string, color: string|null}>, formats: array<int, string>}
     */
    public function getFilterOptions(array $events): array
    {
        $countryCodes = collect($events)
            ->pluck('country_code')
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $countries = $countryCodes->map(fn (string $code) => [
            'code' => $code,
            'name' => CountryDetector::name($code),
        ])->sortBy('name')->values()->all();

        $tags = collect($events)
            ->pluck('tags')
            ->flatten(1)
            ->unique('name')
            ->sortBy('name')
            ->values()
            ->all();

        return [
            'countries' => $countries,
            'tags' => $tags,
            'formats' => ['in-person', 'virtual', 'hybrid'],
        ];
    }

    /**
     * Paginate through all calendar events.
     *
     * @return CalendarEventEntry[]
     */
    private function fetchAllCalendarEvents(): array
    {
        $entries = [];
        $cursor = null;

        // Suppress "Array to string conversion" warnings from SDK bug
        // where feedback_email is an array but cast to string.
        $previousHandler = set_error_handler(function (int $severity, string $message) use (&$previousHandler): bool {
            if (str_contains($message, 'Array to string conversion')) {
                return true;
            }

            return $previousHandler ? $previousHandler($severity, $message) : false;
        });

        try {
            do {
                $response = $this->luma->calendars()->listEvents(new ListCalendarEventsRequest(
                    paginationLimit: 50,
                    paginationCursor: $cursor,
                ));

                array_push($entries, ...$response->entries);
                $cursor = $response->nextCursor;
            } while ($response->hasMore);
        } catch (RateLimitReachedException $e) {
            Log::warning('Luma rate limit reached while fetching calendar events, returning partial results');
        } finally {
            restore_error_handler();
        }

        return $entries;
    }

    /**
     * Count approved guests for an event.
     */
    private function countApprovedGuests(?string $eventApiId): int
    {
        if ($eventApiId === null) {
            return 0;
        }

        try {
            $count = 0;
            $cursor = null;

            do {
                $response = $this->luma->events()->listGuests(new ListGuestsRequest(
                    eventId: $eventApiId,
                    approvalStatus: ApprovalStatus::Approved,
                    paginationLimit: 100,
                    paginationCursor: $cursor,
                ));

                $count += count($response->entries);
                $cursor = $response->nextCursor;
            } while ($response->hasMore);

            return $count;
        } catch (RateLimitReachedException $e) {
            Log::warning("Luma rate limit reached while counting guests for event {$eventApiId}");

            return 0;
        }
    }

    /**
     * Derive event format from available fields.
     */
    private function deriveFormat(mixed $event): string
    {
        $hasLocation = $event->geoLatitude !== null && $event->geoLongitude !== null;
        $hasVirtual = $event->meetingUrl !== null || $event->zoomMeetingUrl !== null;

        if ($hasLocation && $hasVirtual) {
            return 'hybrid';
        }

        if ($hasVirtual) {
            return 'virtual';
        }

        return 'in-person';
    }
}
