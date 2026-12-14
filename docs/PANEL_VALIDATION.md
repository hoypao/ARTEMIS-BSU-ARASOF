# ARTEMIS | Final defense action register

Batangas State University ARASOF–Nasugbu · Culture and Arts Office · 14 December 2026

**Scope.** These are the local technical results recorded on 14 December 2026, before deployment. They cover the nine final defense recommendations. Production checks and independent evaluation by participants are separate steps. Individual application IDs, scores and recording details are kept out of this public checklist.

## 1. Panel checklist

| # | Recommendation | Status | Evidence and next step |
|---|---|---|---|
| 1 | Repeat evaluation, validate and revise Chapters 4 and 5 | Partial | Technical checks and draft text below. Final findings await participant data and reference ratings. |
| 2 | Emphasize the main heading | Complete locally | At 1440 and 390 px, the heading measured 30 and 23 px respectively at CSS weight 850. Subheadings use 15 px. |
| 3 | Replace the book icon | Complete locally | The heading now uses the existing badge-check icon. |
| 4 | Move benefits under Grade evidence & standing | Complete locally | Student → Support → Grade evidence & standing. All four personal benefit choices remain. Profile, Events, Auditions and Training link here. |
| 5 | Automate ratings and check accuracy | Partial | A complete dance score satisfies the evaluation step without a trainer score. No automatic admission. Accuracy awaits independent ratings. |
| 6 | Improve evaluation of submitted dance videos | Partial | Two matching files were analyzed using multiple movement samples and audio. New live uploads, additional routines and reference comparisons remain. |
| 7 | Track training attendance and absences | Complete locally | One roster entry per member, duplicate rejection, trainer certification, OCA verification, absence on close and cancellation were checked. Physical scanning still requires a device. |
| 8 | Archive after confirmed graduation | Complete locally | OCA confirmation archives in one operation. Repetition creates no second action. Restore and preservation of history were checked. |
| 9 | Show stipend budget utilization | Complete locally | Dashboard and Finance share the annual campus report. The actual local 2026 allocation is unset. OCA needs the budget amount and official reference for a real rate. |

## 2. Evidence from the local checks

The 15 December follow-up passed 125 unit tests with 526 assertions and the isolated browser test for training forms. The additional worker check rejects an empty preview before contacting the queue. No live scores were submitted in these checks. The results below describe the original 14 December validation.

- PHP unit suite passed 124 tests and 521 assertions with database access disabled. All 41 changed PHP and Blade files passed PHP syntax checks. The selected Git changes passed whitespace checks.
- The local integration script passed 30 checks on the existing transactional database. It exercised controllers with role sessions. Outbound email was suppressed and the retry queue was simulated. Temporary changes were rolled back. Counts were compared and all 15 saved trainer rating rows matched their original checksum. No new test database was created.
- One Chrome form test passed for close, verify, QR-only verification and cancellation. Chrome also rendered local Laravel dashboard responses at 1440 and 390 px with external requests blocked. The student benefit switch, finance link, five archive sections, five OCA criteria, trainer completion label and retry display were checked. The browser used prepared sessions and temporary assessment states. Live sign-in, the hosted queue and physical cameras were outside this run.
- The full feature suite requires a separate configured fixture database. It was not run. No paid model calls were used for these tests.

### Dance evaluation

The 15 December follow-up passed 128 unit tests with 559 assertions, including a simulated queued submission with a matching file digest. The portal recomputed all five criteria, accepted the total only for that document and revision, and wrote only to the simulated AI assessment. A read-only local dashboard check also confirmed that the trainer sees an action alert when an evaluation is required and no such alert when feedback is optional. OCA now sees registration availability separately from publication status.

Two more local analyses of the same consented file produced five scores each. Timing, musicality and stage presence repeated. Coordination differed between runs, and technique differed from the earlier assessment. These results demonstrate coverage and a reproducibility limitation. A fresh hosted submission, independent evaluator comparisons and the live role checks remain outstanding.

Each criterion is worth 20 points. A numeric rating requires all five. Missing audio, unsupported scores, repeated or invalid timestamps and a stale submission cannot provide a complete automatic rating. A valid zero is different from a missing value. No admission cutoff was introduced. The OCA decision and any trainer evaluation remain separate.

