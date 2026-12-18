<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Table Columns
    |--------------------------------------------------------------------------
    */

    'column.name' => 'Name',
    'column.guard_name' => 'Guard Name',
    'column.team' => 'Team',
    'column.roles' => 'Roles',
    'column.permissions' => 'Permissions',
    'column.updated_at' => 'Updated At',

    /*
    |--------------------------------------------------------------------------
    | Form Fields
    |--------------------------------------------------------------------------
    */

    'field.name' => 'Name',
    'field.guard_name' => 'Guard Name',
    'field.permissions' => 'Permissions',
    'field.team' => 'Team',
    'field.team.placeholder' => 'Select a team ...',
    'field.select_all.name' => 'Select All',
    'field.select_all.message' => 'Enables/Disables all Permissions for this role',

    /*
    |--------------------------------------------------------------------------
    | Navigation & Resource
    |--------------------------------------------------------------------------
    */

    'nav.group' => 'Filament Shield',
    'nav.role.label' => 'Roles',
    'nav.role.icon' => 'heroicon-o-shield-check',
    'resource.label.role' => 'Role',
    'resource.label.roles' => 'Roles',

    /*
    |--------------------------------------------------------------------------
    | Section & Tabs
    |--------------------------------------------------------------------------
    */

    'section' => 'Entities',
    'resources' => 'Resources',
    'widgets' => 'Widgets',
    'pages' => 'Pages',
    'custom' => 'Custom Permissions',

    /*
    |--------------------------------------------------------------------------
    | Messages
    |--------------------------------------------------------------------------
    */

    'forbidden' => 'You do not have permission to access',

    /*
    |--------------------------------------------------------------------------
    | Resource Permissions' Labels
    |--------------------------------------------------------------------------
    */

    'resource_permission_prefixes_labels' => [
        'view' => 'View',
        'view_any' => 'View Any',
        'create' => 'Create',
        'update' => 'Update',
        'delete' => 'Delete',
        'delete_any' => 'Delete Any',
        'force_delete' => 'Force Delete',
        'force_delete_any' => 'Force Delete Any',
        'restore' => 'Restore',
        'reorder' => 'Reorder',
        'restore_any' => 'Restore Any',
        'replicate' => 'Replicate',
    ],

    /*
    |--------------------------------------------------------------------------
    | Capital SAFI: permissions grouped by location
    |--------------------------------------------------------------------------
    */

    'capitalsafi' => [
        'permissions' => 'Permissions',
        'permissions_help' => 'Grouped by where users see them: sidebar, clusters, user menu and other screens.',
        'assigned' => 'assigned',
        'select_all' => 'Select all',
        'deselect_all' => 'Clear all',
        'select_section' => 'Select',
        'deselect_section' => 'Clear',
        'search' => 'Search',
        'search_placeholder' => 'Resource, page or permission…',
        'location' => 'Location',
        'all_locations' => 'All locations',
        'status' => 'Status',
        'all_statuses' => 'All',
        'with_permissions' => 'With permissions',
        'without_permissions' => 'Without permissions',
        'sidebar' => 'Sidebar',
        'user_menu' => 'User menu',
        'hidden' => 'Other screens',
        'additional' => 'Additional permissions',
        'other_permissions' => 'Other permissions',
        'used_from' => 'Used from :entity',
        'shown_in' => 'Shown in :entity',
        'belongs_to' => 'Belongs to :entity',
    ],
];
