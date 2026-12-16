# ARTEMIS online dance auditions

## Starting the laptop

1. Keep the laptop awake and connected to the internet. Start Ollama with the installed vision model. The ARTEMIS folder needs PHP 8.3, FFmpeg and the local MediaPipe and librosa installation.
2. Open `start-hostinger-ai.bat` in the ARTEMIS project folder. Type the site password for `artemisaccess`, then the active OCA email and ARTEMIS password. Password input stays hidden. Keep all credentials out of chat, source control and command arguments.
3. Wait for **Connected. Listening for new online auditions.** Keep that window open. One worker handles all students in sequence. OCA and trainers can refresh the application after processing.
4. Stop with Ctrl+C when idle. Reopen the launcher after a restart or if the login expires. New submissions wait in the Hostinger queue while the laptop is offline. An interrupted reservation can take up to an hour to become available again.

## Checking a deployment

Run these commands from the project folder in PowerShell. Enter the code of an existing, consented dance application. Preview checks the five scoring criteria and reports the face result when the student opted in on that submission and the local face models are available. Preview leaves the stored assessment, trainer evaluations and queue unchanged. The second command also compares hosted documents and profile photos to local files, which requires the local database.

```powershell
$code = Read-Host "Consented application code"
.\start-hostinger-ai.bat --preview=$code --once
.\start-hostinger-ai.bat --verify-files --preview=$code --once
```

Check `storage/logs/hostinger-auditions.log` for sign-in, file checks and score totals. Timing, Technique, Coordination, Musicality and Stage Presence each carry 20 points. A complete, current dance assessment can satisfy evaluation. Missing evidence leaves the total blank. OCA can retry eligible failures. The worker never submits the trainer's evaluation or the OCA decision. Scores can vary between runs.

## Hosting requirements

- Keep directory protection enabled. This worker connects to `https://artemis-portal.online` through HTTPS and an active OCA session. It does not open a public port on the laptop. Interactive reCAPTCHA on the login form requires a different authentication flow.
- Include `routes/web.php`, `app/Http/Controllers/AuditionWorkerController.php` and the matching `app/Services/AuditionIntelligenceService.php` in server releases. Keep the same scoring version on the laptop. Refresh any cached Laravel routes during deployment.
- Keep the existing database queue for `audition-video`. Leave server-side model inference disabled when the laptop provides the model. A second server-side queue consumer for this queue can take a job without having the required model.
- The laptop fetches the private file stored at submission, including imported Drive videos. It verifies the file hash before processing. The server checks the current revision, document, consent, reservation and evidence before saving the AI result. If the document changed, review the corrected submission. An unsupported music audition needs trainer review.
