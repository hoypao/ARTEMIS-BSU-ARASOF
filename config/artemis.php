<?php

/*
 * ARTEMIS-specific settings (mail via PHPMailer + Google reCAPTCHA), read from
 * .env the Laravel way so `php artisan config:cache` stays safe.
 */
return [
    'public_path' => env('ARTEMIS_PUBLIC_PATH'),
    // Retired RPAG demo aliases. Only inactive demo accounts are filed here.
    'archived_rpag_demo_ids' => ['TEST-RPAG-001'],
    'portal_dashboards' => [
        'student' => 'student.dashboard',
        'admin' => 'admin.dashboard',
        'trainer' => 'trainer.dashboard',
    ],
    'mail' => [
        'host'      => env('MAIL_HOST', 'smtp.gmail.com'),
        'port'      => env('MAIL_PORT', '587'),
        'username'  => env('MAIL_USERNAME', ''),
        'password'  => env('MAIL_PASSWORD', ''),
        'from_name' => env('MAIL_FROM_NAME', 'ARTEMIS'),
    ],
    'recaptcha' => [
        'enabled'    => env('RECAPTCHA_ENABLED', false),
        'site_key'   => env('RECAPTCHA_SITE_KEY', ''),
        'secret_key' => env('RECAPTCHA_SECRET_KEY', ''),
    ],
    'document_screening' => [
        // Local extraction first; Azure OCR is explicitly enabled via configuration.
        'ocr_provider' => env('DOCUMENT_OCR_PROVIDER', 'local'),
        'azure_endpoint' => env('AZURE_DOCUMENT_ENDPOINT', ''),
        'azure_key' => env('AZURE_DOCUMENT_KEY', ''),
        'azure_model' => env('AZURE_DOCUMENT_MODEL', 'prebuilt-layout'),
        'azure_poll_attempts' => env('AZURE_DOCUMENT_POLL_ATTEMPTS', 15),
        'azure_poll_interval_ms' => env('AZURE_DOCUMENT_POLL_INTERVAL_MS', 1000),
        'tesseract_path' => env('DOCUMENT_SCREENING_TESSERACT_PATH', ''),
        'pdftoppm_path' => env('DOCUMENT_SCREENING_PDFTOPPM_PATH', ''),
        'ollama_enabled' => env('DOCUMENT_SCREENING_OLLAMA_ENABLED', false),
        'ollama_url' => env('DOCUMENT_SCREENING_OLLAMA_URL', 'http://127.0.0.1:11434'),
        'ollama_model' => env('DOCUMENT_SCREENING_OLLAMA_MODEL', ''),
        'grade_vision_model' => env('DOCUMENT_SCREENING_GRADE_VISION_MODEL', 'qwen3-vl:2b-instruct'),
    ],
    'audition_intelligence' => [
        'performer_identity_enabled' => env('ARTEMIS_PERFORMER_IDENTITY_ENABLED', false),
        // Offer a separate opt-in at submission. Older videos are not enrolled.
        'performer_identity_student_opt_in' => env('ARTEMIS_PERFORMER_IDENTITY_STUDENT_OPT_IN',
            rtrim((string) env('APP_URL', ''), '/') === 'https://artemis-portal.online'),
        // One existing video revision authorized for an identity-only review on this portal.
        'approved_performer_rechecks' => rtrim((string) env('APP_URL', ''), '/') === 'https://artemis-portal.online'
            ? ['APP-2026-042' => 1] : [],
        // An approved, one-time reference replacement for this opted-in video.
        'approved_performer_reference_replacements' => rtrim((string) env('APP_URL', ''), '/') === 'https://artemis-portal.online'
            ? ['APP-2026-044' => 1] : [],
        // Local processing remains the default. Cloud providers require explicit configuration.
        'pdftotext_path' => env('AUDITION_INTELLIGENCE_PDFTOTEXT_PATH', ''),
        'ollama_enabled' => env('AUDITION_INTELLIGENCE_OLLAMA_ENABLED', false),
        'ollama_url' => env('AUDITION_INTELLIGENCE_OLLAMA_URL', 'http://127.0.0.1:11434'),
        'ollama_model' => env('AUDITION_INTELLIGENCE_OLLAMA_MODEL', ''),
        // Dance videos have no duration minimum. The 100 MB upload ceiling is
        // retained in ApplicationController to protect request and disk capacity.
        'minimum_video_seconds' => 0,
        // Optional advisory scoring: local sampled frames or Gemini video/audio.
        // Results remain separate from trainer ratings and OCA decisions.
        'video_ai_enabled' => env('AUDITION_VIDEO_AI_ENABLED', false),
        'video_ai_provider' => env('AUDITION_VIDEO_AI_PROVIDER', 'ollama'),
        'video_ai_local_fallback' => env('AUDITION_VIDEO_AI_LOCAL_FALLBACK', true),
        'gemini_api_key' => env('GEMINI_API_KEY', ''),
        'gemini_model' => env('GEMINI_VIDEO_MODEL', 'gemini-3.8-flash'),
        'gemini_poll_attempts' => env('GEMINI_VIDEO_POLL_ATTEMPTS', 20),
        'gemini_max_seconds' => env('GEMINI_VIDEO_MAX_SECONDS', 600),
        'gemini_poll_interval_ms' => env('GEMINI_VIDEO_POLL_INTERVAL_MS', 1000),
        'video_ai_model' => env('AUDITION_VIDEO_AI_MODEL', 'qwen3-vl:2b-instruct'),
        'ffmpeg_path' => env('AUDITION_VIDEO_FFMPEG_PATH', ''),
        'video_ai_frame_count' => env('AUDITION_VIDEO_AI_FRAME_COUNT', 8),
        'video_ai_timeout_seconds' => env('AUDITION_VIDEO_AI_TIMEOUT_SECONDS', 300),
    ],
];
