<div id="studentArchiveWorkspace" class="admin-section student-archive-workspace hidden flex-col gap-5" data-section="student-archive"
     data-archive-url="{{ route('admin.dashboard', ['section' => 'student-archive'], false) }}"
     data-archive-pane="{{ route('admin.student-archive.pane', [], false) }}">
  <header class="admin-page-hero">
    <div class="admin-page-hero-copy">
      <span class="admin-page-hero-icon"><i data-lucide="archive" aria-hidden="true"></i></span>
      <div>
        <span class="admin-page-eyebrow">Quality &amp; records</span>
        <h2>Student Archive</h2>
        <p>Check inactive accounts, confirm graduation and keep each student’s history.</p>
      </div>
    </div>
    <div class="admin-page-hero-side">
      <i data-lucide="shield-check" aria-hidden="true"></i>
      <div><strong>Automatic graduation archive</strong><span>OCA confirmation archives the record immediately. SR code expiry alone never does.</span></div>
    </div>
  </header>

  <div class="student-archive-card student-archive-panel student-archive-load" data-archive-status hidden>
    <p role="status" aria-live="polite"></p>
    <button type="button" class="admin-page-primary-action" data-archive-retry hidden>Retry</button>
  </div>
  @fragment('student-archive-content')
  <div class="student-archive-content" data-student-archive-content @isset($archiveDirectory) data-archive-loaded @endisset>
  @isset($archiveDirectory)
  @if (session('archive_success'))
    <p class="student-archive-feedback is-success" role="status"><i data-lucide="circle-check" aria-hidden="true"></i>{{ session('archive_success') }}</p>
  @endif
  @if (session('archive_error') || $errors->any())
    <p class="student-archive-feedback is-error" role="alert"><i data-lucide="circle-alert" aria-hidden="true"></i>{{ session('archive_error') ?? $errors->first() }}</p>
  @endif

  <div class="student-archive-layout">
    <aside class="student-archive-card student-archive-lookup" aria-labelledby="studentArchiveLookupTitle">
      <header class="student-archive-lookup-heading">
        <span class="student-archive-icon"><i data-lucide="search" aria-hidden="true"></i></span>
        <div>
          <span class="student-archive-kicker">SR code lookup</span>
          <h3 id="studentArchiveLookupTitle">Find a student</h3>
        </div>
      </header>

      <form method="GET" action="{{ route('admin.dashboard', [], false) }}" class="student-archive-form">
        <input type="hidden" name="section" value="student-archive">
        <label for="studentArchiveSrCode">SR code</label>
        <input id="studentArchiveSrCode" name="sr_code" value="{{ $srCode }}" placeholder="e.g. 21-10234" required maxlength="20" autocomplete="off" spellcheck="false" class="adm-input modern-input">
        <button type="submit" class="admin-page-primary-action"><i data-lucide="search" aria-hidden="true"></i> Find student</button>
      </form>

      @if ($archiveStudent)
        @php($srCodeExpired = $srCodeExpiry !== null && $srCodeExpiry <= $srCodeYear)
        @php($isArchived = $archiveStudent->graduation_archived_at || $archiveStudent->demo_archive_id)
        <section class="student-archive-result" aria-labelledby="studentArchiveResultTitle">
          <div class="student-archive-result-heading">
            <div>
              <h4 id="studentArchiveResultTitle">{{ $archiveStudent->first_name }} {{ $archiveStudent->last_name }}</h4>
              <p>{{ $archiveStudent->id_number }} @if ($archiveStudent->course) · {{ $archiveStudent->course }} @endif</p>
            </div>
            <span @class(['student-archive-pill', 'is-archived' => $isArchived, 'is-expired' => !$isArchived && $srCodeExpired])>
              {{ match (true) {
                (bool) $archiveStudent->demo_archive_id => 'Archived demo',
                $isArchived => 'Archived',
                $srCodeExpired => 'Expired SR code',
                default => 'Student record',
              } }}
            </span>
          </div>
          @if ($srCodeExpiry !== null)
            <p>SR code {{ $srCodeExpired ? 'expired in' : 'expires in' }} {{ $srCodeExpiry }}.</p>
          @endif
          @if ($archiveStudent->demo_archive_id)
            <div class="student-archive-result-form">
              <p>This RPAG demo account is inactive. Its history is available here without a graduation record.</p>
            </div>
          @else
            <form method="POST" action="{{ route('admin.student-archive.update') }}" class="student-archive-result-form">
              @csrf
              <input type="hidden" name="sr_code" value="{{ $archiveStudent->id_number }}">
              <input type="hidden" name="student_id" value="{{ $archiveStudent->user_id }}">
              @if ($archiveStudent->graduation_archived_at)
                <p>Restoring keeps the previous account status ({{ $archiveStudent->status }}).</p>
                <p>Archived {{ format_date($archiveStudent->graduation_archived_at, 'M j, Y · g:i A') }} @if ($archiveStudent->archived_by) by {{ $archiveStudent->archived_by }} @endif</p>
                <button class="admin-page-primary-action" type="submit" name="action" value="restore"><i data-lucide="archive-restore" aria-hidden="true"></i> Restore student</button>
              @else
                <p>{{ $archiveStudent->status === 'inactive' ? 'Inactive account.' : 'This account is active.' }} An expired SR code alone does not confirm graduation. Confirming graduation automatically archives the student, closes portal access and preserves all records.</p>
                <label class="student-archive-confirm">
                  <input type="checkbox" name="confirm_graduation" value="1" required> @if ($archiveStudent->id_number === '22-99016001' && $archiveStudent->course === 'Demo' && $archiveStudent->first_name === 'Demo' && $archiveStudent->last_name === 'Complete')
                    I confirm the simulated graduation for the OCA practice roster only. Restore this fictional student after validation.
                  @else
                    I verified graduation against the official record.
                  @endif
                </label>
                <button class="admin-page-primary-action" type="submit" name="action" value="confirm_graduation"><i data-lucide="archive" aria-hidden="true"></i> Confirm graduation</button>
              @endif
            </form>
          @endif
        </section>
      @elseif ($srCode !== '')
        <p class="student-archive-feedback is-error" role="status"><i data-lucide="circle-alert" aria-hidden="true"></i>No student matches this SR code. Check the complete code and try again.</p>
      @endif
    </aside>

    <div class="student-archive-directory">
      @if ($archiveRecords)
        <section class="student-archive-card student-archive-panel" aria-labelledby="studentArchiveHistoryTitle">
          <header class="student-archive-panel-heading">
            <div>
              <span class="student-archive-kicker">{{ $archiveStudent->id_number }}</span>
              <h3 id="studentArchiveHistoryTitle">{{ $isArchived ? 'Archived records' : 'Student history' }}</h3>
              <p>{{ $archiveStudent->first_name }} {{ $archiveStudent->last_name }}</p>
            </div>
          </header>
          <div class="student-archive-history">
            @include('partials.archive_activity')
            <details @if (!$archiveStudent->demo_archive_id || $archiveRecords['applications']->isNotEmpty()) open @endif>
              <summary><i data-lucide="files" aria-hidden="true"></i><span>Applications and evidence</span><span class="student-archive-pill">{{ $archiveRecords['applications']->count() }}</span><i data-lucide="chevron-down" aria-hidden="true"></i></summary>
              <ul class="student-archive-history-list">
                @forelse ($archiveRecords['applications'] as $record)
                  <li>
                    <div class="student-archive-history-item">
                      <div><strong>{{ $record->name }}</strong><p>{{ $record->application_code }} · {{ format_date($record->submitted_at) }}</p></div>
                      <span class="student-archive-pill">{{ $record->status }}</span>
                    </div>
                    @if ($record->reference_number)<p>Decision reference {{ $record->reference_number }}</p>@endif
                    @foreach ($archiveRecords['documents']->get($record->application_id, []) as $document)
                      <a class="student-archive-file" href="{{ route('applications.documents.view', $document->document_id) }}"><i data-lucide="paperclip" aria-hidden="true"></i><span>{{ $document->document_type }} · {{ $document->file_name }}{{ $document->superseded_at ? ' (superseded)' : '' }}</span></a>
                    @endforeach
                  </li>
                @empty
                  <li class="student-archive-muted">No applications on file.</li>
                @endforelse
              </ul>
            </details>
            <details>
              <summary><i data-lucide="users-round" aria-hidden="true"></i><span>RPAG membership</span><i data-lucide="chevron-down" aria-hidden="true"></i></summary>
              <div class="student-archive-history-list">
                @if ($membership = $archiveRecords['membership'])
                  <strong>{{ $membership->troupe_name ?: 'Group unavailable' }}</strong>
                  @if ($membership->membership_certificate_reference)<p>Certificate {{ $membership->membership_certificate_reference }}</p>@endif
                  @if ($membership->membership_verified_at)<p>Verified {{ format_date($membership->membership_verified_at) }}</p>@endif
                @else
                  <p>No RPAG profile on file.</p>
                @endif
              </div>
            </details>
            <details>
              <summary><i data-lucide="calendar-days" aria-hidden="true"></i><span>Event history</span><span class="student-archive-pill">{{ $archiveRecords['attendance']->count() }}</span><i data-lucide="chevron-down" aria-hidden="true"></i></summary>
              <ul class="student-archive-history-list">
                @forelse ($archiveRecords['attendance'] as $record)
                  <li class="student-archive-history-item"><div><strong>{{ $record->title }}</strong><p>{{ format_date($record->event_date) }}</p></div><span class="student-archive-pill">{{ $record->status }}</span></li>
                @empty
                  <li class="student-archive-muted">No event records on file.</li>
                @endforelse
              </ul>
            </details>
            <details>
              <summary><i data-lucide="graduation-cap" aria-hidden="true"></i><span>Benefits and grade reports</span><i data-lucide="chevron-down" aria-hidden="true"></i></summary>
              <ul class="student-archive-history-list">
                @foreach ($archiveRecords['benefits'] as $record)
                  <li>
                    <div class="student-archive-history-item"><div><strong>{{ $record->benefit_type }}</strong><p>{{ format_date($record->granted_at) }}</p></div><span class="student-archive-pill">{{ $record->status }}</span></div>
                    @if ($record->completion_file_path)
                      <a class="student-archive-file" href="{{ route('benefits.completion-file.view', $record->benefit_id) }}"><i data-lucide="paperclip" aria-hidden="true"></i> Completion file</a>
                    @endif
                  </li>
                @endforeach
                @foreach ($archiveRecords['grades'] as $record)
                  <li>
                    <div class="student-archive-history-item"><div><strong>{{ $record->term }} grade report</strong><p>{{ $record->academic_year }}</p></div><span class="student-archive-pill">{{ $record->verification_status }}</span></div>
                    @if ($record->grade_document_path)
                      <a class="student-archive-file" href="{{ route('academic.reports.document', $record->report_id) }}"><i data-lucide="paperclip" aria-hidden="true"></i> Grade evidence</a>
                    @endif
                  </li>
                @endforeach
                @if ($archiveRecords['benefits']->isEmpty() && $archiveRecords['grades']->isEmpty())
                  <li class="student-archive-muted">No benefits or grade reports on file.</li>
                @endif
              </ul>
            </details>
          </div>
        </section>
      @endif

      <section class="student-archive-card student-archive-panel" aria-labelledby="studentArchiveDirectoryTitle">
        <header class="student-archive-panel-heading">
          <div>
            <span class="student-archive-kicker">Archive register</span>
            <h3 id="studentArchiveDirectoryTitle">{{ match ($archiveFilter) { 'archived' => 'Archived students', 'inactive' => 'Inactive students', default => 'Expired SR codes' } }}</h3>
            @if ($archiveFilter === 'expired')
              <p>Inactive student accounts only.</p>
            @endif
          </div>
          <span class="student-archive-pill">{{ $archiveDirectory->count() }} {{ Str::plural('record', $archiveDirectory->count()) }}{{ $archiveDirectory->hasPages() ? ' on this page' : '' }}</span>
        </header>
        <nav class="student-archive-filters" aria-label="Archive register views">
          @foreach (['expired' => 'Expired SR codes', 'inactive' => 'All inactive', 'archived' => 'Archived students'] as $filter => $label)
            <a href="{{ route('admin.dashboard', ['section' => 'student-archive', 'sr_code' => $srCode, 'archive_filter' => $filter], false) }}"
               @if ($archiveFilter === $filter) aria-current="page" @endif>{{ $label }}</a>
          @endforeach
        </nav>

        @if ($archiveDirectory->isEmpty())
          <div class="student-archive-empty">
            <span class="student-archive-icon"><i data-lucide="archive" aria-hidden="true"></i></span>
            @if (!$archiveDirectory->onFirstPage())
              <h4>No records on this page</h4>
              <p>Go back to the previous page to view more records.</p>
            @elseif ($archiveFilter === 'archived')
              <h4>No archived students yet</h4>
              <p>Use the SR code lookup to find a graduate and confirm their record.</p>
            @elseif ($archiveFilter === 'inactive')
              <h4>No inactive students awaiting review</h4>
              <p>Archived graduates are listed under Archived students.</p>
            @else
              <h4>No inactive students with expired SR codes</h4>
              <p>Use the SR code lookup to find a specific student.</p>
            @endif
          </div>
        @else
          <ul class="student-archive-list">
            @foreach ($archiveDirectory as $record)
              @php($selected = $archiveStudent?->id_number === $record->id_number)
              <li>
                <a href="{{ route('admin.dashboard', ['section' => 'student-archive', 'sr_code' => $record->id_number, 'archive_filter' => $archiveFilter, 'archive_page' => $archiveDirectory->currentPage()], false) }}"
                   @if ($selected) aria-current="true" @endif>
                  <span class="student-archive-icon student-archive-initials" aria-hidden="true">{{ mb_strtoupper(mb_substr($record->first_name, 0, 1).mb_substr($record->last_name, 0, 1)) }}</span>
                  <span class="student-archive-name"><strong>{{ $record->first_name }} {{ $record->last_name }}</strong><small>{{ $record->id_number }} @if ($record->course) · {{ $record->course }} @endif</small></span>
                  @if ($record->demo_archive_id)
                    <span class="student-archive-date"><small>Demo</small><strong>Inactive</strong></span>
                  @elseif ($archiveFilter === 'archived')
                    <span class="student-archive-date"><small>Date archived</small><strong>{{ format_date($record->graduation_archived_at) }}</strong></span>
                  @elseif ($archiveFilter === 'inactive')
                    <span class="student-archive-date"><small>Account</small><strong>Inactive</strong></span>
                  @else
                    <span class="student-archive-date"><small>Expired in</small><strong>{{ \App\Support\StudentSrCode::expiryYear($record->id_number) }}</strong></span>
                  @endif
                  <i data-lucide="chevron-right" aria-hidden="true"></i>
                </a>
              </li>
            @endforeach
          </ul>
        @endif
        @if ($archiveDirectory->hasPages())
          <div class="student-archive-pagination">{{ $archiveDirectory->links() }}</div>
        @endif
      </section>
    </div>
  </div>
  @endisset
  </div>
  @endfragment
</div>
