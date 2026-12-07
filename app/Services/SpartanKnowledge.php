<?php

namespace App\Services;

/** Curated guidance from the supplied OCA manual/WIs; never an approval engine. */
class SpartanKnowledge
{
    public static function topics(): array
    {
        $manual = 'Culture and Arts Development Manual';
        return [
            'stipend' => [
                'aliases' => ['stipend', 'allowance', 'sweldo', 'bayad training', 'sahod', 'stippend'],
                'reply' => "**Student stipend**
The manual provides **Php 60 per hour** for qualified regular/special training and actual performances. This is not automatic payment for joining an event.

Applicants must be bona fide undergraduates, active official RPAG members for at least **two consecutive semesters**, have key competition roles, and have no failing grades in the credited two semesters. Selection, authorized approval, and available funds still apply.",
                'facets' => [
                    'apply' => "**Apply for a stipend**\nSign in, open Applications, choose Student Stipend, complete the form, and submit the required membership, grades, consent, and certified performance evidence. Follow the announced OCA deadline. Selection and authorized endorsement/approval are still required.",
                    'documents' => "**Stipend requirements**
1. Accomplished application and list of performances certified by the trainer and OCA Head.
2. Consent form.
3. Registrar-certified true copies of grades from the preceding academic year.
4. Copy of the membership certificate.

Use the checklist on your application form and submit before the OCA deadline. OCA prepares the endorsement documents.",
                    'first_year' => "**Can a first-year student receive a stipend immediately?**
Hindi automatic. The manual requires at least **two consecutive semesters of active official RPAG membership**, qualifying competition participation, and no failing grades in those credited semesters. It takes effect in the school year following application, subject to selection, approval, and funds. You can begin with auditions, training, and keeping participation records.",
                    'amount' => "**Stipend rate: Php 60 per hour** of qualified regular/special training and actual performances, as stated in the supplied manual. Verified hours, eligibility, approval, and available funds apply. This is not a guaranteed monthly amount or an automatic event reward.",
                    'eligibility' => "**Who may apply for a stipend?**
A bona fide BatStateU undergraduate who has been an active official RPAG member for at least two consecutive semesters, played key competition roles, and has no failing grades during the credited two semesters. The committee assesses candidates; endorsement/approval and available funds are required.",
                    'deadline' => "The manual does not give one permanent stipend deadline. Follow the current OCA announcement and the application form. Applications beyond the announced deadline are not accepted. I cannot invent a deadline or payment date.",
                    'report' => "Stipend recipients submit an end-of-semester final report with documentation such as photos, videos, or written feedback of completed competitions/activities and how the stipend supported their development.",
                ], 'source' => "$manual, pp. 36-37; WI-OCA-05", 'action' => 'Open student applications', 'path' => '/student/dashboard?tab=applications',
            ],
            'pathfit' => [
                'aliases' => ['pathfit', 'path fit', 'pe exemption', 'exempt sa pe', 'physical education exemption', 'exemption'],
                'reply' => "**PATHFit exemption**
Active RPAG members in good academic, behavioral, and attendance standing may request exemption when their training meets the required physical demands. Submit a written request with trainer/OCA certification of participation, schedules, physical demands, and completed training hours.

The assigned **PATHFit faculty member reviews the request**. Membership or an event RSVP alone does not grant exemption.",
                'facets' => [
                    'documents' => "**For a PATHFit request, prepare:**
1. Written exemption request for the assigned PATHFit faculty member.
2. Trainer/OCA Head certification of involvement and physical demands.
3. Training hours, schedules, and participation evidence.

Follow the application checklist. Faculty review determines whether the training aligns with the PATHFit outcomes.",
                    'first_year' => "A first-year student can ask about PATHFit exemption if actively participating in RPAG and meeting the stated academic, attendance, behavioral, and equivalent-training criteria. There is no automatic exemption for first-year members; the assigned PATHFit faculty member reviews the written request and evidence.",
                    'grade' => "The manual provides a 1.00 grade upon submission of the required documentation for the exemption. The PATHFit faculty member can withhold the grade when documents are incomplete. I cannot grant an exemption or change a grade.",
                ], 'source' => "$manual, pp. 38-39; WI-OCA-04", 'action' => 'Open student applications', 'path' => '/student/dashboard?tab=applications',
            ],
            'bantog' => [
                'aliases' => ['bantog', 'recognition', 'cultural excellence award', 'awards'],
                'reply' => "**BANTOG recognition**
BANTOG honors student achievement in culture and arts through application, nomination, evaluation, and an awards ceremony. General criteria include undergraduate enrollment, at least **two years of university residency**, active RPAG membership within two years, no failing grades, relevant artistic participation, and the required endorsements.",
                'facets' => [
                    'documents' => "**BANTOG evidence**
Prepare clear certificates for training/seminars, production or presentation participation, and awards with the placement readable. Use the prescribed application template and obtain the required trainer, OCA Head, and Chancellor endorsements. The live form provides the submission checklist.",
                    'first_year' => "Regular BANTOG selection requires at least **two years of university residency**, so first-year enrollment alone does not meet that criterion. Build your participation and achievement records and ask OCA about the current recognition call.",
                    'scoring' => "The manual's BANTOG evidence weights are **20% training/seminars, 40% production/presentation, and 40% awards achieved**. Clear supporting certificates are required. The authorized evaluators determine the official score; this chat does not award recognition.",
                    'deadline' => "OCA announces the BANTOG application period. The supplied manual is not a current event calendar, so check the latest notice or ask OCA for the official deadline.",
                ], 'source' => "$manual, pp. 31-35; WI-OCA-10", 'action' => 'Open student applications', 'path' => '/student/dashboard?tab=applications',
            ],
            'audition' => [
                'aliases' => ['audition', 'recruitment', 'join rpag', 'sali rpag', 'sumali', 'tryout', 'try out', 'audtion'],
                'reply' => "**Join an RPAG through auditions**
University students interested in the Resident Performing Arts Groups can apply for an open audition. Sign in, open Applications, select Audition / Recruitment and the available call, complete your performer information, and submit the requested evidence. Follow the published schedule and OCA instructions.

Evaluation and an official decision are required; submitting an application does not confirm membership.",
                'facets' => [
                    'documents' => "For auditions, complete the Performer Profile and provide the evidence requested by the selected call/application form. Audition criteria and membership certification are part of the authorized OCA process. Requirements can differ by discipline; I will not invent a universal upload checklist.",
                    'first_year' => "Yes, first-year university students interested in RPAG may check open auditions. Selection still depends on the published criteria, evaluator review, and official decision. Joining does not automatically qualify you for stipend, PATHFit exemption, or BANTOG.",
                    'deadline' => "Use the date, registration window, venue, and instructions on the selected audition call. I cannot supply an official audition deadline from the manual alone.",
                ], 'source' => 'WI-OCA-03: Audition / Recruitment of RPAG Members', 'action' => 'Open student applications', 'path' => '/student/dashboard?tab=applications',
            ],
            'appeal' => [
                'aliases' => ['admission appeal', 'appeal', 'apela', 'college admission', 'entrance exam'],
                'reply' => "**Admission appeal through cultural and artistic excellence**
Submit an appeal letter to the campus Testing and Admission Office (TAO), with competition certificates/medals/awards, trainer recommendations, and a secondary-school culture and arts participation statement. Eligibility and artistic evidence must be evaluated.

The campus TAO forwards appeals through TAO-Central Administration for the University President's final approval. OCA or this assistant cannot guarantee admission.",
                'source' => "$manual, pp. 15-16; WI-OCA appeal instruction", 'action' => 'Track an application or appeal', 'path' => '/track',
            ],
            'external' => [
                'aliases' => ['external participation', 'external invitation', 'endorsement', 'invitation', 'off campus', 'intermission'],
                'reply' => "**External cultural participation**
External invitations for RPAG presentations/intermissions go through OCA coordination and authorized endorsement. Prepare the invitation and activity details, and use the requirements on the relevant application form. Do not treat a submitted request as permission to travel or represent the University. Follow OCA's approved participation and travel instructions.",
                'source' => 'WI-OCA-06: External Invitation Endorsement for Culture and Arts Presentations / Intermissions', 'action' => 'Open student applications', 'path' => '/student/dashboard?tab=applications',
            ],
            'academic' => [
                'aliases' => ['excuse letter', 'excused absence', 'absent', 'make up class', 'class schedule', 'mentoring', 'tutoring', 'academic support'],
                'reply' => "**Academic support for student artists**
For official cultural competitions, OCA sends written communication noted by VCAA and approved by the Chancellor to the relevant colleges at least **five days before** the competition. Official university events/competitions may support excused absences; the faculty concerned sets make-up classes or alternative assignments.

For mentoring, student artists may request help; OCA identifies needs using requests/grades and transmits them to the College Dean. An RSVP alone is not an excuse letter.",
                'source' => "$manual, pp. 19-20", 'action' => 'Open student support', 'path' => '/student/dashboard?tab=support',
            ],
            'first_year' => [
                'aliases' => ['first year', '1st year', 'freshman', 'benefits', 'benepisyo', 'student benefits'],
                'reply' => "**Starting as a first-year student artist**
You can explore open auditions, RPAG training, and cultural activities. Keep your membership, participation, training, and achievement records.

Benefits have separate conditions:
- Stipend: at least two consecutive semesters of active official RPAG membership plus the other criteria, approval, and funds.
- PATHFit: active participation, equivalent training, evidence, and faculty review.
- Regular BANTOG: at least two years of university residency and the other recognition criteria.

Walang automatic allowance, exemption, or award just for joining an event.",
                'source' => "$manual, pp. 32, 36-39; WI-OCA-03", 'action' => 'Explore cultural events', 'path' => '/events',
            ],
            'track_application' => [
                'aliases' => ['track application', 'track my application', 'application status', 'status application', 'status ng application', 'my application', 'check application', 'application code', 'aplication status'],
                'reply' => "**Track your application**
Sign in and open Applications, then view Application details for progress, student-visible remarks, and next steps. You can also use Track Application with your reference and matching Student ID or email. This chat cannot disclose another student's record.",
                'source' => 'ARTEMIS application tracking workflow', 'action' => 'Track application', 'path' => '/track',
            ],
            'stages' => [
                'aliases' => ['stages', 'progress', 'workflow', 'application process', 'approval process'],
                'reply' => "**Application progress**
Open Application details to see the stage and next action for your application type. Auditions show Registration, OCA Screening, Trainer Evaluation, OCA Decision, and Result Released. Other services have their own stage labels.

Only authorized personnel record reviews and release decisions. AI guidance does not approve an application.",
                'source' => 'ARTEMIS service-specific progress tracking', 'action' => 'Track application', 'path' => '/track',
            ],
            'status_meaning' => [
                'aliases' => ['pending', 'under review', 'evaluation status', 'approved', 'status meaning', 'status'],
                'reply' => "**Understanding your application status**\nPending: submitted and waiting for review.\nUnder Review: the office is checking the record.\nEvaluation: the assigned reviewer is evaluating it.\nIncomplete: read the student-visible remarks for corrections.\nApproved / Rejected: check the officially released outcome and next steps.\n\nAn approved application does not by itself confirm a stipend payment or authorize every activity. Open Application details for your service-specific progress.",
                'source' => 'ARTEMIS application status and progress workflow', 'action' => 'Track application', 'path' => '/track',
            ],
            'corrections' => [
                'aliases' => ['missing document', 'missing documents', 'incomplete', 'correction', 'resubmit', 'reupload', 'kulang', 'ibalik', 'rejected'],
                'reply' => "**Missing evidence or a returned application**
Open your application details and read the student's visible remarks. Upload the requested correction using the available correction control, then follow the next step shown. If the record is rejected, ask OCA which remedy applies; do not assume a new submission changes the decision. Keep your original reference.",
                'source' => 'ARTEMIS application correction workflow', 'action' => 'Open student applications', 'path' => '/student/dashboard?tab=applications',
            ],
            'documents' => [
                'aliases' => ['documents', 'requirements', 'requirements needed', 'what to upload', 'attachments', 'requirements po'],
                'reply' => "**Which service are you applying for?**
Requirements differ for auditions, stipend, PATHFit exemption, BANTOG, external participation, and admission appeals. Tell me the service, for example: 'Stipend requirements' or 'PATHFit documents'. The selected application form is the current upload checklist.",
                'source' => 'OCA service-specific Work Instructions', 'action' => 'Open student applications', 'path' => '/student/dashboard?tab=applications',
            ],
            'apply' => [
                'aliases' => ['how do i apply', 'how to apply', 'paano mag apply', 'pano mag apply', 'magapply', 'submit application', 'apply'],
                'reply' => "**How to apply**
1. Sign in to your student account.
2. Open Applications and choose Submit application.
3. Select the service and complete the required information.
4. Upload the listed evidence and submit.
5. Keep your reference and follow progress in Application details.

Which service do you need: audition, stipend, PATHFit, BANTOG, or external participation?",
                'source' => 'ARTEMIS student application workflow', 'action' => 'Open student applications', 'path' => '/student/dashboard?tab=applications',
            ],
            'events' => [
                'aliases' => ['events', 'event', 'calendar', 'activities', 'rsvp', 'festival', 'schedule', 'deadline', 'kailan'],
                'reply' => "**Events and schedules**
Open Events for the published date, venue, audience, registration availability, and participation requirements. Sign in to register where available. Some events need an approved application or travel/conduct acknowledgement.

A 'Sample schedule' is demonstration data, not an official campus announcement. The manual is not a live calendar, so I will not invent event dates or deadlines.",
                'source' => 'ARTEMIS public event records and registration rules', 'action' => 'View events', 'path' => '/events',
            ],
            'contact' => [
                'aliases' => ['contact', 'email', 'phone', 'office hours', 'saan office', 'oca office', 'kausap'],
                'reply' => "**Contact OCA**
Email: oca.arasof@g.batstate-u.edu.ph
Campus contact listed in ARTEMIS: (043) 425-0139
BatStateU ARASOF-Nasugbu Campus, Nasugbu, Batangas.

Ask OCA to confirm current office hours, deadlines, and any updated requirements.",
                'source' => 'ARTEMIS published OCA contact information', 'action' => 'View contact information', 'path' => '/#siteFooter',
            ],
            'login' => [
                'aliases' => ['login', 'log in', 'sign in', 'password', 'account', 'register', 'sign up'],
                'reply' => "**Account access**
Use the ARTEMIS login page and your issued account credentials. For a forgotten password, use Forgot password. If you do not yet have an account, follow the current account instructions on the login page or contact OCA. Never send your password in this chat.",
                'source' => 'ARTEMIS account access workflow', 'action' => 'Open login', 'path' => '/login',
            ],
            'help' => [
                'aliases' => ['help', 'topics', 'what can you do', 'tulong'],
                'reply' => "I can explain auditions, first-year opportunities, stipend eligibility/rate/documents, PATHFit, BANTOG, admission appeals, external participation, academic support, application tracking, corrections, and event registration.

Ask in English or Filipino. I use the supplied OCA guidance and ARTEMIS workflows; I do not make official decisions.",
                'source' => 'OCA manual and service Work Instructions', 'action' => 'Explore student services', 'path' => '/#services',
            ],
            'greeting' => [
                'aliases' => ['hello', 'hi', 'hey', 'kumusta', 'good morning', 'good afternoon', 'salamat', 'thank you'],
                'reply' => "Hello! Kumusta? I can help you understand student artist services and their requirements. Ask me about auditions, stipend, PATHFit, BANTOG, or tracking an application.",
                'source' => '', 'action' => 'Explore student services', 'path' => '/#services',
            ],
        ];
    }

