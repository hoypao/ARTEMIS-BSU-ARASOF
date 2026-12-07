<div class="student-upload-field" data-evidence-upload @if ($uploadDanceOnly ?? false) data-dance-only @endif>
  <div class="student-upload-field-heading">
    <strong id="{{ $uploadId }}Title" data-evidence-label>{{ $uploadLabel }}</strong>
    <em data-evidence-requirement @class(['is-required' => $uploadRequired ?? false])>{{ ($uploadRequired ?? false) ? 'Required' : 'Optional' }}</em>
  </div>
  <label class="student-upload-dropzone">
    <span class="student-upload-icon" aria-hidden="true"><i data-lucide="{{ $uploadIcon ?? 'file-up' }}"></i></span>
    <span class="student-upload-copy">
      <strong data-evidence-filenames role="status">No file attached</strong>
      <span class="student-evidence-attached" data-evidence-attached hidden>Attached</span>
      <small>{{ $uploadHelp }}</small>
    </span>
    <span class="student-upload-browse" aria-hidden="true" data-evidence-action>{{ ($uploadMultiple ?? false) ? 'Choose files' : 'Choose file' }}</span>
    <input type="file" class="sr-only doc-slot-input" id="{{ $uploadId }}" name="{{ $uploadName }}"
      aria-labelledby="{{ $uploadId }}Title" accept="{{ $uploadAccept }}" @if ($uploadMultiple ?? false) multiple @endif>
  </label>
</div>