Two consented local previews verified the original file fingerprints and used multiple movement samples, pose tracking and audio analysis. Both gave five scores and reproduced the stored totals. This small comparison cannot establish accuracy, fairness or repeatability across styles and recordings.

A separate check reused recorded evidence in a rolled-back revision. OCA saw all five criteria and the total. Screening advanced to OCA Decision with zero trainer evaluations for that revision. The application stayed in Evaluation. An old revision could not satisfy the gate. The CSV contained the numeric score without raw findings. A simulated failed assessment showed a retry action and no total. A trainer could not retry. OCA could queue one retry, with a second request rejected. No historical assessments were converted in place. Other disciplines retain their existing evaluation rules.

### Attendance, archive and finance

- The trainer recorded time in at 3 PM and time out at 5:02 PM for a session that ended at 5 PM. The 10-minute break produced 110 verified minutes. The student history and the evidence available to OCA for claims agreed. Verification alone creates no payment. QR-only attendance without certification remains separate from stipend credit.
- A cancelled session retained its original scan and counted neither absence nor hours. Its time slot was reusable. Closing a replacement session with no scans recorded an absence. A single missing scan remains a discrepancy for review. Excused students stay separate.
- OCA → Quality & records → Student Archive → find the full SR code → confirm graduation → Confirm graduation & archive. An expired SR code alone does not trigger archiving. A student could not confirm graduation. Missing confirmation and a mismatched SR code could not archive the account. The confirmed account disappeared from the active roster and an existing student session was redirected to login. Applications, training minutes, evaluations, assessments, membership and the payment-history count remained accessible to OCA. Restore brought the eligible member back. Only one student was already archived locally after rollback.
- The rate is the sum of released payments with a reference and payment date in the selected calendar year through today, divided by the campus allocation for the same year, multiplied by 100. Remaining balance equals allocation less releases. A temporary ₱10,000 allocation and ₱600 documented release produced 6% and ₱9,400 remaining. Missing references and a prior-year release were excluded. Missing or zero allocations yield no percentage. The local 2026 database had ₱0 documented releases and no allocation after rollback. QEO headcounts are separate.

## 3. Repeat evaluation with participants

- [ ] Record the build, environment, date, device, role, expected result, observed result, evidence reference and issue number for each task. Use approved accounts and consented recordings. Keep personal identifiers out of the manuscript.
- [ ] Students locate benefits from Profile and Support on phone and desktop, compare requirements, switch personal checks and review grade evidence. Capture task completion, errors and feedback.
- [ ] With consent, submit a new MP4 or MOV and a permitted downloadable Google Drive file. Verify correct application, timing evidence, criterion scores, total, explanation, trainer access and OCA export. Check unreadable, silent, unavailable worker and corrected submissions. Confirm no duplicate score or automatic admission.
- [ ] Have qualified dance evaluators independently rate the same recordings with the five 20-point criteria before viewing model results. Include different styles, skill levels, framing, preparation and difficult audio. Define the comparison and acceptable error before reviewing the results. Report absolute differences per criterion and total, evaluator disagreement and the number of clips with no score.
- [ ] Trainer and OCA scan actual student QR codes at entry and exit. Repeat a scan, miss one, excuse a member, close a session and cancel another. Compare the roster, student view, report and verified claim minutes. Confirm unauthorized actions fail.
- [ ] With an approved graduate record, check the OCA confirmation, repeated request, active lists, restricted student login and historical records. Only restore when authorized.
- [ ] OCA compares the selected annual allocation, references and release dates with the official ledger. Reconcile the rate, remaining balance, prior years, no allocation and missing references. Verify students and trainers cannot access the OCA budget.
- [ ] Collect the approved evaluation instrument, participant counts by role, anonymized responses and signed validation records. Re-test corrected defects and retain the evidence. Revise Chapters 4 and 5 after reviewing those results.

## 4. Suggested manuscript text

### Chapter 4 — Technical validation

