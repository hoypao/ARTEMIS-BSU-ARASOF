<?php

/**
 * Controlled-policy traceability used by the OCA Policy Guide.
 *
 * Keep this registry descriptive. It must not create requirements, scores, or
 * authorities that are absent from the controlled Work Instruction/manual.
 */
function artemis_policy_registry(): array
{
    return [
        [
            'code' => 'WI-OCA-02',
            'title' => 'Admission Appeal for Exceptional Cultural Achievement',
            'scope' => 'Prospective applicants only',
            'authority' => 'OCA records the review and final system decision; historical TAO records remain read-only.',
            'controls' => ['Public intake boundary', 'Evidence screening', 'OCA-owned stage history', 'Decision authority record'],
            'system_status' => 'Implemented',
        ],
        [
            'code' => 'WI-OCA-03',
            'title' => 'Talent Sourcing, Audition, and RPAG Recruitment',
            'scope' => 'Student Artist audition/recruitment',
            'authority' => 'OCA controls the call and final result; assigned trainers/evaluators record evaluation evidence.',
            'controls' => ['Approved/published audition calls', 'Named evaluator assignment', 'Panel completion gate', 'OCA final decision', 'Orientation and membership confirmation'],
            'system_status' => 'Implemented with controlled-form gap',
            'gap' => 'Exact FO-OCA-02 rubric weights and passing rules remain unconfigured until the controlled form is supplied.',
        ],
        [
            'code' => 'WI-OCA-04',
            'title' => 'PATHFit Exemption',
            'scope' => 'Active Student Artists requesting PATHFit exemption',
            'authority' => 'PATHFit faculty records the academic finding; OCA monitors the application record.',
            'controls' => ['Initial qualification', 'End-of-semester evidence', 'Faculty decision basis', 'Grade transmittal status'],
            'system_status' => 'Implemented',
        ],
        [
            'code' => 'WI-OCA-05',
            'title' => 'Student Artist Stipend',
            'scope' => 'Eligible active Student Artists',
            'authority' => 'OCA verifies attendance evidence and records external authority/payment references.',
            'controls' => ['Verified attendance ledger', 'Php 60/hour calculation', 'Release tracking', 'Completion report'],
            'system_status' => 'Implemented',
        ],
        [
            'code' => 'WI-OCA-06',
            'title' => 'External Invitation and Participation',
            'scope' => 'Authorized external cultural participation',
            'authority' => 'OCA coordinates and records the authorized endorsement.',
            'controls' => ['Invitation evidence', 'Trainer endorsement where required', 'OCA decision record'],
            'system_status' => 'Implemented',
        ],
        [
            'code' => 'WI-OCA-09',
            'title' => 'Faculty Non-compliance',
            'scope' => 'Verified faculty compliance cases',
            'authority' => 'OCA reviews evidence; the College Dean and authorized officials own disciplinary outcomes.',
            'controls' => ['Complaint intake', 'Evidence review', 'Role-controlled stages', 'Outcome audit trail'],
            'system_status' => 'Implemented',
        ],
        [
            'code' => 'WI-OCA-10',
            'title' => 'BANTOG Recognition',
            'scope' => 'Student Artist cultural achievement recognition',
            'authority' => 'OCA records evaluation evidence and the authorized result.',
            'controls' => ['Evidence checklist', 'Evaluator records', 'Scoring fields', 'Decision record'],
            'system_status' => 'Implemented',
        ],
        [
            'code' => 'BOR Manual Art. V-VI-IX',
            'title' => 'Academic Continuity, Trainers, Honoraria, and Stipends',
            'scope' => 'Support notices, trainer service, attendance, claims, and release records',
            'authority' => 'ARTEMIS calculates from verified evidence only; authorized offices retain approval and payment authority.',
            'controls' => ['Five-day official notice safeguard', 'Private seasonal documents', 'Verified service attendance', 'Separate calculation and payment states'],
            'system_status' => 'Implemented',
        ],
    ];
}

function artemis_official_talent_policy(): array
{
    return [
        'basis' => 'Culture and Arts Development Manual, Article IV and WI-OCA-03',
        'qualification' => 'Applicant registers through an approved, published audition call and submits only the evidence required by the controlled instruction.',
        'evaluation' => 'Assigned trainers/evaluators record human evaluation evidence. ARTEMIS does not generate a pass/fail result.',
        'decision' => 'OCA reviews panel completion and records the final decision and reference.',
        'recognition' => 'After a released acceptance, OCA records the FO-OCA-02 evaluation reference, completed orientation, FO-OCA-03 performer profile, and issued CE-OCA-01 certificate before confirming RPAG membership.',
        'pending' => 'Exact rubric weights, thresholds, and controlled form wording must come from FO-OCA-02/FO-OCA-03; none are invented in ARTEMIS.',
    ];
}
