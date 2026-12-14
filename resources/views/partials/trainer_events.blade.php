@if (request()->filled('session_id'))
  @include('partials.training_workspace')
@else
  <section class="ar-panel ar-box" aria-labelledby="trainerEventsTitle">
    <header class="ar-head">
      <div class="ar-check">
        <span class="ar-icon"><i data-lucide="calendar-days"></i></span>
        <div><small>Events</small><h2 id="trainerEventsTitle">Group training</h2>
          <p>Schedule a training for your assigned members. Their names are added to the roster automatically.</p>
        </div>
      </div>
      @if ($groups->isNotEmpty())
        <button type="button" class="ar-btn" data-toggle-session aria-expanded="{{ $sessions->isEmpty() ? 'true' : 'false' }}" aria-controls="newTraining"><i data-lucide="plus"></i> Create event</button>
      @endif
    </header>
  @if ($groups->isNotEmpty())
    <form class="ar-inset ar-stack" method="post" id="newTraining" action="{{ route('training.create') }}" @if ($sessions->isNotEmpty()) hidden @endif>
      @csrf
      <label>Event type<select name="event_type"><option>Training</option></select></label>
      <div class="ar-fields">
        <label>Training title<input name="title" maxlength="120" placeholder="Session name" required></label>
        <label>Venue<input name="venue" maxlength="160" placeholder="Room or location" required></label>
      </div>
      <label>Active RPAG group
        <select name="group" required>
          <option value="">Select a roster</option>
          @include('partials.training_groups')
        </select>
      </label>
      <div class="ar-fields schedule">
        <label>Session date<input type="date" name="session_date" required value="{{ today()->toDateString() }}"></label>
        <label>Start (PHT)<input type="time" name="starts_at" required></label>
        <label>End (PHT)<input type="time" name="ends_at" required></label>
        <label>Break (min)<input type="number" min="0" max="720" name="break_minutes" value="0" required></label>
      </div>
      <div class="ar-actions"><button class="ar-btn">Create training &amp; roster</button><p>Visible to this group only. No RSVP needed.</p></div>
    </form>
  @else
    <p class="ar-note">No active group assigned. Ask OCA to check your RPAG member assignments.</p>
  @endif
  </section>
  <div class="ar-training-list">
    @foreach ($trainingEvents as $eventCard)
      @include('partials.training_event_card')
    @endforeach
  </div>
@endif
