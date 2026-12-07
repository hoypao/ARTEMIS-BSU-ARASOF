# ARTEMIS cloud evidence providers

## Current state

The integration supports Gemini video/audio review and Azure Document Intelligence OCR.
Local Ollama scoring and local document extraction remain the defaults. This change does not add credentials, upload historical submissions, or rescore existing records.

## Activate after credentials are available

Keep keys in the local server's .env file, never in chat, source control, browser JavaScript, or screenshots.
Obtain a Gemini API key from Google AI Studio and an Azure Document Intelligence resource endpoint/key from Azure Portal. Confirm the school's student-data handling requirements and the provider's data terms before activation. API billing is separate from this coding assistant's subscription.

Merge these entries into .env; replace existing entries rather than adding duplicate names:

    AUDITION_VIDEO_AI_ENABLED=true
    AUDITION_VIDEO_AI_PROVIDER=gemini
    AUDITION_VIDEO_AI_LOCAL_FALLBACK=true
    GEMINI_API_KEY=<your-server-side-key>
    GEMINI_VIDEO_MODEL=gemini-3.8-flash
    GEMINI_VIDEO_MAX_SECONDS=600
    GEMINI_VIDEO_POLL_ATTEMPTS=20
    GEMINI_VIDEO_POLL_INTERVAL_MS=1000

    DOCUMENT_OCR_PROVIDER=azure
    AZURE_DOCUMENT_ENDPOINT=https://<resource>.cognitiveservices.azure.com
    AZURE_DOCUMENT_KEY=<your-server-side-key>
    AZURE_DOCUMENT_MODEL=prebuilt-layout
    AZURE_DOCUMENT_POLL_ATTEMPTS=15
    AZURE_DOCUMENT_POLL_INTERVAL_MS=1000

Apply configuration:

    C:\xampp\php83\php.exe artisan config:clear

Use a supported video-capable model available to your Google project. The model ID is configurable. No new Composer or Node dependencies are required.

## Processing behavior

- Gemini receives the video file, including audio, through a streamed resumable upload. The request asks for provisional rubric scores, meaningful feedback, and a timestamped observation for each of the five criteria.
- Only completed, structurally valid results are accepted. Out-of-range scores, missing criteria, timestamps beyond the video duration, and insufficient-evidence responses produce no cloud score.
- The integration requests stateless interactions (store=false), attempts to delete the uploaded Google file in a finally block, and records a generic warning if cleanup fails. File deletion and stateless interactions do not override the provider's separate service/data retention terms.
- Videos over the configurable cloud duration budget are not sent. This does not impose a new upload-duration limit. The existing local fallback or trainer review handles them.
- When Gemini is unavailable or not configured, the existing local model can be used if AUDITION_VIDEO_AI_LOCAL_FALLBACK=true. Provider labels and limitations identify which analysis produced a result. With fallback disabled, scoring is left for human review; a fake zero score is never substituted.
- Local PDF/DOCX extraction and local OCR run first. Azure receives an unreadable supported PDF/image only when DOCUMENT_OCR_PROVIDER=azure and its credentials are configured. Supported cloud OCR extensions: PDF, JPG/JPEG, PNG, BMP, TIF/TIFF. WEBP retains the local/manual path.
- Azure returns text for the existing ARTEMIS consistency checks (identifiers, duplicates, expected evidence). OCR is not a document-authenticity verdict. Empty, failed, or unsupported extractions remain manual review tasks.
- Existing submissions are unchanged. New uploads use the selected video provider; document screening uses the selected OCR fallback when the existing authorized screening action runs. API failures and processing polls are bounded; uploads can still take time under the existing synchronous workflow.
- Trainers and OCA remain responsible for ratings and final decisions. Provider credentials never appear in findings or user-facing errors. Upload notices appear when the corresponding cloud provider is selected.

## Validation before production

Run the HTTP-faked provider tests (no real cloud requests):

    C:\xampp\php83\php.exe artisan test tests/Unit/CloudEvidenceProvidersTest.php tests/Unit/AuditionIntelligenceServiceTest.php

After activating, use an approved non-sensitive sample to verify connectivity, model availability, cleanup, and billing. Live cloud connectivity has not been validated without credentials. Compare AI outputs against trainer-scored representative videos before claiming improved accuracy; model confidence is not calibrated accuracy. In particular, default video sampling can miss fast movement.

To return to local processing:

    AUDITION_VIDEO_AI_PROVIDER=ollama
    DOCUMENT_OCR_PROVIDER=local

Then clear Laravel's configuration cache again.

## Provider references

- Google video/audio input and file processing: https://ai.google.dev/gemini-api/docs/video-understanding
- Google structured output: https://ai.google.dev/gemini-api/docs/structured-output
- Google interaction state/retention: https://ai.google.dev/gemini-api/docs/interactions-overview
- Azure Analyze Document API (2024-11-30): https://learn.microsoft.com/en-us/rest/api/aiservices/document-models/analyze-document?view=rest-aiservices-v4.0%20(2024-11-30)
