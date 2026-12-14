@php
    $music = ($videoFindings['discipline'] ?? 'Dance') !== 'Dance';
    $criteria = \App\Services\AuditionIntelligenceService::performanceRubric($music);
    $driveUrl = $videoDoc ? null : $driveUrl;
    $seekUrl = fn ($seconds) => $driveUrl
        ? $driveUrl.(str_contains($driveUrl, '?') ? '&' : '?').'t='.(int) $seconds.'s'
        : $videoUrl.'#t='.$seconds;
    $observations = collect($videoFindings['observations'] ?? [])
        ->sortBy(fn ($observation) => (float) $observation['timestampSeconds'])
        ->groupBy(fn ($observation) => (string) $observation['timestampSeconds']);
    $audio = $videoFindings['audioEvidence'] ?? null;
    $danceRhythm = $videoFindings['danceRhythm'] ?? null;
    $routineChecks = $videoFindings['routineChecks'] ?? [];
    $hasAudioDetails = !empty($audio['cueChecks']) || !empty($audio['pitchChecks']) || ($videoUrl && !empty($audio['attacks']));
    $videoStatus = $intelligence['video_status'] ?? 'Awaiting evidence';
    $pending = $videoStatus === \App\Jobs\ReviewAuditionVideo::PENDING;
    $statusLabel = match (true) {
        $pending => 'AI review pending',
        $videoStatus === \App\Services\AuditionScore::COMPLETE && count($suggestions) === count($criteria) => 'Automatic rating complete',
        count($suggestions) === count($criteria) => 'Previous AI assessment',
        !empty($suggestions) => 'Partial AI review',
        $videoStatus === 'Needs Better Evidence' => 'Video could not be read',
        default => 'Scoring unavailable',
    };
@endphp

