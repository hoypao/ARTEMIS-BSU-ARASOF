@php
    $intakeDocuments = collect($documentsByApp[$application['application_id']] ?? [])
        ->filter(fn ($document) => resolve_artemis_document_path($document['file_path']) !== null);
    $missingIntakeDocuments = missing_required_application_documents('stipend', $intakeDocuments->pluck('document_type')->all());
@endphp
<div class="ar-stack mt-4">
    <h3>Required documents</h3>
    <ul class="ar-stack">
        @foreach ($missingIntakeDocuments as $label)
            <li>{{ $label }}</li>
        @endforeach
    </ul>
    <form method="post" action="{{ route('admin.finance.stipend-intake.evidence') }}" enctype="multipart/form-data" class="ar-stack stipend-intake-form">
        @csrf
        <input type="hidden" name="application_id" value="{{ $application['application_id'] }}">
        <label>Document type
            <select name="document_type" required>
                <option value="">Choose document type</option>
                @foreach (array_keys(array_filter(application_document_requirements()['stipend'])) as $key)
                    <option value="{{ ARTEMIS_DOCUMENT_CATALOG[$key] }}">{{ ARTEMIS_DOCUMENT_CATALOG[$key] }}</option>
                @endforeach
            </select>
        </label>
        <label>Supporting files
            <input type="file" name="documents[]" accept=".pdf,.jpg,.jpeg,.png" required>
        </label>
        <button class="ar-btn" type="submit">Save document</button>
        <p>Attach signed or certified documents where required. OCA reviews the application once the checklist is complete.</p>
    </form>
</div>
