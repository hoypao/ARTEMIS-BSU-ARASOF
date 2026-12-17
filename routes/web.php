<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminReportController;
use App\Http\Controllers\AdminOpsController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\AuditionCallController;
use App\Http\Controllers\AuditionOnboardingController;
use App\Http\Controllers\AuditionWorkerController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EventsController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SpartanController;
use App\Http\Controllers\StudentDashboardController;
use App\Http\Controllers\StudentArchiveController;
use App\Http\Controllers\StipendBudgetController;
use App\Http\Controllers\TrainingController;
use App\Http\Controllers\TrackController;
use App\Http\Controllers\AdmissionAppealController;
use App\Http\Controllers\FacultyComplianceController;
use App\Http\Controllers\DocumentScreeningController;
use App\Http\Controllers\TrainerDashboardController;
use App\Http\Controllers\NotificationReadController;
use App\Http\Controllers\AuditionVideoNotificationController;
use App\Http\Controllers\RpagMemberController;
use App\Http\Controllers\FinanceWorkflowController;
use App\Http\Controllers\ExcuseLetterController;
use Illuminate\Support\Facades\Route;

// ---------------- Public pages ----------------
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/events', [EventsController::class, 'index'])->name('events');
Route::get('/track', [TrackController::class, 'page'])->name('track');
Route::post('/track/lookup', [TrackController::class, 'lookup'])->name('track.lookup');
Route::get('/appeal/apply', [AdmissionAppealController::class, 'showForm'])->name('appeal.apply');
Route::post('/appeal/apply', [AdmissionAppealController::class, 'submit'])->name('appeal.submit');
Route::get('/ask-spartan', [SpartanController::class, 'page'])->name('ask-spartan');
Route::post('/chat', [SpartanController::class, 'chat'])->name('chat');

Route::match(['get','post'], '/adviser/letter/{token}', [ExcuseLetterController::class, 'receipt'])
    ->where('token', '[a-f0-9]{64}')->middleware('throttle:40,1')->name('academic.excuse.receipt');

