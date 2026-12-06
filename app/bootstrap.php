<?php
declare(strict_types=1);

// Only the API and CLI setup load this file; presentation pages never open the DB.
require_once __DIR__ . '/seeds.php';
require_once __DIR__ . '/domain.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/google_auth.php';
require_once __DIR__ . '/projects.php';
require_once __DIR__ . '/catalog.php';

final class RtHttpError extends RuntimeException {
    public function __construct(public readonly int $status, string $message, public readonly mixed $details = null) { parent::__construct($message); }
}

function rt_fail(int $status, string $message, mixed $details = null): never { throw new RtHttpError($status, $message, $details); }
function rt_id(string $prefix): string { return $prefix . '_' . bin2hex(random_bytes(12)); }
function rt_now(): string { return gmdate('Y-m-d\TH:i:s\Z'); }
function rt_json_encode(mixed $value): string { return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); }
function rt_json(array $value, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo rt_json_encode($value);
    exit;
}
function rt_text(mixed $value, string $field, int $max, bool $required = false): string {
    if (!is_string($value)) rt_fail(422, "$field must be text.");
    $value = trim($value);
    if (strlen($value) > $max || ($required && $value === '') || str_contains($value, "\0")) rt_fail(422, "$field is empty or exceeds its $max byte limit.");
    return $value;
}
function rt_body(): array {
    $length = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($length > 5 * 1024 * 1024) rt_fail(413, 'Request exceeds the 5 MB JSON limit.');
    $raw = file_get_contents('php://input', false, null, 0, 5 * 1024 * 1024 + 1);
    if ($raw === false || strlen($raw) > 5 * 1024 * 1024) rt_fail(413, 'Request too large.');
    if ($raw === '') return [];
    try { $decoded = json_decode($raw, true, 64, JSON_THROW_ON_ERROR); }
    catch (JsonException $e) { rt_fail(400, 'Invalid JSON request.'); }
    if (!is_array($decoded) || !str_starts_with(ltrim($raw), '{')) rt_fail(400, 'A JSON object is required.');
    return $decoded;
}
function rt_api_init(): void {
    header('Cache-Control: no-store, private');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('X-Frame-Options: DENY');
    rt_db();
    rt_session_start();
}
function rt_audit(string $action, string $target = '', ?string $actor = null): void {
    $db = rt_db();
    $db->prepare('INSERT INTO audit (actor_id,action,target,created_at) VALUES (?,?,?,?)')->execute([$actor ?? ($_SESSION['user_id'] ?? null), $action, $target, rt_now()]);
}
