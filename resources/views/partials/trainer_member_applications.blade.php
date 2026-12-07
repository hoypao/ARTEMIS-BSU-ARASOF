@php
    $assignedIds = array_map('intval', array_column($auditionApplications, 'application_id'));
    $memberStatuses = array_unique(array_column($memberApplications, 'status'));
    sort($memberStatuses);
@endphp
<section class="trainer-member-register trainer-module-surface" aria-labelledby="memberApplicationsTitle">
  <x-trainer-module-heading icon="files" heading-id="memberApplicationsTitle" title="Member applications"
    description="Track your RPAG members’ applications and send endorsements to OCA when required." />
  @if ($memberApplications)
    <div class="member-register-header">
      <div class="trainer-segmented" role="group" aria-label="Endorsement queue">
        <button type="button" data-member-filter="all" aria-pressed="true">All <span>{{ count($memberApplications) }}</span></button>
        <button type="button" data-member-filter="action" aria-pressed="false">Needs endorsement <span>{{ $pendingEndorsementCount }}</span></button>
      </div>
      <div class="member-register-controls">
        <label class="workspace-search" for="memberApplicationSearch">
          <i data-lucide="search" aria-hidden="true"></i>
          <input type="search" id="memberApplicationSearch" placeholder="Search name or reference" aria-label="Search member applications">
        </label>
        <select id="memberApplicationStatus" aria-label="Filter member applications by status">
          <option value="">All statuses</option>
          @foreach ($memberStatuses as $status)
            <option value="{{ $status }}">{{ $status }}</option>
          @endforeach
        </select>
      </div>
      <p id="memberApplicationCount" aria-live="polite">{{ count($memberApplications) }} {{ count($memberApplications) === 1 ? 'application' : 'applications' }}</p>
    </div>
  @endif
  @if (!$memberApplications)
    <div class="workspace-empty">Your RPAG members haven’t submitted any applications yet.</div>
  @else
    <div class="overflow-x-auto">
      <table class="member-register-table" aria-labelledby="memberApplicationsTitle">
        <thead>
          <tr>
            <th scope="col">Member</th><th scope="col">Application</th><th scope="col">Status</th>
            <th scope="col">Endorsement</th><th scope="col"><span class="sr-only">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($memberApplications as $app)
            @php
                $memberName = trim($app['first_name'] . ' ' . $app['last_name']);
                $appId = (int) $app['application_id'];
                $assignedAudition = in_array($appId, $assignedIds, true);
                $final = in_array($app['status'], ['Approved', 'Rejected'], true);
                $stages = application_progress_stages($app['type_code']);
                $stage = max(1, min(count($stages), (int) $app['current_stage']));
                $endorsement = match (true) {
                    !$app['requires_endorsement'] => 'Not required',
                    $app['endorsed'] => 'Endorsed',
                    $app['can_endorse'] => 'Awaiting endorsement',
                    $final => 'Closed',
                    $app['status'] === 'Incomplete' => 'Waiting for correction',
                    default => 'Unavailable',
                };
            @endphp
            <tr id="trainer-member-application-{{ $appId }}" data-member-row data-status="{{ $app['status'] }}" data-needs-endorsement="{{ $app['can_endorse'] ? 'yes' : 'no' }}">
              <td data-label="Member"><strong>{{ $memberName }}</strong></td>
              <td data-label="Application"><span class="member-register-cell"><strong>{{ $app['application_code'] }}</strong><small>{{ $app['type_name'] }}</small></span></td>
              <td data-label="Status">{!! status_badge_html($app['status']) !!}</td>
              <td data-label="Endorsement">
                <span class="member-register-cell">
                  <span @class(['member-endorsement', 'is-action' => $app['can_endorse'], 'is-endorsed' => $app['requires_endorsement'] && $app['endorsed']])>{{ $endorsement }}</span>
                  @if ($app['requires_endorsement'] && $app['endorsed'] && $app['endorsed_at'])
                    <small>{{ format_date($app['endorsed_at']) }}</small>
                  @endif
                </span>
              </td>
              <td data-label="">
                <button type="button" class="review-toggle{{ $app['can_endorse'] ? ' is-action' : '' }}" data-dialog-open aria-haspopup="dialog"
                  aria-controls="{{ $assignedAudition ? 'auditionReview' : 'memberApplicationDetails' }}{{ $appId }}"
                  aria-label="{{ $app['can_endorse'] ? 'Review endorsement' : 'View details' }} for {{ $app['application_code'] }}">{{ $app['can_endorse'] ? 'Review endorsement' : 'View details' }} <i data-lucide="arrow-up-right" aria-hidden="true"></i></button>
              </td>
            </tr>
            @unless ($assignedAudition)
              @push('trainerDialogs')
                <dialog id="memberApplicationDetails{{ $appId }}" class="trainer-dialog reference-dialog member-application-dialog" aria-labelledby="memberApplicationTitle{{ $appId }}" data-application-type="{{ $app['type_code'] }}">
                  <header class="dialog-heading member-dialog-heading">
                    <span class="trainer-module-icon"><i data-lucide="file-text" aria-hidden="true"></i></span>
                    <div><p>{{ $app['type_name'] }} &middot; {{ $app['application_code'] }}</p><h2 id="memberApplicationTitle{{ $appId }}">{{ $memberName }}</h2></div>
                    <button type="button" data-dialog-close aria-label="Close application details"><i data-lucide="x" aria-hidden="true"></i></button>
                  </header>
                  <div class="member-application-body">
                    @if ((int) session('trainer_endorsement_result') === $appId && $flashSuccess)
                      <p class="trainer-endorsement-feedback" role="status">{{ $flashSuccess }}</p>
                    @elseif ((int) session('trainer_endorsement_retry') === $appId && $flashError)
                      <p class="trainer-correction-reason" role="alert">{{ $flashError }}</p>
                    @endif
                    <dl class="member-application-facts">
                      <div><dt>Status</dt><dd>{!! status_badge_html($app['status']) !!}</dd></div>
                      @if ($app['submitted_at'])
                        <div><dt>Submitted</dt><dd>{{ format_date($app['submitted_at']) }}</dd></div>
                      @endif
                    </dl>
                    @include('partials.application_review_progress', [
                        'progressStage' => $stage,
                        'progressStatus' => $app['status'],
                        'progressTotal' => count($stages),
                    ])
                    @if ($final && $app['decision_reference'])
                      <section class="member-detail-endorsement" aria-label="Recorded decision">
                        <h3>Recorded decision</h3>
                        <p>{{ $app['decision_authority'] }} &middot; {{ $app['decision_reference'] }}@if ($app['decision_date']) &middot; {{ format_date($app['decision_date']) }}@endif</p>
                      </section>
                    @endif
                    <section class="member-detail-endorsement{{ $app['can_endorse'] ? ' is-action' : '' }}" aria-labelledby="memberEndorsementTitle{{ $appId }}">
                      <h3 id="memberEndorsementTitle{{ $appId }}">Trainer endorsement</h3>
                      @if ($app['can_endorse'])
                        <p>{{ $app['type_code'] === 'external_invitation' ? 'Send your recommendation to OCA for the external participation decision.' : 'Send your endorsement notes with this application for OCA review.' }}</p>
                        <form method="POST" action="{{ route('trainer.endorse') }}" class="trainer-mutation-form member-endorsement-form">
                          <input type="hidden" name="csrf_token" value="{{ csrf_token() }}">
                          <input type="hidden" name="application_id" value="{{ $appId }}">
                          <label for="endorsementNote{{ $appId }}">Note <small>(optional)</small></label>
                          <textarea id="endorsementNote{{ $appId }}" name="note" maxlength="1000" rows="3">{{ (int) session('trainer_endorsement_retry') === $appId ? old('note') : '' }}</textarea>
                          <button type="submit" data-loading-label="Endorsing..." class="workspace-action">Endorse application</button>
                        </form>
                      @else
                        <p>{{ $endorsement }}@if ($app['requires_endorsement'] && $app['endorsed_at']) &middot; {{ format_date($app['endorsed_at']) }}@endif</p>
                        @if ($final && $app['type_code'] === 'external_invitation' && $app['status'] === 'Approved')
                          <p>Coordinate with OCA on preparation for the approved participation.</p>
                        @elseif ($final && $app['requires_endorsement'] && !$app['endorsed'])
                          <p>OCA has recorded the final outcome.</p>
                        @elseif ($app['status'] === 'Incomplete' && !$app['endorsed'] && $app['requires_endorsement'])
                          <p>The student needs to submit the requested corrections before endorsement can continue.</p>
                        @elseif ($app['endorsed'] && !$final)
                          <p>OCA can review your endorsement with this application.</p>
                        @endif
                        @if ($app['requires_endorsement'] && $app['endorsement_note'])
                          <p class="member-endorsement-note">{{ $app['endorsement_note'] }}</p>
                        @endif
                      @endif
                    </section>
                  </div>
                </dialog>
              @endpush
            @endunless
          @endforeach
        </tbody>
      </table>
    </div>
    <p id="memberSearchEmpty" class="workspace-empty" hidden>No member applications match your search and status filter.</p>
  @endif
</section>
