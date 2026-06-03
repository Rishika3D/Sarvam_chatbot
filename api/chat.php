<?php
/**
 * Sarvam Chatbot — Chat API
 * Single endpoint: POST /api/chat.php
 *
 * Flow:
 *   1. Validate & sanitize input
 *   2. Rate-limit by IP (file-based, no Redis needed)
 *   3. FAQ keyword match  → instant reply
 *   4. Groq AI fallback  → LLM reply
 *   5. Log every request
 */

declare(strict_types=1);

require_once __DIR__ . '/../config.php';

// ── Headers ───────────────────────────────────────────────────────────────────
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: '  . ALLOWED_ORIGIN);
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_error(405, 'Method not allowed');
}

// ── Helpers ───────────────────────────────────────────────────────────────────
function send_json(array $data, int $code = 200): never {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function send_error(int $code, string $message): never {
    send_json(['error' => $message], $code);
}

function get_client_ip(): string {
    foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $key) {
        if (!empty($_SERVER[$key])) {
            return trim(explode(',', $_SERVER[$key])[0]);
        }
    }
    return 'unknown';
}

function write_log(string $level, string $message): void {
    if (!LOG_ENABLED) return;

    $dir = dirname(LOG_FILE);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $line = sprintf(
        "[%s] [%s] [%s] %s\n",
        date('Y-m-d H:i:s'),
        strtoupper($level),
        get_client_ip(),
        $message
    );
    file_put_contents(LOG_FILE, $line, FILE_APPEND | LOCK_EX);
}

// ── Rate limiter (file-based per IP) ─────────────────────────────────────────
function check_rate_limit(string $ip): void {
    $cacheDir  = sys_get_temp_dir() . '/sarvam_rl';
    if (!is_dir($cacheDir)) mkdir($cacheDir, 0700, true);

    // Sanitise IP for use as filename
    $file = $cacheDir . '/' . preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $ip) . '.json';
    $now  = time();
    $data = ['count' => 0, 'window_start' => $now];

    if (file_exists($file)) {
        $stored = json_decode(file_get_contents($file), true);
        if ($stored && ($now - $stored['window_start']) < RATE_LIMIT_WINDOW) {
            $data = $stored;
        }
    }

    if ($data['count'] >= RATE_LIMIT_MAX) {
        $retry = RATE_LIMIT_WINDOW - ($now - $data['window_start']);
        header('Retry-After: ' . $retry);
        write_log('warn', "Rate limited — {$data['count']} requests in window");
        send_error(429, 'Too many messages. Please wait a moment before trying again.');
    }

    $data['count']++;
    file_put_contents($file, json_encode($data), LOCK_EX);
}

// ── FAQ matcher ───────────────────────────────────────────────────────────────
function match_faq(string $input, array $faqs): ?string {
    $inputLower = strtolower($input);
    $bestAnswer = null;
    $bestScore  = 0;

    foreach ($faqs as $faq) {
        $score = 0;
        foreach ($faq['keywords'] as $kw) {
            if (str_contains($inputLower, $kw)) {
                $score += strlen($kw);   // longer keyword = stronger match
            }
        }
        if ($score > $bestScore) {
            $bestScore  = $score;
            $bestAnswer = $faq['answer'];
        }
    }

    return $bestScore > 0 ? $bestAnswer : null;
}

// ── Groq API call ─────────────────────────────────────────────────────────────
function call_groq(array $messages, string $faqContext): string {
    $systemPrompt = SYSTEM_PROMPT . "\n\n--- INSTITUTE INFORMATION ---\n" . $faqContext;

    $payload = [
        'model'       => GROQ_MODEL,
        'messages'    => array_merge(
            [['role' => 'system', 'content' => $systemPrompt]],
            $messages
        ),
        'temperature' => GROQ_TEMPERATURE,
        'max_tokens'  => GROQ_MAX_TOKENS,
    ];

    $ch = curl_init('https://api.groq.com/openai/v1/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . GROQ_API_KEY,
        ],
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);

    $startTime = microtime(true);
    $response  = curl_exec($ch);
    $elapsed   = round((microtime(true) - $startTime) * 1000);
    $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        write_log('error', "cURL error: $curlError");
        send_error(502, 'Could not reach the AI service. Please try again.');
    }

    $data = json_decode($response, true);

    if ($httpCode !== 200 || empty($data['choices'][0]['message']['content'])) {
        $errMsg = $data['error']['message'] ?? 'Unknown error';
        write_log('error', "Groq API error ({$httpCode}): {$errMsg}");
        send_error(502, 'AI service error. Please try again.');
    }

    $tokens = $data['usage']['total_tokens'] ?? '?';
    write_log('info', "Groq OK — {$elapsed}ms, tokens: {$tokens}");

    return $data['choices'][0]['message']['content'];
}

// ═════════════════════════════════════════════════════════════════════════════
//  MAIN
// ═════════════════════════════════════════════════════════════════════════════
$ip = get_client_ip();

// 1. Rate limit
check_rate_limit($ip);

// 2. Parse & validate input
$body = json_decode(file_get_contents('php://input'), true);

if (json_last_error() !== JSON_ERROR_NONE || empty($body['messages']) || !is_array($body['messages'])) {
    send_error(400, 'Invalid JSON or missing messages array.');
}

// 3. Sanitize messages — keep last 20 turns, strip HTML, cap length
$messages = array_slice($body['messages'], -20);
$clean    = [];

foreach ($messages as $msg) {
    $role    = in_array($msg['role'] ?? '', ['user', 'assistant'], true) ? $msg['role'] : null;
    $content = trim(strip_tags($msg['content'] ?? ''));

    if (!$role || $content === '') continue;

    $clean[] = ['role' => $role, 'content' => mb_substr($content, 0, 2000)];
}

if (empty($clean)) {
    send_error(400, 'No valid messages provided.');
}

// 4. Get latest user message
$latestMsg = '';
foreach (array_reverse($clean) as $m) {
    if ($m['role'] === 'user') { $latestMsg = $m['content']; break; }
}

write_log('info', "Query: " . mb_substr($latestMsg, 0, 80));

// 5. Load FAQs
$faqs = require __DIR__ . '/../faqs.php';

// 6. FAQ match — instant reply, no API call
$faqAnswer = match_faq($latestMsg, $faqs);
if ($faqAnswer !== null) {
    write_log('info', 'Source: FAQ');
    send_json(['reply' => $faqAnswer, 'source' => 'faq']);
}

// 7. Build FAQ context string for Groq
$faqContext = '';
foreach ($faqs as $faq) {
    $faqContext .= implode(', ', $faq['keywords']) . ":\n" . $faq['answer'] . "\n\n";
}

// 8. Groq AI fallback
write_log('info', 'Source: AI');
$reply = call_groq($clean, $faqContext);
send_json(['reply' => $reply, 'source' => 'ai']);