    public static function normalize(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        $text = str_replace(['1st-year', 'first-year', 'freshmen', 'path-fit', 'path fit'], ['first year', 'first year', 'first year', 'pathfit', 'pathfit'], $text);
        return trim(preg_replace('/[^\pL\pN]+/u', ' ', $text) ?? '');
    }

    public static function facet(string $input): ?string
    {
        $text = self::normalize($input);
        foreach ([
            'first_year' => ['first year', '1st year', 'freshman', 'bagong student'],
            'documents' => ['requirements', 'requirement', 'document', 'documents', 'upload', 'attachments', 'kailangan ipasa', 'ipapasa', 'papeles'],
            'apply' => ['how do i apply', 'how to apply', 'paano mag apply', 'pano mag apply'],
            'amount' => ['magkano', 'how much', 'rate', 'per hour', 'amount'],
            'deadline' => ['deadline', 'kailan', 'when', 'schedule', 'payment date'],
            'grade' => ['grade', 'grado', '1 00'],
            'scoring' => ['score', 'scoring', 'weights', 'percent', 'porsyento'],
            'report' => ['report', 'completion'],
            'eligibility' => ['eligible', 'eligibility', 'qualified', 'qualify', 'pwede', 'sino', 'who can', 'who may'],
        ] as $facet => $terms) {
            foreach ($terms as $term) {
                if (str_contains(' '.$text.' ', ' '.$term.' ')) return $facet;
            }
        }
        return null;
    }

