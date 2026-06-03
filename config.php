<?php
// ═══════════════════════════════════════════════════════════════════════════
//  Sarvam Chatbot — Configuration
//  ⚠️  To update institute info, edit data.php — NOT this file.
// ═══════════════════════════════════════════════════════════════════════════

// ── Groq AI Fallback ──────────────────────────────────────────────────────────
// Get your FREE API key from: https://console.groq.com
// Paste it below between the quotes ↓
define('GROQ_API_KEY', 'YOUR_GROQ_API_KEY_HERE');
define('GROQ_MODEL',   'llama-3.3-70b-versatile'); // free & fast model
define('GROQ_MAX_TOKENS', 512);
define('GROQ_TEMPERATURE', 0.7);

// ── Rate limiting ─────────────────────────────────────────────────────────────
define('RATE_LIMIT_MAX',    20);
define('RATE_LIMIT_WINDOW', 60);

// ── Logging ──────────────────────────────────────────────────────────────────
define('LOG_ENABLED', true);
define('LOG_FILE', __DIR__ . '/logs/chatbot.log');

// ── CORS ──────────────────────────────────────────────────────────────────────
define('ALLOWED_ORIGIN', '*');

// ── Build system prompt from data.php ────────────────────────────────────────
$_data    = require __DIR__ . '/data.php';
$_phones  = implode(' and ', $_data['phones']);
$_batches = '';
foreach ($_data['batches'] as $b) {
    $_batches .= "\n- {$b['emoji']} {$b['name']} ({$b['for']}): medium={$b['medium']}, next batch=" . ($b['next_batch'] ?? 'TBD');
    if ($b['fees']) {
        $_batches .= ", offline fee={$b['fees']['offline']}, online with module={$b['fees']['online_with_module']}, online without module={$b['fees']['online_without_module']}";
    }
}

define('INSTITUTE_NAME', $_data['institute_name']);

define('SYSTEM_PROMPT',
'You are a helpful and friendly assistant for ' . INSTITUTE_NAME . ' — a NEET coaching institute.

Help students and parents with:
- Batches: Nurture, Enthuse, Achiever, Leader
- Subjects: Physics, Chemistry, Biology
- Fees, timings, next batch dates
- Admission process and eligibility
- Study material and mock tests
- Online vs offline classes
- Hindi / English medium options
- Results and selections
- Registration and contact

Batches info:' . $_batches . '

Contact: ' . $_phones . '
Offline registration: ' . $_data['register_offline'] . '
Online registration: ' . $_data['register_online'] . '

Rules:
- Be polite, encouraging, and concise (2–4 sentences unless more is needed).
- If unsure of a detail, direct them to call us.
- Do not answer questions unrelated to the institute or NEET.
- Respond in the same language the user writes in (English or Hindi).'
);

unset($_data, $_phones, $_batches);