<div class="evidence-report">
  <div class="evidence-report-summary">
    <div>
      <span class="evidence-meta">{{ $music ? 'Music performance' : 'Dance video' }}
        @isset($intelligence['video_duration_seconds']) &middot; {{ number_format($intelligence['video_duration_seconds'], 1) }} s @endisset
      </span>
      <h4>{{ $statusLabel }}</h4>
      @if (!empty($videoFindings['processingError']))
        <p class="evidence-meta">{{ $videoFindings['processingError'] }} OCA can check the source and retry scoring.</p>
      @elseif ($pending)
        <p class="evidence-meta">You can score the video now or refresh the page later for AI suggestions.</p>
      @elseif ($videoStatus === 'Needs Better Evidence')
        <p class="evidence-meta">Check the video evidence before scoring.</p>
      @elseif (empty($suggestions))
        <p class="evidence-meta">AI scores are unavailable. Use the video to score each criterion.</p>
      @elseif (count($suggestions) < count($criteria))
        <p class="evidence-meta">AI suggestions for {{ count($suggestions) }} of {{ count($criteria) }} criteria. Use the video to complete the rubric.</p>
      @elseif (!($showEvidenceScores ?? true))
        <p class="evidence-meta">Latest AI total <strong>{{ round(array_sum($suggestions), 2) }}/100</strong></p>
      @endif
      @if ($danceRhythm)
        <p class="evidence-meta">{{ $danceRhythm['status'] }}
          @isset($danceRhythm['alignedMotionCount'])
            &middot; estimated pulse {{ $danceRhythm['tempoBpm'] }} BPM
            &middot; {{ $danceRhythm['alignedMotionCount'] }} of {{ $danceRhythm['motionEventCount'] }} movement peaks within 50 ms
            {{ $danceRhythm['subdivisions'] === 2 ? 'of a beat or supported subdivision' : 'of a beat' }}
          @elseif (isset($danceRhythm['tempoBpm']))
            &middot; about {{ $danceRhythm['tempoBpm'] }} BPM &middot; {{ $danceRhythm['beatCount'] }} beats
          @endisset
        </p>
      @endif
      @isset($danceRhythm['accentAlignment'])
        <p class="evidence-meta">
          {{ $danceRhythm['accentAlignment']['stable']
            ? 'Movement response to audible accents passed the ±50 ms alignment check.'
            : 'Musicality is unavailable. The movement-to-accent estimate varied under the ±50 ms alignment check.' }}
        </p>
      @endisset
      @isset($videoFindings['verifiedPerformanceStartSeconds'])
        <p class="evidence-meta">Preparation before {{ number_format($videoFindings['verifiedPerformanceStartSeconds'], 1) }} seconds was excluded.</p>
      @endisset
    </div>
    @isset($videoFindings['confidence'])
      <div class="evidence-confidence"><strong>{{ $videoFindings['confidence'] }}%</strong><small>Model confidence</small></div>
    @endisset
  </div>

  @if ($videoUrl && empty($inlineTrainerReview))
    <a href="{{ $videoUrl }}" target="_blank" rel="noopener">Watch submitted video</a>
  @endif

  @if ($suggestions && ($showEvidenceScores ?? true))
    <section class="evidence-score-section" aria-label="AI scores">
      <div class="evidence-section-heading">
        <h4>AI scores</h4>
        @if (count($suggestions) === count($criteria))
          <span class="evidence-meta">Total {{ round(array_sum($suggestions), 2) }}/100</span>
        @endif
      </div>
      <dl class="evidence-score-list">
        @foreach ($criteria as $criterion => $criterionLabel)
          <div @class(['has-suggestion' => isset($suggestions[$criterion])])>
            <dt>{{ $criterionLabel }}</dt><dd>{{ isset($suggestions[$criterion]) ? $suggestions[$criterion].'/20' : 'No score' }}</dd>
          </div>
        @endforeach
      </dl>
    </section>
  @endif

  @if ($observations->isNotEmpty())
    <section class="evidence-observations" aria-label="Timestamped observations">
      <h4>Timestamped observations</h4>
      <ol>
        @foreach ($observations as $seconds => $group)
          @php
              $hundredths = (int) round((float) $seconds * 100);
              $timestamp = gmdate('i:s', intdiv($hundredths, 100)).sprintf('.%02d', $hundredths % 100);
          @endphp
          <li>
            @if ($videoUrl)
              <a class="evidence-timecode" href="{{ $seekUrl($seconds) }}" @if (!$driveUrl) data-video-time="{{ $seconds }}" @endif target="_blank" rel="noopener" aria-label="Play at {{ $timestamp }}">{{ $timestamp }}</a>
            @else
              <span class="evidence-timecode">{{ $timestamp }}</span>
            @endif
            <dl class="evidence-observation-notes">
              @foreach ($group as $observation)
                <div>
                  <dt>{{ $criteria[$observation['criterion']] ?? ucfirst(str_replace('_', ' ', $observation['criterion'])) }}</dt>
                  <dd>{{ $observation['evidence'] }}</dd>
                </div>
              @endforeach
            </dl>
          </li>
        @endforeach
      </ol>
    </section>
  @elseif (!$suggestions)
    <p class="evidence-meta">Review the submitted video to record your assessment.</p>
  @endif

  @if (!empty($videoFindings['callCriteria']) || !empty($videoFindings['limitations']) || !empty($videoFindings['summary']) || $routineChecks)
    <section class="evidence-context" aria-label="Review guidance">
      <h4>{{ empty($videoFindings['callCriteria']) ? 'Review guidance' : 'OCA call criteria' }}</h4>
      @if (!empty($videoFindings['callCriteria']))<p>{{ $videoFindings['callCriteria'] }}</p>@endif
      @if ($routineChecks)
        <ul class="evidence-check-list">
          @foreach ($routineChecks as $cue)
            <li>
              <strong>{{ $cue['cue'] }}</strong>
              @if ($videoUrl)
                <a class="evidence-timecode" href="{{ $seekUrl($cue['timestampSeconds']) }}" @if (!$driveUrl) data-video-time="{{ $cue['timestampSeconds'] }}" @endif target="_blank" rel="noopener">{{ gmdate('i:s', (int) $cue['timestampSeconds']) }}</a>
              @endif
              <p>{{ $cue['finding'] }}</p>
            </li>
          @endforeach
        </ul>
      @endif
      @if (!empty($videoFindings['limitations']))<p class="evidence-meta">{{ $videoFindings['limitations'] }}</p>@endif
      @if (!empty($videoFindings['summary']))<p class="evidence-meta">{{ $videoFindings['summary'] }}</p>@endif
    </section>
  @endif

  @if ($audio)
    <section class="evidence-audio" aria-label="Audio checks">
      <div class="evidence-section-heading">
        <h4>Audio checks</h4>
        <span class="evidence-meta">{{ $audio['status'] }} &middot; {{ $audio['analyzedSeconds'] }} s checked</span>
      </div>
      @if ($hasAudioDetails)
        <ul class="evidence-check-list">
          @foreach ($audio['cueChecks'] ?? [] as $cue)
            <li>
              <strong>{{ $cue['cue'] }}</strong> &middot; expected at {{ $cue['timestampSeconds'] }} s
              @if ($cue['detectedSeconds'] !== null && $videoUrl)
                <p>Closest volume change <a class="evidence-timecode" href="{{ $seekUrl($cue['detectedSeconds']) }}" @if (!$driveUrl) data-video-time="{{ $cue['detectedSeconds'] }}" @endif target="_blank" rel="noopener">{{ $cue['detectedSeconds'] }} s</a> ({{ $cue['offsetMs'] }} ms from cue).</p>
              @else
                <p>No matching marker within half a second. Listen to confirm the entry.</p>
              @endif
            </li>
          @endforeach
          @foreach ($audio['pitchChecks'] ?? [] as $pitch)
            <li>
              <strong>Expected {{ $pitch['note'] }}</strong> at {{ $pitch['timestampSeconds'] }} s
              <p>@if ($pitch['frequencyHz']) Detected periodic tone {{ $pitch['frequencyHz'] }} Hz ({{ $pitch['differenceCents'] }} cents from target). @else Pitch unclear. @endif Listen to the original to identify the voice or instrument.</p>
            </li>
          @endforeach
        </ul>
        @if ($videoUrl && !empty($audio['attacks']))
          <div class="evidence-volume">
            <h5>Volume changes</h5>
            <p class="evidence-meta">Markers may include accompaniment or room noise.</p>
            <div class="evidence-volume-links">
              @foreach ($audio['attacks'] as $seconds)
                <a class="evidence-timecode" href="{{ $seekUrl($seconds) }}" @if (!$driveUrl) data-video-time="{{ $seconds }}" @endif target="_blank" rel="noopener">{{ number_format($seconds, 2) }} s</a>
              @endforeach
            </div>
          </div>
        @endif
      @endif
    </section>
  @endif
</div>
