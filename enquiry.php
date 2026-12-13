<?php
/**
 * Enquiry handler: one Telegram message per enquiry. Nothing is stored on disk.
 * The matter is redacted (email, phone, social profile URLs) before relaying; see enquiry_lib.php.
 *
 * Secrets: relay-data/config.php next to this file, returning
 *   ['TELEGRAM_BOT_TOKEN' => '...', 'TELEGRAM_CHAT_ID' => '...']
 * Same mechanism as maciejjankowski.com/relay.php and kontakt.php (open_basedir on
 * The host confines PHP to the web root, so the file lives inside it). It is never in
 * git (.gitignore) and rsync without --delete leaves it alone on the server.
 * Missing or empty config: the handler answers politely and sends nothing.
 *
 * Spam: honeypot field "website" plus a time check (form must be open 3 s to 1 day).
 * Spam is answered with ok:true so bots learn nothing.
 */
declare(strict_types=1);
ini_set('display_errors', '0'); // the matter text is never written to any log; warnings are not displayed
require __DIR__ . '/enquiry_lib.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function reply(int $code, array $body): void {
    http_response_code($code);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}
function field(string $k, int $max): string {
    $v = trim((string)($_POST[$k] ?? ''));
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $v) ?? '';
    return mb_substr($v, 0, $max);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') reply(405, ['ok' => false]);

$sectors = ['Public sector', 'Financial services', 'Industry', 'Retail', 'Technology', 'Other'];
$sector = field('sector', 60);
$matter = field('matter', 2000);
$page = field('page', 100);

$age = time() - (int)($_POST['t'] ?? 0);
if (field('website', 100) !== '' || $age < 3 || $age > 86400) reply(200, ['ok' => true, 'ref' => make_ref()]);
if ($matter === '' || !in_array($sector, $sectors, true)) reply(422, ['ok' => false]);

$conf = is_readable(__DIR__ . '/relay-data/config.php') ? (include __DIR__ . '/relay-data/config.php') : [];
$token = is_array($conf) ? (string)($conf['TELEGRAM_BOT_TOKEN'] ?? '') : '';
$chat  = is_array($conf) ? (string)($conf['TELEGRAM_CHAT_ID'] ?? '') : '';
if ($token === '' || $chat === '' || !function_exists('curl_init')) reply(503, ['ok' => false, 'relayed' => false]);

[$clean, $removed] = redact($matter);
$ref = make_ref();
$text = "ENQUIRY {$ref} - recursive-capitalism.com\nSector: {$sector}\nRedactions: {$removed}\nPage: {$page}\n\n{$clean}\n";
$ch = curl_init("https://api.telegram.org/bot{$token}/sendMessage");
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query(['chat_id' => $chat, 'text' => $text, 'disable_web_page_preview' => 'true']),
    CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_CONNECTTIMEOUT => 5,
]);
$res = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
$ok = $code === 200 && is_string($res) && str_contains($res, '"ok":true');
reply($ok ? 200 : 502, $ok ? ['ok' => true, 'ref' => $ref] : ['ok' => false]);
