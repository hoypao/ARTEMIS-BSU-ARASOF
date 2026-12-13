@php
    $photoUrl = (int) $a['is_dance_application'] === 1 ? ($intelligence['presentation_findings']['sourceUrl'] ?? null) : null;
    $documents = $a['audition_documents'];
@endphp
<div class="evidence-report">
  <section class="supporting-files" aria-label="Submitted files">
    <div class="evidence-section-heading">
      <h4>Submitted files</h4>
      <span class="evidence-meta">{{ count($documents) + (int) (bool) $photoUrl }}</span>
    </div>
    @if ($documents || $photoUrl)
      <ul class="supporting-file-list">
        @foreach ($documents as $document)
          @php
              $fileType = $document['document_type'];
              $icon = str_contains($fileType, 'Video') ? 'video' : (str_contains($fileType, 'Photo') ? 'image' : 'file-text');
          @endphp
          <li>
            <a href="{{ route($auditionDocumentRoute ?? 'applications.documents.view', ['documentId' => $document['document_id']]) }}" target="_blank" rel="noopener">
              <span class="supporting-file-icon"><i data-lucide="{{ $icon }}" aria-hidden="true"></i></span>
              <span><strong>{{ $fileType }}</strong>@if ($document['file_name'])<small>{{ $document['file_name'] }}</small>@endif</span>
              <i data-lucide="arrow-up-right" aria-hidden="true"></i>
            </a>
          </li>
        @endforeach
        @if ($photoUrl)
          <li>
            <a href="{{ $photoUrl }}" target="_blank" rel="noopener">
              <span class="supporting-file-icon"><i data-lucide="image" aria-hidden="true"></i></span>
              <span><strong>Presentation photo</strong><small>Google Drive</small></span>
              <i data-lucide="arrow-up-right" aria-hidden="true"></i>
            </a>
          </li>
        @endif
      </ul>
    @else
      <p class="evidence-meta">No supporting files attached.</p>
    @endif
  </section>

  <section class="supporting-details" aria-label="Application details">
    <h4>Application details</h4>
    <dl>
      <div><dt>Student ID</dt><dd>{{ $a['id_number'] ?: '—' }}</dd></div>
      <div><dt>Course</dt><dd>{{ $a['course'] ?: '—' }}</dd></div>
      <div class="is-wide"><dt>Discipline</dt><dd>{{ $a['talent_categories'] ?: 'Not specified' }}</dd></div>
      @if ($a['audition_call_title'])
        <div class="is-wide"><dt>Audition schedule</dt><dd>{{ format_date($a['audition_at'], 'M j, Y g:i A') }} &middot; {{ $a['audition_venue'] ?: 'Venue pending' }}<small>{{ $a['audition_call_code'] }}</small></dd></div>
      @elseif ($a['is_legacy'])
        <div class="is-wide"><dt>Audition call</dt><dd>No linked call</dd></div>
      @endif
    </dl>
  </section>

  @if ($intelligence)
    <section class="supporting-resume" aria-label="Résumé analysis">
      <h4>Résumé analysis</h4>
      <p class="evidence-meta">{{ $intelligence['resume_status'] ?? 'Résumé not analyzed' }}</p>
      @if ($detectedTalents)
        <dl>
          @foreach ($detectedTalents as $detected)
            <div><dt>{{ $detected['category'] ?? $detected['discipline'] ?? 'Talent' }}</dt><dd>{{ $detected['confidence'] ?? 0 }}% match</dd></div>
          @endforeach
        </dl>
      @endif
      @if ((int) $a['is_dance_application'] === 1 && (!empty($intelligence['headshot_document_id']) || $photoUrl))
        <p class="supporting-presentation"><strong>Presentation photo</strong><br>{{ $intelligence['presentation_status'] ?? 'Human presentation review required' }} &middot; Assess stage readiness.</p>
      @endif
    </section>
  @endif
</div>