    public static function match(string $input, ?string $previous = null): ?string
    {
        $text = self::normalize($input);
        $tokens = explode(' ', $text);
        $topics = self::topics();
        $best = null;
        $score = 0;
        // Named services outweigh a generic 'apply', 'hello', or 'requirements'.
        foreach ($topics as $id => $topic) {
            foreach ($topic['aliases'] as $alias) {
                $alias = self::normalize($alias);
                $words = explode(' ', $alias);
                $exact = str_contains(' '.$text.' ', ' '.$alias.' ');
                $matched = $exact;
                if (!$exact) {
                    $matched = true;
                    foreach ($words as $word) {
                        $found = in_array($word, $tokens, true);
                        if (!$found && strlen($word) >= 5) {
                            foreach ($tokens as $token) {
                                if (strlen($token) >= 5 && levenshtein($word, $token) <= 1) { $found = true; break; }
                            }
                        }
                        if (!$found) { $matched = false; break; }
                    }
                }
                if (!$matched) continue;
                $specific = in_array($id, ['stipend','pathfit','bantog','audition','appeal','external','academic','corrections'], true) ? 100 : 0;
                $candidate = $specific + ($exact ? 12 : 6) + count($words) * 3;
                if ($id === 'greeting') $candidate = 1;
                if ($candidate > $score) { $best = $id; $score = $candidate; }
            }
        }
        $followup = self::facet($input) !== null && count($tokens) <= 9;
        if ($previous && isset($topics[$previous]) && $followup && ($best === null || in_array($best, ['documents','events','first_year'], true))) {
            return $previous;
        }
        return $best;
    }

    public static function answer(string $input, ?string $previous = null): array
    {
        $topic = self::match($input, $previous);
        if ($topic === null) {
            return ['topic' => null, 'reply' => "I do not have a verified answer to that in the supplied OCA guidance. Try naming the service, such as 'stipend requirements', 'PATHFit', or 'admission appeal'. For a case-specific or updated policy decision, contact OCA.", 'sources' => [], 'actions' => [['label' => 'See supported topics', 'path' => '/ask-spartan']]];
        }
        $entry = self::topics()[$topic];
        $facet = self::facet($input);
        return [
            'topic' => $topic,
            'reply' => $entry['facets'][$facet ?? ''] ?? $entry['reply'],
            'sources' => $entry['source'] ? [$entry['source']] : [],
            'actions' => [['label' => $entry['action'], 'path' => $entry['path']]],
        ];
    }
}
