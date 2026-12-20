<?php

use App\Http\Controllers\PostController;

/**
 * Lists every interface text the code passes to __(), L() or Language::rich(), plus texts translated
 * from constants. LanguageTest requires each one in every lang/{code}.json; M7.5 can reuse it for its report.
 *
 * Run alone: php tests/lang-keys.php
 *
 * @return list<string>
 */
$root = dirname(__DIR__);
$files = [...glob("$root/resources/views/*.blade.php"), ...glob("$root/app/{,*/,*/*/}*.php", GLOB_BRACE), ...glob("$root/routes/*.php"),
    "$root/public/portal.js", ...glob("$root/../assets/{paper,examples,gallery,common}.js", GLOB_BRACE)];
$keys = [];
foreach ($files as $file) {
    $code = file_get_contents($file);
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
                if (! $isKey && $text !== '' && ($firstArgument || preg_match('/^[A-Z:]|\s|^https/u', $text))) {
                    $keys[] = $text;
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
// Values translated at run time: country names from the database, the topic filter and school specialties in assets/examples.js.
$dynamic = ['Latvia', 'Türkiye', 'Poland', 'Greece', 'Slovakia', 'All', 'Project coordination', 'Relaxation activities and therapies', 'Outdoor education and learning'];
$blocks = ['Paragraph', 'Heading', 'List', 'Link', 'Media', 'Gallery', 'Photo', 'Video', 'Document', 'File'];
// Laravel's password-link email and mail layout.
$mail = ['Reset Password Notification', 'You are receiving this email because we received a password reset request for your account.', 'Reset Password',
    'This password reset link will expire in :count minutes.', 'If you did not request a password reset, no further action is required.',
    'Hello!', 'Whoops!', 'Regards,', "If you're having trouble clicking the \":actionText\" button, copy and paste the URL below\ninto your web browser:", 'All rights reserved.'];
$keys = array_values(array_unique([...$keys, ...array_values($constants), ...$blocks, ...$mail, ...$dynamic]));

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    echo json_encode($keys, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
}

return $keys;
