<?php
/** Redaction and reference helpers for enquiry.php. Defines functions only. */
declare(strict_types=1);

/** Replace emails, phone numbers and personal social profile URLs with "[removed]". Returns [text, count]. */
function redact(string $text): array {
    $n = 0;
    $patterns = [
        // personal social profile URLs (with or without scheme)
        '~(?<![\w.@-])(?:https?://)?(?:www\.|m\.)?(?:instagram\.com|facebook\.com|fb\.com|linkedin\.com/in/|x\.com|twitter\.com|tiktok\.com)(?:/?[^\s<>"\')]*[^\s<>"\')\.,;:!?])?~i',
        // email addresses
        '~[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}~i',
        // phone numbers: 9+ digits, optional +, single space/dash/dot between digits
        '~(?<![\w+])\+?\d(?:[ \-.]?\d){8,}(?!\d)~',
    ];
    foreach ($patterns as $re) {
        $text = preg_replace($re, '[removed]', $text, -1, $c) ?? $text;
        $n += (int)$c;
    }
    return [$text, $n];
}

/** RC-XXXX-0000: four letters/digits without 0/O/1/I, then four digits (no 0/1). */
function make_ref(): string {
    $a = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $d = '23456789';
    $x = ''; $y = '';
    for ($i = 0; $i < 4; $i++) { $x .= $a[random_int(0, strlen($a) - 1)]; $y .= $d[random_int(0, strlen($d) - 1)]; }
    return "RC-{$x}-{$y}";
}
