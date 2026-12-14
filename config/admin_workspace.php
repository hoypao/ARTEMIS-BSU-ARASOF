<?php

return [
    'groups' => [
        ['label' => 'Overview', 'items' => [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'layout-dashboard', 'purpose' => 'Current queues and office activity'],
        ]],
        ['label' => 'Applications & recruitment', 'icon' => 'folder-open', 'items' => [
            ['key' => 'applications', 'label' => 'Applications', 'icon' => 'files', 'purpose' => 'Student applications, evidence and OCA decisions'],
            ['key' => 'audition-calls', 'label' => 'Audition Calls', 'icon' => 'calendar-check-2', 'purpose' => 'Create calls and assign evaluator panels'],
            ['key' => 'appeals', 'label' => 'Prospective Appeals', 'icon' => 'user-round-plus', 'purpose' => 'Separate intake for prospective applicants'],
            ['key' => 'talent', 'label' => 'RPAG Members & Talent', 'icon' => 'scan-search', 'purpose' => 'Membership records and advisory talent fit'],
        ]],
        ['label' => 'People & support', 'icon' => 'users', 'items' => [
            ['key' => 'trainers', 'label' => 'Trainers', 'icon' => 'graduation-cap', 'purpose' => 'Trainer qualifications, contracts and honoraria'],
            ['key' => 'academic', 'label' => 'Academic Support', 'icon' => 'book-open-check', 'purpose' => 'Class excuses, grade monitoring and mentorship'],
            ['key' => 'training', 'label' => 'Training Attendance', 'icon' => 'scan-line', 'purpose' => 'Session rosters, QR scans and verified training hours'],
            ['key' => 'finance', 'label' => 'Student Stipends', 'icon' => 'hand-coins', 'purpose' => 'Verified attendance and stipend release records'],
        ]],
        ['label' => 'Office operations', 'icon' => 'briefcase-business', 'items' => [
            ['key' => 'events', 'label' => 'Events', 'icon' => 'calendar-days', 'purpose' => 'Schedules, registration and attendance'],
            ['key' => 'announcements', 'label' => 'Announcements', 'icon' => 'megaphone', 'purpose' => 'Publish notices to the right audience'],
            ['key' => 'partnerships', 'label' => 'Partnerships', 'icon' => 'handshake', 'purpose' => 'Agency records and MOA coordination'],
            ['key' => 'equipment', 'label' => 'Equipment & Materials', 'icon' => 'boxes', 'purpose' => 'Inventory, procurement, sharing and care'],
        ]],
        ['label' => 'Quality & records', 'icon' => 'clipboard-check', 'items' => [
            ['key' => 'student-archive', 'label' => 'Student Archive', 'icon' => 'archive', 'purpose' => 'Find and archive graduated students by SR code'],
            ['key' => 'compliance', 'label' => 'Faculty Compliance', 'icon' => 'shield-check', 'purpose' => 'Complaint review and Dean coordination'],
            ['key' => 'kpi', 'label' => 'QEO KPI', 'icon' => 'chart-no-axes-combined', 'purpose' => 'Quality objectives and accountable evidence'],
            ['key' => 'reports', 'label' => 'Reports', 'icon' => 'chart-bar-big', 'purpose' => 'Read-only rankings, analytics and exports'],
        ]],
        ['label' => 'Administration', 'items' => [
            ['key' => 'settings', 'label' => 'Settings', 'icon' => 'settings-2', 'purpose' => 'Account, service targets and site content'],
        ]],
    ],
];
