<section id="myEligibility" class="ar-panel ar-box" tabindex="-1" aria-labelledby="eligibilityHeading">
  <header class="ar-head">
    <div><h2 id="eligibilityHeading"><i data-lucide="badge-check" aria-hidden="true"></i> Benefits &amp; Eligibility</h2>
      <p>Choose a benefit to see what you have on file and what you still need.</p></div>
    <span class="ar-pill {{ $hasActiveRpagMembership ? 'good' : 'neutral' }}">{{ $studentRoleLabel }}</span>
  </header>
  @include('partials.student_benefits_guide')
  <div class="ar-columns ar-benefits" data-benefits>
    <div class="ar-stack">
      <h3>Benefits</h3>
      @foreach ($benefitChecklist as $code => $benefit)
        <button type="button" class="ar-choice" aria-controls="eligible-{{ $code }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
          <span class="ar-icon"><i data-lucide="{{ $benefit['icon'] }}"></i></span>
          <span><strong>{{ $benefit['title'] }}</strong><span>{{ $benefit['summary'] }}</span><b>{{ $benefit['status'] }}</b></span>
          <i data-lucide="chevron-right"></i>
        </button>
      @endforeach
    </div>
    <div class="ar-inset" aria-live="polite">
      @foreach ($benefitChecklist as $code => $benefit)
        <div id="eligible-{{ $code }}" class="ar-stack" tabindex="-1" @if (!$loop->first) hidden @endif>
          <div><small>Eligibility</small><h3>{{ $benefit['title'] }}</h3>
          @if ($benefit['app'])<p>{{ $benefit['app']['application_code'] }} · {{ $benefit['app']['status'] }}</p>@endif</div>
          @foreach ($benefit['checks'] as $check)
            <div class="ar-check">
              <span class="ar-pill {{ $check['pass'] ? 'good' : 'wait' }}">{{ match ($check['pass']) { true => 'On file', false => 'Not met', null => 'Review' } }}</span>
              <div><strong>{{ $check['label'] }}</strong><p>{{ $check['detail'] }}</p></div>
            </div>
          @endforeach
          <div class="ar-actions">
            @if ($benefit['blocked'])
              <button type="button" class="ar-btn" data-tab-link="applications" data-jump="audition-calls">Find an audition <i data-lucide="arrow-right"></i></button>
            @elseif ($code === 'support')
              @if ($eligibleExcuseEvents)
                <button type="button" class="ar-btn" data-tab-link="support" data-jump="myClassRequests">Class excuse requests</button>
              @else
                <a class="ar-btn" href="{{ route('events') }}">Find an event</a>
              @endif
            @else
              @if ($benefit['app'])
                <button type="button" class="ar-btn" data-tab-link="applications">My applications</button>
              @else
                <button type="button" class="ar-btn" data-benefit-apply="{{ $code }}">View application</button>
              @endif
              @if ($code !== 'bantog_recognition')
                <button type="button" class="ar-btn soft" data-tab-link="rpag" data-jump="myTraining">Training history</button>
              @endif
            @endif
          </div>
        </div>
      @endforeach
    </div>
  </div>
  <p class="ar-note">These checks reflect your latest records. OCA verifies the requirements and decides each application.</p>
</section>