The revised ARTEMIS implementation placed benefit requirements and eligibility checks within Grade Evidence and Standing. The local system accepted a complete dance rating based on five equally weighted criteria while reserving the admission decision for OCA. In a controlled attendance exercise, the recorded schedule and break yielded 110 verified minutes. Repeating a graduation confirmation created one archive action and preserved the student's history. The annual budget calculation returned 6% for a temporary allocation of ₱10,000 and a documented release of ₱600. Each of the two local dance previews produced five supported scores. These observations describe technical behavior. Independent ratings and participant responses are still needed to evaluate accuracy and usability.

### Chapter 5 — Conclusions and next steps

The checks support the use of a shared training roster, an explicit graduation confirmation and a common annual budget calculation across the tested local workflows. The system can produce a numerical dance rating when all five criteria have supporting evidence. The next evaluation should compare those scores with independent evaluator ratings, examine cases where scoring could not be completed and measure task completion with students, trainers and OCA staff. Claims about improved accuracy, satisfaction or deployment readiness should be based on the resulting evidence.

## 5. Setup and repeatable technical checks

The local migration was applied once. For another installation, back up first and run only the migration below using the project's PHP 8.3 executable from the project root. The code-only Hostinger path can also provision the table on the first authorized cancellation if its database account can create tables. The migration deliberately retains cancellation history on rollback. Verify deployment and the schema before allowing cancellations.

```powershell
php artisan migrate --path=database/migrations/2026_12_14_030000_add_training_cancellations.php
```

Keep the web app and processing worker on the same code revision. Ensure the worker has FFmpeg, Ollama with the configured vision model and the existing MediaPipe and librosa setup. Restart the relevant long-running worker after release. Use the local audition-video queue for local submissions. The Hostinger worker runs on the authorized laptop while online. The commands below are alternatives for their respective environments.

```powershell
php artisan queue:work audition-video --queue=audition-video --timeout=3300
php artisan artemis:hostinger-worker
```

Run unit and browser checks with PHP 8.3 and the installed project dependencies. The separate integration script uses a local transactional fixture dataset. It temporarily changes records and can advance auto-increment counters even after rollback. Use it only with permission on an isolated local copy with an active trainer and member, an OCA officer, a stipend in Evidence Review and a consented dance application with all five criteria. The exercise uses training slots on 14 and 15 December 2026. Never run the integration script on Hostinger or against working records.

```powershell
php vendor/bin/phpunit --testsuite Unit
node --test tests/training-forms.test.cjs
# Optional, local fixtures only. Replace the placeholder with the fixture code.
php scripts/check-panel-recommendations.php --rollback APP-YYYY-NNN
```

## 6. Changed files

For release checks, see [Hostinger deployment](HOSTINGER_DEPLOYMENT.md) and [online audition previews](HOSTINGER_AUDITIONS.md).

