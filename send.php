<?php
/**
 * Приём заявок с лендинга «Диагностика бизнеса» и отправка на почту.
 * Работает на любом хостинге с PHP (Beget, Timeweb, REG.RU и т. п.).
 * Файл должен лежать в той же папке, что и index.html.
 */
declare(strict_types=1);

// Куда приходят заявки
const TO_EMAIL = 'avseliverstova@yandex.ru';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function reply(bool $ok, int $code = 200): void
{
    http_response_code($code);
    echo json_encode(['ok' => $ok], JSON_UNESCAPED_UNICODE);
    exit;
}

function field(string $key, int $max): string
{
    $v = $_POST[$key] ?? '';
    if (!is_string($v)) {
        return '';
    }
    $v = trim(str_replace(["\r\n", "\r"], "\n", $v));
    return mb_substr($v, 0, $max, 'UTF-8');
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    reply(false, 405);
}

// Скрытое поле-ловушка: люди его не видят, боты заполняют
if (field('website', 200) !== '') {
    reply(true);
}

$name    = field('name', 100);
$contact = field('contact', 100);
$sphere  = field('sphere', 200);
$staff   = field('staff', 50);
$comment = field('comment', 3000);
$consent = field('consent', 10);
$page    = field('page', 300);

$pains = [];
if (isset($_POST['pains']) && is_array($_POST['pains'])) {
    foreach (array_slice($_POST['pains'], 0, 8) as $p) {
        if (is_string($p) && trim($p) !== '') {
            $pains[] = mb_substr(trim($p), 0, 200, 'UTF-8');
        }
    }
}

if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($contact, 'UTF-8') < 3 || $consent === '') {
    reply(false, 422);
}

$lines = [
    'Новая заявка на диагностику бизнеса',
    '',
    'Имя: ' . $name,
    'Телефон или Telegram: ' . $contact,
    'Сфера бизнеса: ' . ($sphere !== '' ? $sphere : '—'),
    'Сотрудников: ' . ($staff !== '' ? $staff : '—'),
    '',
    'Что беспокоит:',
];
if ($pains) {
    foreach ($pains as $p) {
        $lines[] = '— ' . $p;
    }
} else {
    $lines[] = '—';
}
$lines[] = '';
$lines[] = 'Комментарий: ' . ($comment !== '' ? $comment : '—');
$lines[] = '';
$lines[] = 'Согласие на обработку персональных данных: да';
$lines[] = 'Страница: ' . ($page !== '' ? $page : '—');
$lines[] = 'Время: ' . date('d.m.Y H:i');

$subjectName = preg_replace('/[\r\n]+/', ' ', $name);
$subject = '=?UTF-8?B?' . base64_encode('Заявка на диагностику: ' . $subjectName) . '?=';

$host = preg_replace('/^www\./i', '', (string)($_SERVER['SERVER_NAME'] ?? 'localhost'));
$host = preg_replace('/[^a-z0-9.\-]/i', '', $host) ?: 'localhost';
$fromName = '=?UTF-8?B?' . base64_encode('Сайт 26 кадр') . '?=';

$headers = implode("\r\n", [
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: 8bit',
    'From: ' . $fromName . ' <no-reply@' . $host . '>',
]);

$sent = mail(TO_EMAIL, $subject, implode("\n", $lines), $headers);

reply($sent, $sent ? 200 : 500);
