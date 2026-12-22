<?php
namespace Stanford\UsernameVerification;
/** @var \Stanford\UsernameVerification\UsernameVerification $module */

use \User;
use \REDCap;

/**
 * Send a notification email about a new user being added to a project.
 * Restricted to superusers and users with non-expired User Rights permission on the current project.
 */

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit("0");
}

$current_userid = defined('USERID') ? (string)USERID : '';
$project_id = (int)$module->getProjectId();
if ($current_userid === '' || $project_id <= 0) {
    http_response_code(403);
    exit("0");
}

if (!$module->isSuperUser()) {
    $all_rights = REDCap::getUserRights($current_userid);
    $my_rights = $all_rights[$current_userid] ?? null;
    $expired = !empty($my_rights['expiration']) && defined('TODAY') && $my_rights['expiration'] < TODAY;
    if (empty($my_rights) || $expired || empty($my_rights['user_rights'])) {
        http_response_code(403);
        exit("0");
    }
}

$current_user = User::getUserInfo($current_userid);
$new_username = $_POST['username'] ?? '';
if (!is_string($new_username) || trim($new_username) === '' || empty($current_user['user_email'])) {
    http_response_code(400);
    exit("0");
}

// Presumably the user doesn't exist so we need to re-pull the user object from the lookup.
list($status, $message, $user) = $module->verifyUsername($new_username);

// We need the user object
if (empty($user) || empty($user['user_email']) || $status === false) exit("0");

// Build the email
global $lang, $Proj;
if (empty($Proj)) exit("0");

$app_title   = htmlspecialchars(strip_tags(str_replace("<br>", " ", label_decode($Proj->project['app_title']))), ENT_QUOTES, 'UTF-8');
$displayname = htmlspecialchars((string)($user['user_displayname'] ?? ''), ENT_QUOTES, 'UTF-8');
$to          = $user['user_email'];
$from        = $current_user['user_email'];
$subject     = $lang['rights_122'];
$message     = "<html><body style='font-family:arial,helvetica;font-size:10pt;'>
    {$lang['global_21']}<br /><br />
    {$lang['rights_88']} \"" . $app_title . "\"{$lang['period']}
    {$lang['rights_89']} \"" . $displayname . "\", {$lang['rights_90']}<br /><br />
    ".APP_PATH_WEBROOT_FULL."
    </body></html>";


if (REDCap::email($to,$from,$subject,$message)) {
    exit("1");
} else {
    exit("0");
}
