<?php

function managementRoleMatrix(): array {
    return [
        'Manager' => [
            'permissions' => ['manage_bookings', 'view_logs', 'view_reports'],
            'work' => [
                'Track daily operations and pending escalations',
                'Assign tasks to operations/support and monitor SLA',
                'Review weekly KPIs and report to Admin'
            ]
        ],
        'HR' => [
            'permissions' => ['manage_users'],
            'work' => [
                'Onboard/offboard staff and maintain role mapping',
                'Handle policy, attendance and compliance records',
                'Coordinate hiring and staffing workflows'
            ]
        ],
        'Operations' => [
            'permissions' => ['manage_rooms', 'manage_bookings', 'manage_tickets'],
            'work' => [
                'Review room listing quality and owner compliance',
                'Monitor booking lifecycle: Pending, Active, Completed',
                'Resolve booking/rent disputes with support team'
            ]
        ],
        'Finance' => [
            'permissions' => ['manage_bookings', 'view_reports'],
            'work' => [
                'Reconcile payments and payout data',
                'Validate refunds and cancellation settlements',
                'Publish monthly revenue and rent reports'
            ]
        ],
        'Sales' => [
            'permissions' => ['manage_rooms', 'view_reports'],
            'work' => [
                'Acquire new owners and improve listing conversions',
                'Track lead funnel and booking conversion rates',
                'Coordinate outreach campaigns with marketing'
            ]
        ],
        'Support' => [
            'permissions' => ['manage_tickets', 'view_logs'],
            'work' => [
                'Handle buyer/owner support tickets and incidents',
                'Troubleshoot login/chat/call/account issues',
                'Escalate technical issues to operations/dev'
            ]
        ],
        'Marketing' => [
            'permissions' => ['manage_content', 'view_reports'],
            'work' => [
                'Manage blogs/content calendar and publish updates',
                'Run social/email campaigns for room traffic',
                'Track engagement metrics and optimize campaigns'
            ]
        ]
    ];
}

function managementRoleWork(string $role): array {
    $matrix = managementRoleMatrix();
    return $matrix[$role]['work'] ?? ['No role definition configured yet.'];
}

function managementRolePermissions(string $role): array {
    $matrix = managementRoleMatrix();
    return $matrix[$role]['permissions'] ?? [];
}

