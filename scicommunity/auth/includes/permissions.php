<?php
/**
 * Permission matrix (Amit, Week 6).
 * Dr Howard: record who can view, create, edit, delete, moderate and administer, and apply it
 * in PHP on every request, so changing a URL or a form field never gives extra access.
 * The same table is written out for the proposal in docs/permission-matrix.md.
 */

const ROLE_MODERATOR   = 5;
const ROLE_IT          = 6;
const ROLE_SUPER_ADMIN = 7;

const ROLE_LABELS = [
    1 => 'Guest',
    2 => 'Student',
    3 => 'Staff',
    4 => 'Web admin',
    5 => 'Moderator',
    6 => 'IT support',
    7 => 'Super admin',
];

/**
 * action => roles allowed. Anything not listed is denied.
 * Guests (1) never have an account: SCI Community is for SCI students and staff only.
 */
const PERMISSIONS = [
    // community
    'feed.view'          => [2, 3, 4, 5, 6, 7],
    'post.create'        => [2, 3, 4, 5, 7],
    'post.edit_own'      => [2, 3, 4, 5, 7],
    'post.delete_own'    => [2, 3, 4, 5, 7],
    'comment.create'     => [2, 3, 4, 5, 7],
    'reaction.add'       => [2, 3, 4, 5, 7],
    'user.follow'        => [2, 3, 4, 5, 7],
    'user.block'         => [2, 3, 4, 5, 6, 7],
    'content.report'     => [2, 3, 4, 5, 6, 7],
    'circle.join'        => [2, 3, 4, 5, 7],
    'circle.create'      => [2, 3, 4, 5, 7],   // Week 7: the creator becomes the organiser
    'event.view'         => [2, 3, 4, 5, 6, 7],
    'event.respond'      => [2, 3, 4, 5, 7],
    'event.create'       => [3, 4, 7],
    'alert.post'         => [3, 4, 7],
    'profile.view_other' => [2, 3, 4, 5, 7],   // and only if that person's privacy setting allows it
    // moderation
    'reports.handle'     => [5, 7],
    'content.hide'       => [5, 7],
    // administration
    'users.view'         => [4, 6, 7],
    'roles.change'       => [7],
    'audit.view'         => [7],               // Dr Howard: audit page for the super admin only
];

function can(string $action, ?int $roleId = null): bool
{
    $roleId ??= (int) ($_SESSION['role_id'] ?? 1);
    return in_array($roleId, PERMISSIONS[$action] ?? [], true);
}

/** Put at the top of a page or action. Signed-out visitors go to sign in; others get 403 and a log entry. */
function require_permission(string $action): void
{
    if (can($action)) {
        return;
    }
    if (isset($_SESSION['user_id'])) {
        log_action(get_db(), (int) $_SESSION['user_id'], 'ACCESS_DENIED', $action . ' ' . ($_SERVER['REQUEST_URI'] ?? ''));
        http_response_code(403);
        exit('You do not have permission to do this.');
    }
    header('Location: ' . app_url('auth/login.php'));
    exit;
}

/** Roles that get the shorter 15 minute idle timeout. */
function is_privileged_role(int $roleId): bool
{
    return in_array($roleId, [4, 5, 6, 7], true);
}

/**
 * Rank used by require_role() for older pages: guest 0, student 1, staff/IT/moderator 2,
 * web admin 3, super admin 4. New pages should use require_permission() instead.
 */
function role_rank(int $roleId): int
{
    return [1 => 0, 2 => 1, 3 => 2, 5 => 2, 6 => 2, 4 => 3, 7 => 4][$roleId] ?? 0;
}
