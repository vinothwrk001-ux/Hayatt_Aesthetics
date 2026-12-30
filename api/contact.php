<?php
/**
 * Hayatt Aesthetics — Hardened Contact Form Endpoint (No WordPress)
 *
 * Protections:
 * - POST-only
 * - Honeypot field (`website`)
 * - Minimum submit timer (`form_started`, >= 3 seconds)
 * - IP rate limiting (max 5 submissions / 10 minutes per IP)
 * - Validation + header injection guard + safe JSONL logging
 * - SMTP delivery via smtp_mailer.php (or mail() fallback)
 */

require_once __DIR__ . '/security_helper.php';
@ini_set('display_errors', '0');
@ini_set('log_errors', '1');
header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, private');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
    exit;
}

$ip = hayatt_client_ip();

// 1. Honeypot spam trap
if (!empty($_POST['website'])) {
    hayatt_log_security('contact_honeypot', 'Bot blocked by honeypot field.', 'warn', 'guest');
    echo json_encode(['ok' => true, 'message' => 'Thank you! Your message has been received.']);
    exit;
}

// 2. Minimum submit timer (>= 3 seconds)
$started = (int)($_POST['form_started'] ?? 0);
if ($started > 0 && (time() - $started) < 3) {
    hayatt_log_security('contact_too_fast', 'Submitted in under 3 seconds.', 'warn', 'guest');
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Please wait a few seconds before submitting the form.']);
    exit;
}

// 3. Rate limit: max 5 submissions per 10 minutes per IP
$rl = hayatt_rate_check('contact', $ip, 5, 600);
if (!$rl['allowed']) {
    hayatt_log_security('contact_rate_limited', "Blocked IP after {$rl['count']} submissions.", 'warn', 'guest');
    http_response_code(429);
    echo json_encode(['ok' => false, 'message' => 'Too many enquiries submitted. Please try again in a few minutes or call +91-9790523939.']);
    exit;
}

$name    = trim((string)($_POST['name'] ?? ''));
$email   = trim((string)($_POST['email'] ?? ''));
$phone   = trim((string)($_POST['phone'] ?? ''));
$message = trim((string)($_POST['message'] ?? ''));

if ($name === '' || mb_strlen($name) < 2) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Please enter your name.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Please enter a valid email address.']);
    exit;
}

$digits = preg_replace('/\D+/', '', $phone);
if (strlen($digits) < 7) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Please enter a valid phone number.']);
    exit;
}

hayatt_rate_hit('contact', $ip, 600);

$entry = [
    'id'        => bin2hex(random_bytes(8)),
    'timestamp' => date('c'),
    'name'      => mb_substr($name, 0, 120),
    'email'     => mb_substr($email, 0, 160),
    'phone'     => mb_substr($phone, 0, 30),
    'message'   => mb_substr($message, 0, 2000),
    'status'    => 'new',
    'mail_sent' => false,
    'ip'        => $ip,
];

// Prepare email
$mailCfgPath = dirname(__DIR__) . '/config/mail.php';
$mailCfg = file_exists($mailCfgPath) ? require $mailCfgPath : [];
$to      = $mailCfg['to_email'] ?? 'hayattaesthetics@gmail.com';
$subject = 'New Enquiry from Hayatt Aesthetics Website';
$body    = "New appointment/contact enquiry:\n\n"
         . "Name: {$entry['name']}\n"
         . "Email: {$entry['email']}\n"
         . "Phone: {$entry['phone']}\n"
         . "Message:\n{$entry['message']}\n\n"
         . "Submitted: {$entry['timestamp']}\n";

if (!empty($mailCfg['smtp_enabled'])) {
    require_once __DIR__ . '/smtp_mailer.php';
    $res = hayatt_smtp_send($mailCfg, $to, $subject, $body, $entry['email']);
    $entry['mail_sent'] = !empty($res['ok']);
} else {
    $safeEmail = str_replace(["\r", "\n"], '', $entry['email']);
    $headers   = 'From: ' . ($mailCfg['from_name'] ?? 'Hayatt Aesthetics') . ' <' . ($mailCfg['from_email'] ?? 'noreply@hayattaesthetics.com') . ">\r\n"
               . "Reply-To: {$safeEmail}\r\n"
               . "Content-Type: text/plain; charset=UTF-8\r\n";
    $entry['mail_sent'] = @mail($to, $subject, $body, $headers);
}

$storageDir = hayatt_ensure_storage();
file_put_contents(
    $storageDir . '/submissions.jsonl',
    json_encode($entry, JSON_UNESCAPED_UNICODE) . PHP_EOL,
    FILE_APPEND | LOCK_EX
);

echo json_encode([
    'ok'      => true,
    'message' => 'Thank you, ' . htmlspecialchars($entry['name'], ENT_QUOTES, 'UTF-8') . '! Your enquiry has been received. Our team will contact you soon.',
]);
