<?php
$publishedCount = count(array_filter($calls, fn ($c) => $c['status'] === 'Published'));
$registrationTime = now()->getTimestamp();
$acceptingCount = count(array_filter($calls, fn ($c) => audition_call_accepts_registration($c, $registrationTime)));
$categoryNames = array_column($talentCategoriesList, 'name', 'category_id');
$preparationCount = count(array_filter($calls, fn ($c) => in_array($c['status'], ['Draft','Endorsed for Approval','Approved'], true)));
$totalApplicants = array_sum(array_map(fn ($c) => (int) $c['applicant_count'], $calls));
$statusStyles = ['Draft'=>['#F3F4F6','#4B5563'],'Endorsed for Approval'=>['#FEF3C7','#B45309'],'Approved'=>['#DBEAFE','#1D4ED8'],'Published'=>['#DCFCE7','#15803D'],'Rejected'=>['#FEE2E2','#B91C1C'],'Closed'=>['#E5E7EB','#374151']];
$statusLabels = ['Endorsed for Approval' => 'For OCA review', 'Approved' => 'Approved by OCA'];
$transitionMeta = [
    'Draft' => ['Revise as draft', 'Return the rejected call to preparation so its details can be corrected.', 'file-pen-line'],
    'Endorsed for Approval' => ['Submit for OCA review', 'Record why the audition call is ready for OCA review.', 'send'],
    'Approved' => ['Approve call', 'Record the OCA decision and retain the audit history.', 'badge-check'],
    'Rejected' => ['Reject call', 'Return the request with a documented reason for correction or closure.', 'circle-x'],
    'Published' => ['Publish recruitment', 'Make the approved call available to students during its registration window.', 'radio'],
    'Closed' => ['Close audition call', 'End applications and evaluator entries while preserving all existing records.', 'lock-keyhole'],
];
?>
<div class="admin-section admin-audition-calls hidden flex-col gap-6" data-section="audition-calls">
      <?php if ($m=flash_get('success')): ?><div class="flex items-center gap-2 p-3.5 rounded-xl text-sm border" style="background:#F0FDF4;color:#15803D;border-color:#DCFCE7;"><i data-lucide="check-circle" class="w-4 h-4"></i><?= e($m) ?></div><?php endif; ?>
      <?php if ($m=flash_get('error')): ?><div class="flex items-center gap-2 p-3.5 rounded-xl text-sm border" style="background:#FEF2F2;color:#B91C1C;border-color:#FEE2E2;"><i data-lucide="alert-circle" class="w-4 h-4"></i><?= e($m) ?></div><?php endif; ?>
      <section class="admin-page-hero">
        <div class="admin-page-hero-copy"><span class="admin-page-hero-icon"><i data-lucide="calendar-search"></i></span><div><span class="admin-page-eyebrow">Recruitment operations</span><h2>Audition calls and evaluation pipeline</h2><p>Create private drafts, document approval and publication, assign authorized evaluators, and preserve every controlled status transition.</p></div></div>
        <div class="admin-page-hero-side"><i data-lucide="list-checks"></i><span><strong><?= count($calls) ?> audition call<?= count($calls) === 1 ? '' : 's' ?></strong><?= $publishedCount ?> published · <?= $acceptingCount ?> accepting applications now</span></div>
      </section>
      <section class="applications-overview audition-overview" aria-label="Audition summary">
        <?php foreach ([['All calls',count($calls),'All recruitment records','calendar-days','is-blue'],['In preparation',$preparationCount,'Draft or awaiting publication','file-clock','is-amber'],['Published',$publishedCount,$acceptingCount.' open for registration','radio','is-green'],['Applicants',$totalApplicants,'Across all audition calls','users','is-violet']] as [$label,$value,$note,$icon,$tone]): ?>
        <article class="applications-metric"><span class="applications-metric-icon <?= e($tone) ?>"><i data-lucide="<?= e($icon) ?>"></i></span><div><strong><?= (int)$value ?></strong><span><?= e($label) ?></span><small><?= e($note) ?></small></div></article>
        <?php endforeach; ?>
      </section>
      <dialog id="auditionCreateDialog" class="audition-editor" aria-labelledby="auditionCreateTitle">
        <form method="POST" action="<?= e(APP_URL) ?>/admin/audition-calls/save" class="audition-editor-panel">
          <header class="audition-editor-head"><div class="event-editor-title"><span><i data-lucide="calendar-plus"></i></span><h3 id="auditionCreateTitle">Create audition</h3></div><button type="button" class="event-modal-close" data-close-audition aria-label="Close audition form"><i data-lucide="x"></i></button></header>
          <div class="audition-editor-body">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <section class="event-form-section" aria-labelledby="auditionIdentityHeading">
              <h4 id="auditionIdentityHeading" class="audition-editor-section-title">Audition details</h4>
              <div class="event-form-grid audition-editor-identity">
                <label><span>Audition title <em>Required</em></span><input name="title" required class="modern-input" placeholder="e.g. Dance troupe auditions"></label>
                <label><span>Talent / discipline <em>Required</em></span><select name="talent_category_id" required class="modern-input"><option value="">Select discipline</option><?php foreach($talentCategoriesList as $category): ?><option value="<?= (int)$category['category_id'] ?>"><?= e($category['name']) ?></option><?php endforeach; ?></select></label>
                <label><span>Performing group <em>Required</em></span><input name="rpag_group" required class="modern-input" placeholder="Name of the RPAG / group"></label>
              </div>
            </section>
            <section class="event-form-section" aria-labelledby="auditionScheduleHeading">
              <h4 id="auditionScheduleHeading" class="audition-editor-section-title">Schedule &amp; venue</h4>
              <div class="event-form-grid">
                <label><span>Registration opens</span><input type="datetime-local" name="registration_opens_at" class="modern-input"></label>
                <label><span>Registration closes</span><input type="datetime-local" name="registration_closes_at" class="modern-input"></label>
                <label class="event-form-wide"><span>Audition date &amp; time</span><input type="datetime-local" name="audition_at" class="modern-input"></label>
                <label class="event-form-wide"><span>Venue</span><input name="venue" class="modern-input" placeholder="Room or campus venue"></label>
              </div>
            </section>
            <details class="audition-optional-section">
              <summary><span><strong>Additional details</strong></span><i data-lucide="chevron-down"></i></summary>
              <div class="event-form-section"><div class="event-form-grid">
                <label class="event-form-wide"><span>OCA decision reference</span><input name="approval_reference" class="modern-input" placeholder="Required before approval / publication"></label>
                <label><span>Request note</span><input name="request_note" class="modern-input" placeholder="Reason for opening auditions"></label>
                <label><span>Publication note</span><input name="publication_note" class="modern-input" placeholder="Where the call will be announced"></label>
                <label class="event-form-wide"><span>Selection criteria shown to students</span><textarea name="selection_criteria" maxlength="3000" class="modern-input" rows="3" placeholder="Enter approved criteria. For dance, enter mm:ss expected pose on its own line. For music, enter mm:ss entry followed by the part name, or mm:ss note followed by the expected note (e.g. A4)."></textarea></label>
                <label><span>Evaluation completion</span><select id="auditionCompletionRule" name="evaluation_completion_rule" class="modern-input"><option value="all_assigned">All assigned evaluators</option><option value="minimum_count">Minimum completed evaluations</option></select></label>
                <label id="auditionMinimumField" hidden><span>Minimum evaluations</span><input type="number" name="minimum_evaluator_count" min="1" max="20" value="1" class="modern-input" disabled></label>
              </div></div>
            </details>
          </div>
          <footer class="audition-editor-footer"><p><i data-lucide="lock-keyhole"></i>Saved as draft</p><div><button type="button" class="event-secondary-btn" data-close-audition>Cancel</button><button type="submit" class="events-primary-btn"><i data-lucide="save"></i>Save draft</button></div></footer>
        </form>
      </dialog>
      <section class="audition-register applications-register" aria-label="Audition records"><div class="events-toolbar audition-toolbar"><button type="button" id="createAuditionBtn" class="admin-page-primary-action"><i data-lucide="plus"></i><span>Create audition</span></button><label class="events-search"><i data-lucide="search"></i><span class="sr-only">Search auditions</span><input type="search" id="auditionSearch" placeholder="Search auditions..."></label><label class="audition-status-filter"><span class="sr-only">Audition status</span><select id="auditionStatusFilter"><option value="">All statuses</option><?php foreach(array_keys($statusStyles) as $status): ?><option><?= e($status) ?></option><?php endforeach; ?></select></label><span id="auditionResults" role="status" aria-live="polite"><?= count($calls) ?> calls</span></div><div class="audition-register-list">
        <?php if (!$calls): ?><div class="call-card bg-white border border-gray-100 rounded-2xl p-10 text-center"><div class="w-12 h-12 mx-auto rounded-2xl flex items-center justify-center mb-3" style="background:#FEE2E2;color:#B11226;"><i data-lucide="calendar-plus" class="w-6 h-6"></i></div><p class="text-sm font-medium">No audition calls yet</p><p class="text-xs text-gray-400 mt-1">Use Create audition to begin.</p></div><?php endif; ?>
        <?php foreach ($calls as $call): ?><?php $next=ARTEMIS_AUDITION_CALL_TRANSITIONS[$call['status']]??[]; [$statusBg,$statusText]=$statusStyles[$call['status']]??['#F3F4F6','#4B5563']; ?>
        <?php
            $isDanceCall = str_contains(strtolower($categoryNames[$call['talent_category_id'] ?? 0] ?? ''), 'dance');
            $registrationLabel = match (true) {
                $call['status'] !== 'Published' => null,
                audition_call_accepts_registration($call, $registrationTime) => 'Registration open',
                !empty($call['registration_opens_at']) && strtotime($call['registration_opens_at']) > $registrationTime => 'Registration opens '.format_date($call['registration_opens_at'], 'M j, Y'),
                default => 'Registration ended',
            };
        ?>
        <article id="audition-call-<?= (int)$call['audition_call_id'] ?>" data-audition-call-id="<?= (int)$call['audition_call_id'] ?>" data-call-status="<?= e($call['status']) ?>" data-call-search="<?= e($call['title'].' '.$call['rpag_group'].' '.$call['call_code']) ?>" class="call-card audition-record">
          <button type="button" class="audition-record-summary audition-details-trigger" data-open-audition-details="<?= (int)$call['audition_call_id'] ?>" aria-haspopup="dialog" aria-controls="auditionDetails-<?= (int)$call['audition_call_id'] ?>" aria-expanded="false" aria-label="View details for <?= e($call['call_code']) ?>">
              <span class="audition-record-identity"><span><?= e($call['call_code']) ?></span><strong><?= e($call['title']) ?></strong><?php if ($registrationLabel): ?><small><?= e($registrationLabel) ?></small><?php endif; ?></span>
              <span class="audition-record-schedule"><strong><?= $call['audition_at'] ? e(format_date($call['audition_at'], 'M j, Y')) : 'Not scheduled' ?></strong><?php if ($call['audition_at']): ?><small><?= e(format_date($call['audition_at'], 'g:i A')) ?></small><?php endif; ?></span>
              <span class="audition-record-applicants"><strong><?= (int)$call['applicant_count'] ?></strong><small>applicant<?= (int)$call['applicant_count'] === 1 ? '' : 's' ?></small></span>
              <span class="audition-record-status" style="background:<?= e($statusBg) ?>;color:<?= e($statusText) ?>;"><?= e($statusLabels[$call['status']] ?? $call['status']) ?></span>
              <span class="audition-record-chevron"><span>Details</span><i data-lucide="arrow-up-right"></i></span>
            </button>
            <dialog id="auditionDetails-<?= (int)$call['audition_call_id'] ?>" class="audition-details-dialog" aria-labelledby="auditionDetailsTitle-<?= (int)$call['audition_call_id'] ?>" aria-modal="true">
              <header class="audition-details-header">
                <div class="audition-details-heading"><span class="audition-details-icon"><i data-lucide="calendar-search"></i></span><div><small>Audition call &middot; <?= e($call['call_code']) ?></small><h3 id="auditionDetailsTitle-<?= (int)$call['audition_call_id'] ?>"><?= e($call['title']) ?></h3></div></div>
                <button type="button" class="audition-details-close" data-close-audition-details aria-label="Close audition details" autofocus><i data-lucide="x"></i></button>
              </header>
              <div class="audition-details-meta"><span class="audition-record-status" style="background:<?= e($statusBg) ?>;color:<?= e($statusText) ?>;"><?= e($statusLabels[$call['status']] ?? $call['status']) ?></span><span><i data-lucide="calendar-clock"></i><?= $call['audition_at'] ? e(format_date($call['audition_at'], 'M j, Y · g:i A')) : 'Not scheduled' ?></span><span><i data-lucide="users"></i><?= (int)$call['applicant_count'] ?> applicant<?= (int)$call['applicant_count'] === 1 ? '' : 's' ?></span></div>
            <div class="audition-record-body">
              <dl class="audition-call-facts">
                <div><dt>Registration</dt><dd><?= $call['registration_opens_at'] ? e(format_date($call['registration_opens_at'], 'M j, Y · g:i A')) : 'Not set' ?><span>to <?= $call['registration_closes_at'] ? e(format_date($call['registration_closes_at'], 'M j, Y · g:i A')) : 'Not set' ?></span></dd></div>
                <div><dt>Performing group</dt><dd><?= e($call['rpag_group'] ?: 'Not set') ?></dd></div>
                <div><dt>Venue</dt><dd><?= e($call['venue'] ?: 'Not set') ?></dd></div>
              </dl>
          <p class="audition-panel-rule">
            <?php if ($isDanceCall): ?>
              A complete automatic rating for the current dance video makes trainer feedback optional. OCA decides admission.
              <br><strong>Without a complete automatic rating</strong>
            <?php else: ?>
              <strong>Evaluation requirement</strong>
            <?php endif; ?>
            <?= ($call['evaluation_completion_rule'] ?? 'all_assigned') === 'minimum_count' ? 'Required evaluations: ' . (int)($call['minimum_evaluator_count'] ?? 1) : 'All assigned evaluators must submit their evaluation.' ?>
          </p>
          <?php if (in_array($call['status'],['Draft','Approved'],true)): ?><details class="border border-gray-100 rounded-xl overflow-hidden"><summary class="px-3 py-2.5 cursor-pointer text-sm font-medium flex justify-between">Edit call details<i data-lucide="chevron-down" class="summary-chevron w-4 h-4 text-gray-400"></i></summary><div class="p-3 border-t bg-gray-50/50"><form method="POST" action="<?= e(APP_URL) ?>/admin/audition-calls/save" class="grid grid-cols-1 sm:grid-cols-2 gap-2"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="audition_call_id" value="<?= (int)$call['audition_call_id'] ?>"><label class="text-xs text-gray-600 sm:col-span-2">Selection criteria · optional cues (mm:ss expected pose, mm:ss entry part name, or mm:ss note A4)<textarea name="selection_criteria" maxlength="3000" class="field mt-1 w-full border rounded-lg px-2 py-2">{{ $call['selection_criteria'] ?? '' }}</textarea></label><label class="text-xs text-gray-600">Talent / Discipline<select name="talent_category_id" required class="field mt-1 w-full border rounded-lg px-2.5 py-2 text-sm bg-white"><?php foreach($talentCategoriesList as $category): ?><option value="<?= (int)$category['category_id'] ?>" <?= (int)($call['talent_category_id']??0)===(int)$category['category_id']?'selected':'' ?>><?= e($category['name']) ?></option><?php endforeach; ?></select></label><?php foreach ([['title','Title'],['rpag_group','RPAG / group'],['venue','Venue'],['request_note','Request note'],['approval_reference','OCA decision reference'],['publication_note','Publication note']] as [$name,$label]): ?><label class="text-xs text-gray-600"><?= e($label) ?><input name="<?= e($name) ?>" value="<?= e($call[$name]??'') ?>" class="field mt-1 w-full border rounded-lg px-2.5 py-2 text-sm" <?= in_array($name,['title','rpag_group'],true)?'required':'' ?>></label><?php endforeach; ?><?php foreach ([['registration_opens_at','Registration opens'],['registration_closes_at','Registration closes'],['audition_at','Audition schedule']] as [$name,$label]): ?><label class="text-xs text-gray-600"><?= e($label) ?><input type="datetime-local" name="<?= e($name) ?>" value="<?= $call[$name]?e(date('Y-m-d\TH:i',strtotime($call[$name]))):'' ?>" class="field mt-1 w-full border rounded-lg px-2.5 py-2 text-sm"></label><?php endforeach; ?><label class="text-xs text-gray-600">Panel completion rule<select name="evaluation_completion_rule" required class="field mt-1 w-full border rounded-lg px-2.5 py-2 text-sm bg-white"><option value="all_assigned" <?= ($call['evaluation_completion_rule']??'all_assigned')==='all_assigned'?'selected':'' ?>>All assigned evaluators</option><option value="minimum_count" <?= ($call['evaluation_completion_rule']??'all_assigned')==='minimum_count'?'selected':'' ?>>Minimum completed evaluations</option></select></label><label class="text-xs text-gray-600">Minimum evaluator count<input type="number" name="minimum_evaluator_count" min="1" max="20" value="<?= (int)($call['minimum_evaluator_count']??1) ?>" class="field mt-1 w-full border rounded-lg px-2.5 py-2 text-sm"></label><div class="sm:col-span-2"><button class="px-3 py-2 rounded-lg text-xs font-semibold text-white" style="background:#B11226;">Update Details</button></div></form></div></details><?php endif; ?>
          <?php if ($call['status']!=='Closed'): ?>
          <div class="audition-operations-grid">
            <section class="audition-assignment-panel" aria-labelledby="assignment-heading-<?= (int)$call['audition_call_id'] ?>">
              <div class="audition-panel-heading">
                <span class="audition-panel-icon"><i data-lucide="users-round"></i></span>
                <div>
                  <h4 id="assignment-heading-<?= (int)$call['audition_call_id'] ?>">Evaluation team</h4>
                  <p>People currently assigned to review this call.</p>
                </div>
              </div>
              <div class="audition-current-team">
                <?php
                  $assignedEvaluators = $assignmentsByCall[$call['audition_call_id']] ?? [];
                  $availabilityRows = $trainerAvailabilityByCall[(int)$call['audition_call_id']] ?? [];
                  $availabilityByTrainer = [];
                  foreach ($availabilityRows as $availabilityRow) $availabilityByTrainer[(int)$availabilityRow['trainerId']] = $availabilityRow;
                  $selectableTrainers = array_values(array_filter($availabilityRows, fn($trainer) => !$trainer['assigned']));
                ?>
                <div class="audition-team-label"><span>Current review team</span><strong><?= count($assignedEvaluators) ?> assigned</strong></div>
                <div class="audition-assignee-list">
                <?php if ($assignedEvaluators): ?>
                  <?php foreach ($assignedEvaluators as $assignedEvaluator): ?><?php $assignedAvailability = $availabilityByTrainer[(int)$assignedEvaluator['trainer_id']] ?? null; ?>
                    <span class="<?= $assignedAvailability && $assignedAvailability['conflictCallCodes'] ? 'has-conflict' : '' ?>"><i data-lucide="<?= $assignedAvailability && $assignedAvailability['conflictCallCodes'] ? 'calendar-clock' : 'user-check' ?>"></i><?= e($assignedEvaluator['trainer_name']) ?><?= $assignedAvailability && $assignedAvailability['conflictCallCodes'] ? ' — Possible overlap' : '' ?></span>
                  <?php endforeach; ?>
                <?php else: ?>
                  <span class="is-empty"><i data-lucide="user-round-plus"></i>No evaluator assigned yet</span>
                <?php endif; ?>
                </div>
              </div>
              <form method="POST" action="<?= e(APP_URL) ?>/admin/audition-calls/evaluators" class="audition-assignment-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="audition_call_id" value="<?= (int)$call['audition_call_id'] ?>">
                <label class="sr-only" for="trainer-<?= (int)$call['audition_call_id'] ?>">Select trainer</label>
                <select id="trainer-<?= (int)$call['audition_call_id'] ?>" name="trainer_id" required class="field">
                  <option value=""><?= $selectableTrainers ? 'Select active trainer&hellip;' : 'All active trainers are assigned' ?></option>
                  <?php foreach($selectableTrainers as $trainerAvailability): ?><option value="<?= (int)$trainerAvailability['trainerId'] ?>"><?= e($trainerAvailability['trainerName']) ?><?= $trainerAvailability['conflictCallCodes'] ? ' — Possible schedule overlap' : '' ?></option><?php endforeach; ?>
                </select>
                <button type="submit" <?= $selectableTrainers ? '' : 'disabled' ?>><i data-lucide="user-plus"></i><span>Assign</span></button>
              </form>
              <?php if ($registrationLabel === 'Registration open' && (int)$call['applicant_count'] === 0
                  && array_filter($assignedEvaluators, fn ($e) => !empty($availabilityByTrainer[(int)$e['trainer_id']]['conflictCallCodes']))): ?>
                <form method="POST" action="<?= e(APP_URL) ?>/admin/audition-calls/reschedule" class="audition-assignment-form">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="audition_call_id" value="<?= (int)$call['audition_call_id'] ?>">
                  <input type="hidden" name="original_at" value="<?= e($call['audition_at']) ?>">
                  <label class="audition-note-label">New time on <?= e(format_date($call['audition_at'])) ?> (PHT)
                    <input type="time" name="new_time" required class="field">
                  </label>
                  <button type="submit"><i data-lucide="clock"></i><span>Change time</span></button>
                </form>
              <?php endif; ?>
              <p class="audition-availability-note"><i data-lucide="info"></i>Schedule overlaps are advisory only. OCA may assign any active trainer and confirm availability directly.</p>
            </section>

            <?php if($next): ?>
            <?php $singleNext = count($next) === 1 ? $next[0] : null; ?>
            <section class="audition-transition-panel <?= $singleNext ? 'is-single-transition' : 'is-multi-transition' ?>" aria-labelledby="transition-heading-<?= (int)$call['audition_call_id'] ?>">
              <div class="audition-panel-heading">
                <span class="audition-panel-icon is-transition"><i data-lucide="git-commit-horizontal"></i></span>
                <div>
                  <h4 id="transition-heading-<?= (int)$call['audition_call_id'] ?>">Next permitted action</h4>
                </div>
                <span class="audition-guard-badge"><i data-lucide="shield-check"></i>Audit protected</span>
              </div>

              <?php if ($singleNext): ?>
              <?php [$transitionLabel,$transitionDescription,$transitionIcon] = $transitionMeta[$singleNext] ?? [$singleNext, 'Move this call to its next permitted workflow state.', 'arrow-right']; ?>
              <div class="audition-status-route" aria-label="Status changes from <?= e($call['status']) ?> to <?= e($singleNext) ?>">
                <div class="audition-status-node is-current"><span>Current</span><strong><?= e($statusLabels[$call['status']] ?? $call['status']) ?></strong></div>
                <span class="audition-route-arrow"><i data-lucide="arrow-right"></i></span>
                <div class="audition-status-node is-next"><span>Next</span><strong><?= e($statusLabels[$singleNext] ?? $singleNext) ?></strong></div>
              </div>
              <div class="audition-transition-summary">
                <span class="audition-summary-icon"><i data-lucide="<?= e($transitionIcon) ?>"></i></span>
                <div><strong><?= e($transitionLabel) ?></strong><p><?= e($transitionDescription) ?></p></div>
              </div>
              <?php endif; ?>

              <form method="POST" action="<?= e(APP_URL) ?>/admin/audition-calls/transition" class="audition-transition-form"<?= $singleNext === 'Closed' ? ' onsubmit="return confirm(\'Close this audition call? New applications and evaluator entries will no longer be accepted.\');"' : '' ?>>
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="audition_call_id" value="<?= (int)$call['audition_call_id'] ?>">
                <?php if ($singleNext): ?>
                  <input type="hidden" name="to_status" value="<?= e($singleNext) ?>">
                <?php else: ?>
                  <fieldset class="audition-transition-choices">
                    <legend>Choose the documented decision</legend>
                    <div>
                    <?php foreach($next as $index => $statusChoice): ?>
                      <?php [$choiceLabel,$choiceDescription,$choiceIcon] = $transitionMeta[$statusChoice] ?? [$statusChoice, 'Move to this permitted workflow state.', 'arrow-right']; ?>
                      <label class="audition-choice">
                        <input type="radio" name="to_status" value="<?= e($statusChoice) ?>" <?= $index === 0 ? 'required' : '' ?>>
                        <span class="audition-choice-body"><i data-lucide="<?= e($choiceIcon) ?>"></i><span><strong><?= e($choiceLabel) ?></strong><small><?= e($choiceDescription) ?></small></span><i data-lucide="check" class="audition-choice-check"></i></span>
                      </label>
                    <?php endforeach; ?>
                    </div>
                  </fieldset>
                <?php endif; ?>
                <?php if ($singleNext === 'Published'): ?>
                  <?php $sameSlot = array_filter($calls, fn ($prior) => audition_can_replace_registration($call, $prior, $registrationTime)); ?>
                  <?php if ($sameSlot): ?>
                    <label class="audition-note-label" for="replace-call-<?= (int)$call['audition_call_id'] ?>">End another registration at this time (optional)</label>
                    <select class="field" id="replace-call-<?= (int)$call['audition_call_id'] ?>" name="replace_registration_id">
                      <option value="">Keep all other registrations open</option>
                      <?php foreach ($sameSlot as $prior): ?>
                        <option value="<?= (int)$prior['audition_call_id'] ?>"><?= e($prior['call_code'].' · '.$prior['title']) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <p class="text-xs text-gray-600">Only new sign-ups for the selected call will stop. Current applications, scores and evaluator access stay in place.</p>
                  <?php endif; ?>
                <?php endif; ?>
                <?php if (trim((string) $call['approval_reference']) === '' && array_intersect($next, ['Approved', 'Published'])): ?>
                  <label class="audition-note-label">
                    OCA decision reference
                    <input name="approval_reference" maxlength="180" class="field" placeholder="Required for approval or publication" <?= in_array($singleNext, ['Approved', 'Published'], true) ? 'required' : '' ?>>
                  </label>
                <?php endif; ?>
                <label class="audition-note-label" for="transition-note-<?= (int)$call['audition_call_id'] ?>">
                  Audit note or reference <span>Required</span>
                </label>
                <div class="audition-note-wrap">
                  <i data-lucide="notebook-pen"></i>
                  <input id="transition-note-<?= (int)$call['audition_call_id'] ?>" name="note" required class="field" placeholder="Add the reason, approval, or documentary reference&hellip;">
                </div>
                <button type="submit" class="audition-transition-submit">
                  <span><?= e($singleNext ? ($transitionMeta[$singleNext][0] ?? 'Record transition') : 'Record selected decision') ?></span>
                  <i data-lucide="arrow-up-right"></i>
                </button>
              </form>
            </section>
            <?php endif; ?>
          </div>
          <?php endif; ?>
          <details class="border-t pt-3"><summary class="cursor-pointer text-xs font-semibold flex items-center gap-2"><i data-lucide="clipboard-check" class="w-4 h-4" style="color:#B11226;"></i>Evaluator evidence<span class="ml-auto px-2 py-0.5 rounded-full bg-gray-100 text-gray-500"><?= count($ratingsByCall[$call['audition_call_id']]??[]) ?></span></summary><div class="overflow-x-auto mt-3 border rounded-xl"><table class="w-full text-xs"><thead><tr class="text-left text-gray-500 bg-gray-50"><th class="p-3">Applicant</th><th class="p-3">Evaluator</th><th class="p-3">Score</th><th class="p-3">Recommendation</th><th class="p-3">Remarks</th></tr></thead><tbody><?php foreach($ratingsByCall[$call['audition_call_id']]??[] as $r): ?><tr class="border-t"><td class="p-3 font-medium"><?= e($r['applicant_name']) ?><span class="block text-gray-400 font-normal"><?= e($r['application_code']) ?></span></td><td class="p-3"><?= e($r['trainer_name']) ?></td><td class="p-3"><?= $r['score']===null?'Pending OCA criteria':e($r['score']) ?></td><td class="p-3"><?= e($r['decision']) ?></td><td class="p-3"><?= e($r['remarks']?:'—') ?></td></tr><?php endforeach; ?><?php if(empty($ratingsByCall[$call['audition_call_id']])): ?><tr><td colspan="5" class="p-5 text-center text-gray-400">No evaluator evidence recorded yet.</td></tr><?php endif; ?></tbody></table></div></details>
          </div></dialog>
        </article><?php endforeach; ?>
        <div id="auditionNoResults" class="audition-no-results" hidden><i data-lucide="search"></i><strong>No matching auditions</strong><p>Try another title or status.</p></div>
      </div><footer id="auditionPagination" class="audition-pagination" hidden><span id="auditionPageLabel"></span><div><button type="button" id="auditionPrevPage" aria-label="Previous page"><i data-lucide="chevron-left"></i>Previous</button><button type="button" id="auditionNextPage" aria-label="Next page">Next<i data-lucide="chevron-right"></i></button></div></footer></section>
</div>

<script src="<?= e(APP_URL) ?>/assets/js/audition-calls.js?v=<?= filemtime(public_path('assets/js/audition-calls.js')) ?>" defer></script>
