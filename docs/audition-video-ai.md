# Audition video AI scoring

ARTEMIS can create a provisional dance rubric from movement samples and the soundtrack. Trainers confirm or replace each criterion score, and OCA records the final decision.

## Local runtime requirements

1. Install FFmpeg on the ARTEMIS host.
2. Run Ollama locally and install `qwen3-vl:2b-instruct` with `ollama pull qwen3-vl:2b-instruct`.
3. Configure `.env`:

```dotenv
AUDITION_VIDEO_AI_ENABLED=true
AUDITION_VIDEO_AI_MODEL=qwen3-vl:2b-instruct
AUDITION_VIDEO_FFMPEG_PATH=C:\path\to\ffmpeg.exe
AUDITION_VIDEO_AI_FRAME_COUNT=8
AUDITION_VIDEO_AI_TIMEOUT_SECONDS=300
```

`AUDITION_INTELLIGENCE_OLLAMA_URL` controls the local Ollama endpoint and defaults to `http://127.0.0.1:11434`.

After changing `.env`, run:

```powershell
C:\xampp\php83\php.exe artisan config:clear
```

Run `php artisan migrate` to create the queue tables. On Windows, `serve.bat` starts the local video worker. On a deployment host, run `php artisan queue:work audition-video` under the process supervisor and restart it after configuration or code changes. The worker and web app need access to the same database and private storage.

### Local soundtrack and body tracking

Install the optional Python 3.12 runtime for librosa beat detection and MediaPipe body tracking. From the project root on Windows, run:

```powershell
$danceRuntime = 'storage/app/artemis-dance-ai'
New-Item -ItemType Directory -Path $danceRuntime -Force | Out-Null
uv venv --python 3.12 "$danceRuntime/runtime"
uv pip install --python "$danceRuntime/runtime/Scripts/python.exe" "librosa==0.11.0" "mediapipe==0.10.32"
curl.exe -fL -o "$danceRuntime/pose_landmarker_full.task" "https://storage.googleapis.com/mediapipe-models/pose_landmarker/pose_landmarker_full/float16/1/pose_landmarker_full.task"
```

With this runtime installed, ARTEMIS compares the beat detected in the soundtrack with the dancer's tracked joints. All clip processing runs locally. The built-in FFmpeg rhythm check remains available when the Python runtime cannot run. Restart any long-running video worker after installing or updating the scoring code.

Musicality combines repeated body movement near audible accents with the amount of movement that follows those accents. Visible hand and foot articulation can support an accent. The reviewer can credit a subdivision when transients recur between the main beats. The ±50 ms check requires the resulting score range to stay within two points.

When OCA has checked the start of a dance, the review uses that timestamp for both visual samples and soundtrack comparison. Evidence timestamps still refer to the original video.

Submitting an audition validates the video and queues the analysis. The worker checks the submitted video's digest before scoring. Uploaded and Drive-linked videos use private application storage for both analysis and playback. In the review screen, trainers can score the video while analysis is pending or refresh later for suggestions. If AI scoring is unavailable, the trainer evaluates the video manually.

An operator can queue a fresh advisory analysis of an open audition on its current video. Replace `APPLICATION_CODE` with the code from the application register and run `php artisan artemis:recheck-audition-ai APPLICATION_CODE`. The worker saves fresh suggestions when the clip and review are still current. Saved trainer evaluations and official decisions are separate from the recheck.

## What the trainer receives

In **Trainer → Auditions**, a first evaluation opens with suggested scores for criteria supported by timestamped observations. Review those marks and score the remaining criteria to see the total out of 100. If you adjust a suggestion, explain the change in Evaluator notes. Filling an unscored criterion requires only your mark. You can also flag an evidence quality issue for OCA and describe it in the same notes.

Submitting the recommendation saves the trainer's marks and the AI suggestions available at that review. In the OCA application view, open **Score breakdown** to see which marks matched, which were adjusted and which the trainer supplied. Earlier evaluations show their original recorded scores and remarks.

Dance review uses short, timestamped movement samples for Technique, Coordination, and Stage Presence. When the vision reviewer lacks enough Coordination observations, synchronized movement in the upper and lower video regions supports at most the competent level. For videos with a clear pulse and sufficient visible movement, ARTEMIS estimates **Timing** from the distance between motion peaks and the soundtrack beats. The local **Musicality** suggestion measures visible responses to audible accents and averages across 50 ms shifts in both directions. A spread of more than two points leaves Musicality for trainer scoring. The local comparison uses the interval covered by visual evidence within the first two minutes. The scorecard shows an advisory total when all five criteria have supporting evidence. The trainer checks intentional offbeats, isolations, phrasing, and camera movement against the original video.

In the OCA call criteria, put each assigned pose on a separate line using `mm:ss expected pose`. ARTEMIS compares up to six of these cues against frames at the specified times.

