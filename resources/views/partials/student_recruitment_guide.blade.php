<section id="audition-calls" class="student-open-calls" aria-labelledby="studentOpenCallsTitle">
  <header>
    <h3 id="studentOpenCallsTitle">Audition calls</h3>
    @if ($publishedAuditionCalls)
      <span class="student-call-status is-open">{{ count($publishedAuditionCalls) }} open</span>
    @endif
  </header>
  <button type="button" data-tab-link="support" data-jump="myEligibility" class="ar-benefit-link">Benefits &amp; eligibility <i data-lucide="arrow-right"></i></button>
  @if ($visibleAuditionCalls)
    @include('partials.student_post_order', ['field' => 'call_order', 'scope' => 'audition calls', 'order' => $callOrder, 'tab' => 'applications', 'anchor' => 'audition-calls'])
    <p class="student-calls-note">You can apply to more than one group. Each group has its own audition and decision.</p>
    <p class="student-calls-note">Qualified RPAG members can apply for a stipend of ₱60 per verified hour after two consecutive active semesters, subject to academic eligibility, approval, and available funds.</p>
    @include('partials.audition_applicant_guidance')
    <ul class="student-call-list">
      @foreach ($visibleAuditionCalls as $call)
        @php
          $existing = $applicationsByCall[$call['audition_call_id']] ?? null;
          $open = audition_call_accepts_registration($call);
          $schedule = implode(' · ', array_filter([format_date($call['audition_at'], 'M j, Y · g:i A'), $call['venue']]));
          $registrationOpens = format_date($call['registration_opens_at'], 'M j, Y · g:i A');
          $registrationCloses = format_date($call['registration_closes_at'], 'M j, Y · g:i A');
        @endphp
        <li class="student-call-card">
          <div class="student-call-meta">
            <span>{{ $call['rpag_group'] ? $call['rpag_group'].' · ' : '' }}{{ $call['call_code'] }}</span>
            <span @class(['student-call-status', 'is-open' => $open])>{{ $open ? 'Open' : 'Upcoming' }}</span>
          </div>
          <h4>{{ $call['title'] }}</h4>
          <p class="student-call-time"><i data-lucide="calendar-days" aria-hidden="true"></i><span>{{ $schedule ?: 'Schedule to be announced' }}</span></p>
          @if (!$open && $registrationOpens)
            <p class="student-call-registration">Registration opens {{ $registrationOpens }}</p>
          @endif
          @if ($registrationCloses)
            <p class="student-call-registration">Application deadline {{ $registrationCloses }}</p>
          @endif
          @if (!empty($call['selection_criteria']))
            <details class="audition-guidance"><summary>What the evaluators look for</summary><p>{{ $call['selection_criteria'] }}</p></details>
          @endif
          @if ($existing)
            <button type="button" class="view-app-btn student-text-action" data-app="{{ $existing['application_id'] }}">View my application</button>
          @elseif ($open)
            @if (isset($auditionTimes[$call['audition_at']]))
              <p class="student-call-conflict">Another audition you applied for starts at this time.</p>
            @endif
            <button type="button" class="student-text-action" data-apply-call="{{ $call['audition_call_id'] }}">Apply for this call</button>
          @endif
        </li>
      @endforeach
    </ul>
    <p class="student-call-timezone">All times shown in Philippine time.</p>
  @else
    <div class="student-calls-empty">
      <span class="student-call-icon"><i data-lucide="calendar-days" aria-hidden="true"></i></span>
      <div>
        <strong>No open auditions</strong>
        <p>New audition calls will appear here when OCA posts them.</p>
      </div>
    </div>
    @include('partials.audition_applicant_guidance')
  @endif
</section>
