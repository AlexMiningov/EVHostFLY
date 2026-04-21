<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

$name    = htmlspecialchars($data['name']    ?? '');
$company = htmlspecialchars($data['company'] ?? '');
$phone   = htmlspecialchars($data['phone']   ?? '');
$fleet   = htmlspecialchars($data['fleet']   ?? '');

$to      = 'rent@evpark.by';
$subject = '=?UTF-8?B?' . base64_encode("Новая заявка — {$company}") . '?=';

$html = "
<div style='font-family:sans-serif;max-width:520px;margin:0 auto;color:#111'>
  <h2 style='margin-bottom:24px'>Новая заявка с сайта EVPark</h2>
  <table style='width:100%;border-collapse:collapse'>
    <tr><td style='padding:10px 0;border-bottom:1px solid #eee;color:#888;width:140px'>Имя</td><td style='padding:10px 0;border-bottom:1px solid #eee'><b>{$name}</b></td></tr>
    <tr><td style='padding:10px 0;border-bottom:1px solid #eee;color:#888'>Компания</td><td style='padding:10px 0;border-bottom:1px solid #eee'><b>{$company}</b></td></tr>
    <tr><td style='padding:10px 0;border-bottom:1px solid #eee;color:#888'>Телефон / e-mail</td><td style='padding:10px 0;border-bottom:1px solid #eee'><b>{$phone}</b></td></tr>
    <tr><td style='padding:10px 0;color:#888'>Парк</td><td style='padding:10px 0'><b>{$fleet}</b></td></tr>
  </table>
  <p style='margin-top:32px;font-size:12px;color:#aaa'>Отправлено с сайта evpark.by</p>
</div>
";

$boundary = md5(time());

$headers  = "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: multipart/alternative; boundary=\"{$boundary}\"\r\n";
$headers .= "From: EVPark сайт <noreply@evpark.by>\r\n";
$headers .= "Reply-To: {$phone}\r\n";
$headers .= "X-Mailer: PHP/" . phpversion();

$body  = "--{$boundary}\r\n";
$body .= "Content-Type: text/plain; charset=UTF-8\r\n\r\n";
$body .= "Новая заявка\nИмя: {$name}\nКомпания: {$company}\nТелефон: {$phone}\nПарк: {$fleet}\r\n\r\n";
$body .= "--{$boundary}\r\n";
$body .= "Content-Type: text/html; charset=UTF-8\r\n\r\n";
$body .= $html . "\r\n\r\n";
$body .= "--{$boundary}--";

$sent = mail($to, $subject, $body, $headers);

if ($sent) {
    echo json_encode(['success' => true]);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to send email']);
}
?>