Band, brass band, rondalla and choir applicants can attach an MP4 or MOV with audio. Local audio processing marks changes in volume for playback. For a timed entrance, OCA can enter `mm:ss entry part name` in the call criteria. The timing check reports the closest detected attack within half a second and the offset in milliseconds. It cannot identify which instrument or voice produced that sound. For a sustained solo tone, enter `mm:ss note A4` using the expected note. ARTEMIS estimates a periodic pitch over 160 ms and reports its difference from the reference in cents (A4 = 440 Hz). An ensemble or backing track can dominate the measured pitch. The first ten minutes are analyzed.

A configured Gemini reviewer can suggest a full audio/video rubric when it returns timestamped evidence for all five criteria. For dance, ARTEMIS requests four video frames per second and requires two distinct Musicality timestamps. The trainer confirms the assessment and OCA records the official decision. The Culture and Arts Development Manual, Article IV Section 12 describes the training goals. The numeric advisory rubric is an ARTEMIS implementation choice. Use an OCA-approved call to specify the actual routine or musical entrances.

For a single Gemini recheck, create a key in [Google AI Studio](https://aistudio.google.com/api-keys) and set `GEMINI_API_KEY` in the private `.env`. Then run `php artisan artemis:recheck-audition-ai APPLICATION_CODE --gemini` with the relevant application code. This reads the current configuration in the command process and leaves the live queue's default provider in place. Gemini receives the clip and its audio for that recheck. A rejected or incomplete response leaves the existing advisory assessment in place.

Video files are limited to 100 MB. ARTEMIS keeps the reviewed clip in private application storage for inline playback by the applicant, OCA and assigned trainers.

## Student-owned Drive storage

In the audition form, open **Google Drive · Optional** to add a link to the individual video file. When the video link is the only source, it must allow downloading without sign-in. For a restricted link, attach the same clip. ARTEMIS keeps the reviewed video, the source link and a SHA-256 digest of the submitted bytes. Earlier records that only have a link use the Drive preview and its sharing settings.

Dance applicants submit a performer résumé and a performance video. No face photo is required. Existing photo attachments remain available to authorized reviewers.

### Enable direct upload to the student's Drive

1. In the university's Google Cloud project, enable the Google Drive API and configure the Google Auth Platform audience. If the app is in testing, add the designated Google test accounts.
2. Create an OAuth client of type **Web application**. Add the exact ARTEMIS origin under **Authorized JavaScript origins**, including the port for local testing (for example, `http://localhost:8000`). Use the deployed HTTPS origin for production.
3. Set `ARTEMIS_DRIVE_CLIENT_ID` in the deployment's `.env` to the issued public client ID, then run `php artisan config:clear`. Apply the site's usual configuration cache step if used in deployment.
4. Sign in as a student, open a supported call, attach media and select **Upload attached media to my Drive when I submit**. Choose the intended Google account. The browser uploads the attached files using the limited `drive.file` permission. ARTEMIS receives the resulting file links and the same attachments for review. The access token stays in the browser.
5. Open the links from student application documents, share the files with the assigned reviewers, and verify playback with the trainer's account. If the application submission fails after Google confirms the upload, the uploaded file remains in the student's Drive.

The direct-upload control appears when the deployment has a configured client ID. [Google browser authorization](https://developers.google.com/identity/oauth2/web/guides/use-token-model) · [Google Drive uploads](https://developers.google.com/workspace/drive/api/guides/manage-uploads)

## Optional performer identity check

A dance applicant can opt in to using the photo already uploaded to their account. The worker compares the face of the foreground dancer across several moving samples. OCA sees **Match**, **Mismatch**, or **Needs OCA review** when the check finishes. Group scenes, unclear footage and insufficient evidence may require manual verification. The result does not set the dance score, recommendation or admission decision.

OCA can locate Performer identity under the audition’s AI assessment. When processing is disabled it shows Check inactive. A mismatch is an advisory flag for OCA review. The existing photo remains the reference.

The university controls when to enable this processing. Use `ARTEMIS_PERFORMER_IDENTITY_ENABLED=true` in the application environment after approval for the intended use. Existing applications without this opt-in stay as they are. Disabling the setting stops new checks. A changed or missing reference requires manual review.

Use the local MediaPipe runtime, including OpenCV, and place these OpenCV Zoo models in `storage/app/artemis-dance-ai` on the scoring laptop. If the web server delegates scoring, keep these files on the scoring laptop only.

| Model | SHA-256 |
|---|---|
| [YuNet](https://github.com/opencv/opencv_zoo/tree/main/models/face_detection_yunet) `face_detection_yunet_2023mar.onnx` | `8f2383e4dd3cfbb4553ea8718107fc0423210dc964f9f4280604804ed2552fa4` |
| [SFace](https://github.com/opencv/opencv_zoo/tree/main/models/face_recognition_sface) `face_recognition_sface_2021dec.onnx` | `0ba9fbfa01b5270c96627c4ef784da859931e02f04419c829e83484087c34e79` |

Restart the existing audition worker after updating its code and verifying the models. The worker removes temporary copies after checking and retains no face vectors in ARTEMIS. The result stays tied to the audition video and the exact photo available at submission.
