import { Deferred, Head, Link, router } from '@inertiajs/react';
import { index } from '@/routes/events';

interface Tag {
    name: string;
    color: string | null;
}

interface Event {
    api_id: string;
    name: string;
    description: string | null;
    cover_url: string | null;
    url: string;
    start_at: string;
    end_at: string | null;
    timezone: string | null;
    country_code: string | null;
    format: string;
    guest_count: number;
    tags: Tag[];
}

interface PaginatedEvents {
    data: Event[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
}

interface Country {
    code: string;
    name: string;
}

interface Props {
    events?: PaginatedEvents;
    countries: Country[];
    tags: Tag[];
    formats: string[];
    filters: {
        country: string | null;
        tag: string | null;
        format: string | null;
    };
}

function formatDate(dateStr: string, timezone?: string | null): string {
    const date = new Date(dateStr);

    return date.toLocaleDateString('en-US', {
        weekday: 'short',
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
        timeZone: timezone ?? undefined,
    });
}

function formatBadge(format: string): string {
    return format
        .split('-')
        .map((w) => w.charAt(0).toUpperCase() + w.slice(1))
        .join('-');
}

function EventCard({ event }: { event: Event }) {
    return (
        <a
            href={event.url}
            target="_blank"
            rel="noopener noreferrer"
            className="group flex flex-col overflow-hidden rounded-lg border border-[#e3e3e0] bg-white shadow-sm transition-shadow hover:shadow-md dark:border-[#3E3E3A] dark:bg-[#161615]"
        >
            {event.cover_url ? (
                <div className="aspect-video w-full overflow-hidden bg-[#f5f5f3] dark:bg-[#1a1a19]">
                    <img
                        src={event.cover_url}
                        alt={event.name}
                        className="h-full w-full object-cover transition-transform group-hover:scale-105"
                    />
                </div>
            ) : (
                <div className="flex aspect-video w-full items-center justify-center bg-[#f5f5f3] dark:bg-[#1a1a19]">
                    <span className="text-3xl text-[#b5b5b0] dark:text-[#3E3E3A]">
                        {event.name.charAt(0)}
                    </span>
                </div>
            )}

            <div className="flex flex-1 flex-col gap-3 p-4">
                <div className="flex items-start justify-between gap-2">
                    <h3 className="text-sm font-medium leading-tight text-[#1b1b18] dark:text-[#EDEDEC]">
                        {event.name}
                    </h3>
                    <span className="shrink-0 rounded-full bg-[#f5f5f3] px-2 py-0.5 text-xs font-medium text-[#706f6c] dark:bg-[#1a1a19] dark:text-[#A1A09A]">
                        {event.guest_count}{' '}
                        {event.guest_count === 1 ? 'guest' : 'guests'}
                    </span>
                </div>

                <p className="text-xs text-[#706f6c] dark:text-[#A1A09A]">
                    {formatDate(event.start_at, event.timezone)}
                </p>

                <div className="mt-auto flex flex-wrap items-center gap-1.5">
                    <span
                        className={`rounded-full px-2 py-0.5 text-xs font-medium ${
                            event.format === 'virtual'
                                ? 'bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300'
                                : event.format === 'hybrid'
                                  ? 'bg-purple-50 text-purple-700 dark:bg-purple-900/30 dark:text-purple-300'
                                  : 'bg-green-50 text-green-700 dark:bg-green-900/30 dark:text-green-300'
                        }`}
                    >
                        {formatBadge(event.format)}
                    </span>

                    {event.tags.map((tag) => (
                        <span
                            key={tag.name}
                            className="rounded-full bg-[#f5f5f3] px-2 py-0.5 text-xs text-[#706f6c] dark:bg-[#1a1a19] dark:text-[#A1A09A]"
                            style={
                                tag.color
                                    ? {
                                          backgroundColor:
                                              tag.color + '20',
                                          color: tag.color,
                                      }
                                    : undefined
                            }
                        >
                            {tag.name}
                        </span>
                    ))}
                </div>
            </div>
        </a>
    );
}

function SkeletonCard() {
    return (
        <div className="flex flex-col overflow-hidden rounded-lg border border-[#e3e3e0] bg-white shadow-sm dark:border-[#3E3E3A] dark:bg-[#161615]">
            <div className="aspect-video w-full animate-pulse bg-[#f5f5f3] dark:bg-[#1a1a19]" />
            <div className="flex flex-col gap-3 p-4">
                <div className="flex justify-between">
                    <div className="h-4 w-3/4 animate-pulse rounded bg-[#e3e3e0] dark:bg-[#3E3E3A]" />
                    <div className="h-4 w-12 animate-pulse rounded-full bg-[#e3e3e0] dark:bg-[#3E3E3A]" />
                </div>
                <div className="h-3 w-1/2 animate-pulse rounded bg-[#e3e3e0] dark:bg-[#3E3E3A]" />
                <div className="mt-auto flex gap-1.5">
                    <div className="h-5 w-16 animate-pulse rounded-full bg-[#e3e3e0] dark:bg-[#3E3E3A]" />
                </div>
            </div>
        </div>
    );
}

function Pagination({ events }: { events: PaginatedEvents }) {
    if (events.last_page <= 1) {
        return null;
    }

    return (
        <nav className="flex items-center justify-center gap-1">
            {events.links.map((link, i) => (
                <button
                    key={i}
                    disabled={!link.url || link.active}
                    onClick={() => {
                        if (link.url) {
                            router.visit(link.url, {
                                preserveState: true,
                                preserveScroll: true,
                            });
                        }
                    }}
                    className={`rounded px-3 py-1.5 text-sm ${
                        link.active
                            ? 'bg-[#1b1b18] text-white dark:bg-[#EDEDEC] dark:text-[#1b1b18]'
                            : link.url
                              ? 'text-[#706f6c] hover:bg-[#f5f5f3] dark:text-[#A1A09A] dark:hover:bg-[#1a1a19]'
                              : 'cursor-not-allowed text-[#b5b5b0] dark:text-[#3E3E3A]'
                    }`}
                    dangerouslySetInnerHTML={{ __html: link.label }}
                />
            ))}
        </nav>
    );
}

export default function EventsIndex({
    events,
    countries,
    tags,
    formats,
    filters,
}: Props) {
    function applyFilter(key: string, value: string | null) {
        const query: Record<string, string> = {};

        const next = { ...filters, [key]: value };

        if (next.country) query.country = next.country;
        if (next.tag) query.tag = next.tag;
        if (next.format) query.format = next.format;

        router.get(
            index.url({ query }),
            {},
            { preserveState: true, preserveScroll: true },
        );
    }

    return (
        <>
            <Head title="Luma Events" />

            <div className="min-h-screen bg-[#FDFDFC] p-6 text-[#1b1b18] lg:p-8 dark:bg-[#0a0a0a] dark:text-[#EDEDEC]">
                <div className="mx-auto max-w-6xl">
                    <div className="mb-8">
                        <Link
                            href="/"
                            className="mb-4 inline-block text-sm text-[#706f6c] hover:text-[#1b1b18] dark:text-[#A1A09A] dark:hover:text-[#EDEDEC]"
                        >
                            &larr; Back
                        </Link>
                        <h1 className="text-2xl font-semibold">
                            Luma Events
                        </h1>
                        <p className="mt-1 text-sm text-[#706f6c] dark:text-[#A1A09A]">
                            Browse events sorted by popularity
                        </p>
                    </div>

                    <div className="mb-6 flex flex-wrap items-center gap-3">
                        <select
                            value={filters.country ?? 'all'}
                            onChange={(e) =>
                                applyFilter('country', e.target.value)
                            }
                            className="rounded-lg border border-[#e3e3e0] bg-white px-3 py-2 text-sm shadow-sm dark:border-[#3E3E3A] dark:bg-[#161615]"
                        >
                            <option value="all">All Countries</option>
                            {countries.map((c) => (
                                <option key={c.code} value={c.code}>
                                    {c.name}
                                </option>
                            ))}
                        </select>

                        <select
                            value={filters.tag ?? ''}
                            onChange={(e) =>
                                applyFilter(
                                    'tag',
                                    e.target.value || null,
                                )
                            }
                            className="rounded-lg border border-[#e3e3e0] bg-white px-3 py-2 text-sm shadow-sm dark:border-[#3E3E3A] dark:bg-[#161615]"
                        >
                            <option value="">All Tags</option>
                            {tags.map((t) => (
                                <option key={t.name} value={t.name}>
                                    {t.name}
                                </option>
                            ))}
                        </select>

                        <select
                            value={filters.format ?? ''}
                            onChange={(e) =>
                                applyFilter(
                                    'format',
                                    e.target.value || null,
                                )
                            }
                            className="rounded-lg border border-[#e3e3e0] bg-white px-3 py-2 text-sm shadow-sm dark:border-[#3E3E3A] dark:bg-[#161615]"
                        >
                            <option value="">All Formats</option>
                            {formats.map((f) => (
                                <option key={f} value={f}>
                                    {formatBadge(f)}
                                </option>
                            ))}
                        </select>
                    </div>

                    <Deferred
                        data="events"
                        fallback={
                            <div className="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                                {Array.from({ length: 6 }).map((_, i) => (
                                    <SkeletonCard key={i} />
                                ))}
                            </div>
                        }
                    >
                        <EventGrid events={events} />
                    </Deferred>
                </div>
            </div>
        </>
    );
}

function EventGrid({
    events,
}: {
    events?: PaginatedEvents;
}) {
    if (!events || events.data.length === 0) {
        return (
            <div className="py-12 text-center text-sm text-[#706f6c] dark:text-[#A1A09A]">
                No events found matching your filters.
            </div>
        );
    }

    return (
        <div className="space-y-8">
            <div className="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                {events.data.map((event) => (
                    <EventCard key={event.api_id} event={event} />
                ))}
            </div>

            <Pagination events={events} />
        </div>
    );
}