| Path | Purpose |
|---|---|
| `app/Console/Commands/HostingerAuditionWorker.php` | Report processing failures and keep preview mode separate from the live queue. |
| `app/Http/Controllers/AdminDashboardController.php` | Show automatic ratings separately from trainer input and retrieve archived trainer and video history. |
| `app/Http/Controllers/AdminReportController.php` | Add the current automatic dance score to the OCA application CSV and remove duplicate numeric columns. |
| `app/Http/Controllers/ApplicationController.php` | Allow validated ratings through screening and evaluation. Keep OCA in charge of the decision. |
| `app/Http/Controllers/AuditionWorkerController.php` | Validate returned evidence, bind scores to the current submission and accept one eligible OCA retry. |
| `app/Http/Controllers/StudentArchiveController.php` | Check the OCA role and lock the matched student for repeat-safe graduation and restore. |
| `app/Http/Controllers/TrainerDashboardController.php` | Show automatic completion, count outstanding trainer work and exclude archived stipend applicants. |
| `app/Http/Controllers/TrainingController.php` | Cancel an open session with OCA confirmation and block further changes or scans. |
| `app/Jobs/ReviewAuditionVideo.php` | Check consent, source and revision, save the assessment and preserve a prior score after an unsuccessful recheck. |
| `app/Services/AuditionIntelligenceService.php` | Check media decoding, collect time-based evidence and return explicit processing results. |
| `app/Services/AuditionScore.php` | Rebuild the five scores, explanation and total and validate automatic completion. |
| `app/Services/AuditionVideoNotifications.php` | Identify completed automatic ratings and exclude archived accounts from active review alerts. |
| `app/Services/StudentRecordsSchema.php` | Define cancellation storage with one row per training session. |
| `app/Services/TrainingAttendance.php` | Apply cancellation rules to roster status, event cards, history, next training and claim evidence. |
| `app/Support/audition_workflow.php` | Evaluate the current document and revision. Preserve the existing evaluator rules for other cases. |
| `app/Support/eligibility_engine.php` | Recognize complete dance scoring in OCA review guidance. |
| `database/migrations/2026_12_14_030000_add_training_cancellations.php` | Provision cancellation history without rewriting earlier sessions. |
| `public/assets/css/student-records.css` | Style the main benefits heading, comparison layout and responsive financial summary. |
| `resources/views/pages/admin_dashboard.blade.php` | Show scores, errors, retry, OCA actions and a shared annual budget snapshot. |
| `resources/views/pages/student_dashboard.blade.php` | Link Profile to the benefits section in Support. |
| `resources/views/partials/admin_dashboard_overview.blade.php` | Include utilization on the OCA overview. |
| `resources/views/partials/admin_finance_policy.blade.php` | Reuse the same reporting year and budget data in Finance. |
| `resources/views/partials/admin_student_archive.blade.php` | Identify the single graduation confirmation and archive action. |
| `resources/views/partials/archive_activity.blade.php` | Display trainer and video assessment histories alongside training and payment records. |
| `resources/views/partials/stipend_snapshot.blade.php` | Show allocation, releases, balance, rate and the missing-budget state. |
| `resources/views/partials/student_benefits_guide.blade.php` | Keep the general benefits and eligibility comparison next to personalized checks. |
| `resources/views/partials/student_eligibility.blade.php` | Use a prominent heading and badge-check icon and retain interactive requirements. |
| `resources/views/partials/student_event_attendance.blade.php` | Link the events view to the relocated benefits section. |
| `resources/views/partials/student_recruitment_guide.blade.php` | Link the audition guide to the relocated benefits section. |
| `resources/views/partials/student_support.blade.php` | Place benefits inside Grade evidence & standing and keep the grade upload available. |
| `resources/views/partials/student_training.blade.php` | Explain cancelled training and link to the relocated eligibility checks. |
| `resources/views/partials/trainer_dance_video_review.blade.php` | Separate automatic ratings, previous results and missing evidence for trainers. |
| `resources/views/partials/training_event_card.blade.php` | Identify cancelled sessions in the events list. |
| `resources/views/partials/training_report.blade.php` | Show cancellation in the training report. |
| `resources/views/partials/training_workspace.blade.php` | Add OCA cancellation controls, reason and the locked roster state. |
| `routes/web.php` | Add the OCA scoring retry route with existing role and rate limits. |
| `scripts/check-panel-recommendations.php` | Exercise the local controllers with rollback, mail suppressed and a simulated retry queue. |
| `tests/Feature/AuditionIntelligenceWorkflowTest.php` | Update the consent fixture and processing failure assertions for the separate feature suite. |
| `tests/Unit/AuditionIntelligenceServiceTest.php` | Check the analyzed résumé and updated scoring states. |
| `tests/Unit/AuditionWorkerTest.php` | Include soundtrack evidence in worker preview tests. |
| `tests/Unit/CloudEvidenceProvidersTest.php` | Use a playable audiovisual fixture and reject a metadata-only file. Provider responses are mocked. |
| `tests/Unit/PanelRecommendationsTest.php` | Cover scoring limits, revision binding, evidence gaps and cancelled sessions. |
| `tests/training-forms.test.cjs` | Verify that the cancellation button submits the correct action alongside close and verification. |
| `docs/PANEL_VALIDATION.md` | Panel action register, setup, measured results and repeat-evaluation checklist. |
| `scripts/hostinger/package.php` and `scripts/hostinger/verify.php` | Include and verify the GitHub build number and commit in the deployment package. |
