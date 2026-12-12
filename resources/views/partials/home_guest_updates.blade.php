@php
    $scheduledEvents = array_filter($upcomingEvents, fn ($event) => $event['status'] === 'Upcoming');
    $ongoingEvents = array_filter($upcomingEvents, fn ($event) => $event['status'] === 'Ongoing');
    $calendarUrl = route('events', ['focus' => 'calendar']);
    $campusNews = array_filter($recentEvents, fn ($event) => !empty($event['source_url']));
@endphp
<section id="announcements" class="guest-campus" data-nav-tone="light" aria-labelledby="guestNewsTitle">
  <div class="guest-campus-container">
    <div class="guest-campus-main">
      <section class="guest-news" aria-labelledby="guestNewsTitle">
        <header class="guest-section-heading">
          <h2 id="guestNewsTitle">Latest News &amp; Updates</h2>
          <a class="guest-calendar-jump" href="{{ route('home', ['focus' => 'events']) }}" data-scroll-to="events">See calendar <i data-lucide="arrow-down" aria-hidden="true"></i></a>
        </header>
        <div class="guest-news-list">
          @forelse ($campusNews as $index => $event)
            @php($eventIndex = count($upcomingEvents) + $index)
            <article class="guest-campus-card guest-news-card event-card" data-idx="{{ $eventIndex }}" data-event-id="{{ (int) $event['event_id'] }}">
              <button type="button" class="guest-campus-row event-peek-trigger" aria-haspopup="dialog" aria-controls="eventPeek" aria-label="View recap: {{ $event['title'] }}" aria-describedby="guestNewsDate{{ $index }}">
                <span class="guest-campus-date" aria-hidden="true">
                  <strong>{{ format_date($event['event_date'], 'j') }}</strong>
                  <span>{{ format_date($event['event_date'], 'M') }}</span>
                </span>
                <span class="guest-campus-copy">
                  <strong class="guest-campus-title">{{ $event['title'] }}</strong>
                  <time class="guest-campus-meta" id="guestNewsDate{{ $index }}" datetime="{{ $event['event_date'] }}">{{ $eventsForJs[$eventIndex]['date'] }}</time>
                </span>
                <i data-lucide="chevron-right" aria-hidden="true"></i>
              </button>
            </article>
          @empty
            <p class="guest-event-empty">No public updates yet.</p>
          @endforelse
        </div>
      </section>

      <section id="events" class="guest-events" aria-labelledby="guestEventsTitle">
        <header class="guest-section-heading">
          <h2 id="guestEventsTitle">Cultural Calendar</h2>
        </header>
        @if ($scheduledEvents || $ongoingEvents)
          <div class="guest-calendar-list">
            @foreach ($scheduledEvents + $ongoingEvents as $index => $event)
              <article class="guest-campus-card guest-calendar-card event-card" data-idx="{{ $index }}" data-event-id="{{ (int) $event['event_id'] }}">
                <button type="button" class="guest-campus-row event-peek-trigger" aria-haspopup="dialog" aria-controls="eventPeek" aria-label="View details: {{ $event['title'] }}" aria-describedby="guestCalendarMeta{{ $index }}">
                  <span class="guest-campus-date" aria-hidden="true">
                    <strong>{{ format_date($event['event_date'], 'j') }}</strong>
                    <span>{{ format_date($event['event_date'], 'M') }}</span>
                  </span>
                  <span class="guest-campus-copy">
                    <strong class="guest-campus-title">{{ $event['title'] }}</strong>
                    <span id="guestCalendarMeta{{ $index }}" class="guest-campus-meta">
                      <span class="guest-event-state">{{ $event['status'] === 'Ongoing' ? 'Happening now' : 'Upcoming' }}</span>
                      <span>
                        <time datetime="{{ $event['event_date'] }}">{{ $eventsForJs[$index]['date'] }}</time>
                        @if (!empty($event['event_time']))
                          &middot; {{ format_date($event['event_time'], 'g:i A') }}
                        @endif
                        &middot; {{ str_starts_with($event['location'] ?? '', 'Online ') ? 'Online' : \App\Services\EventSchedule::campusLabel($event) }}
                      </span>
                    </span>
                  </span>
                  <i data-lucide="chevron-right" aria-hidden="true"></i>
                </button>
              </article>
            @endforeach
          </div>
        @else
          <p class="guest-event-empty">No ongoing or upcoming events.</p>
        @endif
        <a class="guest-calendar-link" href="{{ $calendarUrl }}">
          View all events
          <i data-lucide="arrow-right" aria-hidden="true"></i>
        </a>
      </section>
    </div>
  </div>
</section>