// ---------------- Auth ----------------
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::get('/logout', [AuthController::class, 'logout'])->name('logout');
Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->name('password.email');
Route::get('/reset-password', [AuthController::class, 'showResetPassword'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');

// ---------------- Student ----------------
Route::middleware('role:student')->group(function () {
    Route::get('/student/dashboard', [StudentDashboardController::class, 'index'])->name('student.dashboard');
    Route::get('/student/applications/progress', [StudentDashboardController::class, 'progress'])->name('student.applications.progress');
    Route::post('/applications/apply', [ApplicationController::class, 'apply'])->name('applications.apply');
    Route::post('/applications/resubmit', [ApplicationController::class, 'resubmit'])->name('applications.resubmit');
    Route::post('/events/rsvp', [EventsController::class, 'rsvp'])->name('events.rsvp');
    Route::post('/programs/interest', [\App\Http\Controllers\CulturalProgramController::class, 'interest'])->name('programs.interest');
    Route::post('/profile/photo', [StudentDashboardController::class, 'uploadPhoto'])->name('profile.photo.upload');
    Route::post('/benefits/report', [StudentDashboardController::class, 'submitBenefitReport'])->name('benefits.report.submit');
    Route::post('/academic/report/preview', [StudentDashboardController::class, 'previewAcademicReport'])
        ->middleware('throttle:grade-report')->name('academic.report.preview');
    Route::post('/academic/report', [StudentDashboardController::class, 'submitAcademicReport'])
        ->middleware('throttle:grade-report')->name('academic.report.submit');
    Route::post('/academic/excuse-requests', [ExcuseLetterController::class, 'submit'])->name('academic.excuse.submit');
    Route::post('/academic/excuse-requests/cancel', [ExcuseLetterController::class, 'cancel'])->name('academic.excuse.cancel');
    Route::post('/applications/pathfit-evidence', [ApplicationController::class, 'submitPathfitEvidence'])->name('applications.pathfit-evidence');
});

Route::middleware('role:student,admin')->group(function () {
    Route::get('/academic/reports/{reportId}/document', [StudentDashboardController::class, 'viewAcademicReportDocument'])
        ->whereNumber('reportId')->name('academic.reports.document');
});

// ---------------- Trainer ----------------
Route::middleware('role:trainer')->group(function () {
    Route::get('/trainer/dashboard', [TrainerDashboardController::class, 'index'])->name('trainer.dashboard');
    Route::post('/trainer/hours', [TrainerDashboardController::class, 'updateHours'])->name('trainer.hours.update');
    Route::post('/trainer/endorse', [TrainerDashboardController::class, 'endorseApplication'])->name('trainer.endorse');
    Route::post('/trainer/audition/rate', [TrainerDashboardController::class, 'rateAudition'])->name('trainer.audition.rate');
    Route::post('/trainer/service-attendance', [FinanceWorkflowController::class, 'submitTrainerAttendance'])->name('trainer.attendance.submit');
    Route::post('/trainer/student-activity-reports', [FinanceWorkflowController::class, 'submitStudentActivityReport'])->name('trainer.student-activities.submit');
    Route::post('/trainer/honorarium-claims', [FinanceWorkflowController::class, 'submitHonorariumClaim'])->name('trainer.claims.submit');
    Route::post('/trainer/documents', [FinanceWorkflowController::class, 'uploadTrainerDocument'])->name('trainer.documents.upload');
    Route::post('/trainer/service-records/{kind}/{recordId}/resubmit', [FinanceWorkflowController::class, 'resubmitTrainerRecord'])
        ->whereIn('kind', ['attendance', 'students', 'documents', 'claims'])->whereNumber('recordId')
        ->name('trainer.service-records.resubmit');
});

Route::middleware('role:admin')->group(function () {
    Route::post('/applications/review', [ApplicationController::class, 'review'])->name('applications.review');
});
Route::middleware('role:student,admin,trainer')->group(function () {
    Route::get('/applications/documents/{documentId}', [ApplicationController::class, 'viewDocument'])
        ->whereNumber('documentId')->name('applications.documents.view');
});

Route::middleware('role:student,admin')->group(function () {
    Route::get('/benefits/{benefitId}/completion-file', [StudentDashboardController::class, 'viewBenefitCompletionFile'])
        ->whereNumber('benefitId')->name('benefits.completion-file.view');
    Route::get('/academic/excuse-letters/{requestId}', [ExcuseLetterController::class, 'show'])
        ->whereNumber('requestId')->name('academic.excuse.show');
});
Route::middleware('role:trainer,admin')->group(function () {
    Route::post('/training', [TrainingController::class, 'create'])->name('training.create');
    Route::post('/training/{id}/scan', [TrainingController::class, 'scan'])->whereNumber('id')->name('training.scan');
    Route::post('/training/{id}', [TrainingController::class, 'update'])->whereNumber('id')->name('training.update');
    Route::get('/training/{id}/sheet', [TrainingController::class, 'sheet'])->whereNumber('id')->name('training.sheet');
    Route::get('/trainer/documents/{documentId}', [FinanceWorkflowController::class, 'viewTrainerDocument'])
        ->whereNumber('documentId')->name('trainer.documents.view');
});
Route::middleware('role:admin')->group(function () {
    Route::get('/admission-appeals/{appealId}/documents/{document}', [AdmissionAppealController::class, 'viewDocument'])
        ->whereNumber('appealId')->whereIn('document', ['certificates', 'recommendation', 'school-statement'])
        ->name('admission-appeals.documents.view');
});
Route::middleware('role:admin')->group(function () {
    Route::post('/faculty-complaints/update', [FacultyComplianceController::class, 'update'])->name('faculty-complaints.update');
});

// Notification content remains role-owned by each dashboard. These shared
// endpoints persist only the signed-in user's read receipts across devices.
Route::middleware('role:student,admin,trainer')->group(function () {
    Route::get('/notifications/read-state', [NotificationReadController::class, 'state'])->name('notifications.read-state');
    Route::post('/notifications/read-state', [NotificationReadController::class, 'mark'])->name('notifications.mark-read');
});
Route::get('/notifications/audition-videos', AuditionVideoNotificationController::class)
    ->middleware('role:student,admin,trainer')->name('notifications.audition-videos');

// ---------------- Admin ----------------
Route::middleware(['role:admin', 'throttle:30,1'])->prefix('admin/audition-worker')->group(function () {
    Route::get('/session', [AuditionWorkerController::class, 'session']);
    Route::post('/preview', [AuditionWorkerController::class, 'preview']);
    Route::post('/claim', [AuditionWorkerController::class, 'claim']);
    Route::get('/performer-reference/{token}', [AuditionWorkerController::class, 'performerReference'])
        ->where('token', '[a-f0-9]{32}');
    Route::get('/review-performer-reference/{application}', [AuditionWorkerController::class, 'reviewPerformerReference'])
        ->whereNumber('application');
    Route::post('/complete', [AuditionWorkerController::class, 'complete']);
    Route::post('/replace-performer-reference', [AuditionWorkerController::class, 'replacePerformerReference']);
    Route::post('/retry', [AuditionWorkerController::class, 'retry'])->name('admin.audition-worker.retry');
});

Route::middleware('role:admin')->group(function () {
    Route::get('/admin/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/admin/student-stipends/transactions/{budgetYear?}', [AdminDashboardController::class, 'index'])
        ->whereNumber('budgetYear')->name('admin.stipends.transactions');
    Route::get('/admin/student-stipends/{budgetYear?}', [AdminDashboardController::class, 'index'])
        ->whereNumber('budgetYear')->name('admin.stipends.index');
    Route::get('/admin/qeo-kpi', [AdminDashboardController::class, 'index'])->name('admin.qeo.index');
    Route::post('/admin/stipend-budget', [StipendBudgetController::class, 'store'])->name('admin.stipend-budget');
    Route::get('/admin/student-archive', [AdminDashboardController::class, 'archivePane'])->name('admin.student-archive.pane');
    Route::post('/admin/student-archive', [StudentArchiveController::class, 'update'])->name('admin.student-archive.update');
    Route::get('/admin/events', [AdminDashboardController::class, 'index'])->name('admin.events.index');
    Route::get('/admin/dashboard/attention', [AdminDashboardController::class, 'attention'])->name('admin.dashboard.attention');
    Route::get('/admin/applications/directory', [AdminDashboardController::class, 'applicationDirectory'])->name('admin.applications.directory');
    Route::get('/admin/applications/{application}/audition-video-status', [AdminDashboardController::class, 'auditionVideoStatus'])
        ->whereNumber('application')->middleware('throttle:30,1')->name('admin.applications.audition-video-status');
    Route::get('/admin/reports/export', [AdminReportController::class, 'export'])->name('admin.reports.export');
    Route::get('/admin/audition-calls', [AuditionCallController::class, 'index'])->name('admin.audition-calls');
    Route::post('/admin/audition-calls/save', [AuditionCallController::class, 'save'])->name('admin.audition-calls.save');
    Route::post('/admin/audition-calls/transition', [AuditionCallController::class, 'transition'])->name('admin.audition-calls.transition');
    Route::post('/admin/audition-calls/reschedule', [AuditionCallController::class, 'reschedule'])->name('admin.audition-calls.reschedule');
    Route::post('/admin/audition-calls/evaluators', [AuditionCallController::class, 'assignEvaluator'])->name('admin.audition-calls.evaluators');
    Route::post('/admin/audition-onboarding/{applicationId}', [AuditionOnboardingController::class, 'store'])
        ->whereNumber('applicationId')->name('admin.audition-onboarding.store');
    Route::post('/admin/applications/review', [ApplicationController::class, 'review'])->name('admin.applications.review');
    Route::post('/admin/documents/screen', [DocumentScreeningController::class, 'screen'])->name('admin.documents.screen');
    Route::post('/admin/documents/{documentId}/use-corrected-resume', [DocumentScreeningController::class, 'useCorrectedResume'])
        ->whereNumber('documentId')->name('admin.documents.use-corrected-resume');
    Route::post('/admin/events/save', [AdminOpsController::class, 'events'])->name('admin.events.save');
    Route::post('/admin/events/attendance', [AdminOpsController::class, 'attendance'])->name('admin.events.attendance');
    Route::post('/admin/events/checkin', [AdminOpsController::class, 'checkin'])->name('admin.events.checkin');
    Route::get('/admin/events/{eventId}/practice-rsvps', [AdminOpsController::class, 'eventPracticeRoster'])
        ->whereNumber('eventId')->name('admin.events.practice-rsvps');
    Route::post('/admin/announcements', [AdminOpsController::class, 'announcements'])->name('admin.announcements');
    Route::post('/admin/faculty-complaints', [FacultyComplianceController::class, 'update'])->name('admin.faculty-complaints');
    Route::post('/admin/trainer-accounts', [AdminOpsController::class, 'createTrainerAccount'])->name('admin.trainer-accounts');
    Route::post('/admin/trainer-evaluations', [AdminOpsController::class, 'trainerEvaluations'])->name('admin.trainer-evaluations');
    Route::post('/admin/trainer-engagements', [AdminOpsController::class, 'trainerEngagements'])->name('admin.trainer-engagements');
    Route::post('/admin/honoraria', [AdminOpsController::class, 'honoraria'])->name('admin.honoraria');
    Route::post('/admin/finance/trainer-attendance', [FinanceWorkflowController::class, 'reviewTrainerAttendance'])->name('admin.finance.trainer-attendance');
    Route::post('/admin/finance/trainer-documents', [FinanceWorkflowController::class, 'reviewTrainerDocument'])->name('admin.finance.trainer-documents');
    Route::post('/admin/finance/honorarium-claims', [FinanceWorkflowController::class, 'reviewHonorariumClaim'])->name('admin.finance.honorarium-claims');
    Route::get('/admin/finance/payment-requests/{kind}/{id}', [FinanceWorkflowController::class, 'paymentRequest'])
        ->whereIn('kind', ['stipend','honorarium'])->whereNumber('id')->name('admin.finance.payment-request');
    Route::post('/admin/finance/stipend-intake', [ApplicationController::class, 'createOcaStipendIntake'])->name('admin.finance.stipend-intake');
    Route::post('/admin/finance/stipend-intake/evidence', [ApplicationController::class, 'uploadOcaStipendEvidence'])->name('admin.finance.stipend-intake.evidence');
    Route::post('/admin/finance/stipend-attendance', [FinanceWorkflowController::class, 'recordStipendAttendance'])->name('admin.finance.stipend-attendance');
    Route::post('/admin/finance/stipend-attendance/review', [FinanceWorkflowController::class, 'reviewStipendAttendance'])->name('admin.finance.stipend-attendance.review');
    Route::post('/admin/finance/stipend-disbursements', [FinanceWorkflowController::class, 'advanceStipendDisbursement'])->name('admin.finance.stipend-disbursements');
    Route::post('/admin/academic/excuse-requests/forward', [ExcuseLetterController::class, 'forward'])->middleware('throttle:12,1')->name('admin.academic.excuse-forward');
    Route::post('/admin/academic/excuse-requests', [ExcuseLetterController::class, 'review'])->name('admin.academic.excuse-review');
    Route::post('/admin/bantog-evaluators', [AdminOpsController::class, 'bantogEvaluators'])->name('admin.bantog-evaluators');
    Route::post('/admin/partnerships', [AdminOpsController::class, 'partnerships'])->name('admin.partnerships');
    Route::post('/admin/equipment', [AdminOpsController::class, 'equipmentItems'])->name('admin.equipment');
    Route::post('/admin/equipment-loans', [\App\Http\Controllers\EquipmentLoanController::class, 'store'])->name('admin.equipment-loans.store');
    Route::post('/admin/equipment-loans/{loanId}/return', [\App\Http\Controllers\EquipmentLoanController::class, 'receive'])
        ->whereNumber('loanId')->name('admin.equipment-loans.receive');
    Route::post('/admin/equipment-maintenance', [AdminOpsController::class, 'equipmentMaintenance'])->name('admin.equipment-maintenance');
    Route::post('/admin/procurement', [AdminOpsController::class, 'procurementRequests'])->name('admin.procurement');
    Route::post('/admin/resource-sharing', [AdminOpsController::class, 'resourceShareRequests'])->name('admin.resource-sharing');
    Route::post('/admin/loss-reports', [AdminOpsController::class, 'equipmentLossReports'])->name('admin.loss-reports');
    Route::post('/admin/admission-appeals', [AdminOpsController::class, 'admissionAppeals'])->name('admin.admission-appeals');
    Route::post('/admin/academic-support', [AdminOpsController::class, 'academicSupport'])->name('admin.academic-support');
    Route::post('/admin/settings', [AdminOpsController::class, 'settings'])->name('admin.settings.save');
    Route::post('/admin/landing-gallery', [\App\Http\Controllers\LandingGalleryController::class, 'store'])->name('admin.landing-gallery.store');
    Route::post('/admin/landing-gallery/manage', [\App\Http\Controllers\LandingGalleryController::class, 'update'])->name('admin.landing-gallery.manage');
    Route::post('/admin/qeo-measurements', [AdminOpsController::class, 'qeoMeasurements'])->name('admin.qeo-measurements');
    Route::post('/admin/qeo-measurements/{measurementId}/verify', [AdminOpsController::class, 'verifyQeoMeasurement'])
        ->whereNumber('measurementId')->name('admin.qeo-measurements.verify');
    Route::post('/admin/rpag-members', [RpagMemberController::class, 'storeMember'])->name('admin.rpag-members.store');
    Route::get('/admin/rpag-members/onboarding/{applicationId}', [AuditionOnboardingController::class, 'show'])
        ->whereNumber('applicationId')->name('admin.rpag-members.onboarding.show');
    Route::post('/admin/rpag-members/onboarding/{applicationId}', [AuditionOnboardingController::class, 'store'])
        ->whereNumber('applicationId')->name('admin.rpag-members.onboarding.store');
    Route::get('/admin/rpag-members/onboarding-queue', [RpagMemberController::class, 'onboardingQueue'])->name('admin.rpag-members.onboarding-queue');
    Route::post('/admin/rpag-members/student-search', [RpagMemberController::class, 'searchStudents'])->name('admin.rpag-members.student-search');
    Route::post('/admin/rpag-members/recommendation', [RpagMemberController::class, 'recommendMember'])->name('admin.rpag-members.recommendation');
    Route::post('/admin/rpag-members/profile', [RpagMemberController::class, 'updateProfile'])->name('admin.rpag-members.profile');
    Route::post('/admin/rpag-members/participation', [RpagMemberController::class, 'storeParticipation'])->name('admin.rpag-members.participation');
    Route::post('/admin/rpag-members/reviews', [RpagMemberController::class, 'storeReview'])->name('admin.rpag-members.reviews');
});
