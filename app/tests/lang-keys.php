<?php

use App\Dictionary;
use App\Http\Controllers\PostController;

/**
 * Lists every interface text the code passes to __(), L() or Language::rich(), plus texts translated
 * from constants, with the screens it appears on. LanguageTest requires each one in every lang/{code}.json
 * and requires lang/places.json, the list the Translations screen uses, to match.
 *
 * Run alone: php tests/lang-keys.php (prints the texts) or php tests/lang-keys.php --write (updates lang/places.json)
 *
 * @return array<string, string> text => screens
 */
$root = dirname(__DIR__);
$files = [...glob("$root/resources/views/*.blade.php"), ...glob("$root/app/{,*/,*/*/}*.php", GLOB_BRACE), ...glob("$root/routes/*.php"),
    "$root/public/portal.js", ...glob("$root/../assets/{paper,examples,gallery,common}.js", GLOB_BRACE)];
$screens = ['public' => 'Website', 'home' => 'Website', 'read' => 'Website', 'information' => 'Website', 'attachment' => 'Website', 'youtube' => 'Website', 'tile' => 'Website',
    'access' => 'Sign in', 'layout' => 'Portal menu', 'brand' => 'Portal menu', 'pager' => 'Portal menu', 'dashboard' => 'Posts', 'editor' => 'Editor', 'picker' => 'Editor',
    'library' => 'Media library', 'people' => 'People', 'settings' => 'Settings', 'maintenance' => 'Maintenance', 'guide' => 'Quick guide', 'account' => 'Account',
    'translations' => 'Translations', 'portal' => 'Editor', 'paper' => 'Website', 'examples' => 'Website', 'gallery' => 'Website', 'common' => 'Website', 'console' => 'Emails', 'language-menu' => 'Language menu', 'to-translate' => 'To translate', 'change' => 'Editor', 'change-earlier' => 'Editor'];
$places = [];
foreach ($files as $file) {
    $code = file_get_contents($file);
    $place = $screens[basename($file, str_contains($file, '.blade.') ? '.blade.php' : '.'.pathinfo($file, PATHINFO_EXTENSION))] ?? 'Messages';
    preg_match_all('/(?<![\w$>])(?:__|L|rich)\(/', $code, $calls, PREG_OFFSET_CAPTURE);
    foreach ($calls[0] as [$call, $start]) {
        // Walk the call's arguments; keep literals that read as text, not array keys, indexes or config names.
        $depth = 0;
        for ($i = $start + strlen($call) - 1; $i < strlen($code); $i++) {
            $char = $code[$i];
            if ($char === "'") {
                preg_match("/\\G'((?:[^'\\\\]|\\\\.)*)'/s", $code, $literal, 0, $i);
                $text = stripcslashes(str_replace("\\'", "'", $literal[1] ?? ''));
                $before = rtrim(substr($code, 0, $i));
                $after = substr($code, $i + strlen($literal[0] ?? "''"));
                $isKey = str_ends_with($before, '[') || preg_match('/^\s*=>/', $after);
                $firstArgument = preg_match('/(?<![\w$>])(?:__|L|rich)\($/', $before);
                if (! $isKey && preg_match('/\pL/u', $text) && ($firstArgument || preg_match('/^[A-Z:]|\s|^https/u', $text))) {
                    $places[$text][] = $place;
                }
                $i += max(1, strlen($literal[0] ?? '')) - 1;
            } elseif ($char === '(') {
                $depth++;
            } elseif ($char === ')' && --$depth === 0) {
                break;
            }
        }
    }
}
require_once "$root/vendor/autoload.php";
$constants = [...PostController::TYPES, ...PostController::STATES, ...PostController::TOPICS];
$statuses = [...array_values(Dictionary::STATUSES), ...array_unique(array_values($screens)), 'Messages'];
// Values translated at run time: country names from the database, the topic filter and school specialties in assets/examples.js.
$dynamic = ['Latvia', 'Türkiye', 'Poland', 'Greece', 'Slovakia', 'All', 'Project coordination', 'Relaxation activities and therapies', 'Outdoor education and learning'];
$blocks = ['Paragraph', 'Heading', 'List', 'Link', 'Media', 'Gallery', 'Photo', 'Video', 'Document', 'File'];
// Laravel's password-link email and mail layout.
$mail = ['Reset Password Notification', 'You are receiving this email because we received a password reset request for your account.', 'Reset Password',
    'This password reset link will expire in :count minutes.', 'If you did not request a password reset, no further action is required.',
    'Hello!', 'Whoops!', 'Regards,', "If you're having trouble clicking the \":actionText\" button, copy and paste the URL below\ninto your web browser:", 'All rights reserved.'];
foreach (['Posts' => array_values($constants), 'Editor' => $blocks, 'Emails' => $mail, 'Website' => $dynamic, 'Translations' => $statuses] as $place => $texts) {
    foreach ($texts as $text) {
        $places[$text][] = $place;
    }
}
$places = array_map(fn ($list) => implode(', ', array_unique($list)), $places);

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $json = json_encode($places, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n";
    in_array('--write', $argv, true) ? file_put_contents("$root/lang/places.json", $json) : print json_encode(array_keys($places), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n";
}

return $places;
