<?php
/**
 * Sarvam Chatbot — FAQ Builder
 * Reads from data.php and builds all FAQ answers automatically.
 * You should NOT need to edit this file — edit data.php instead.
 */

$d      = require __DIR__ . '/data.php';
$phones = implode(' | ', array_map(fn($p) => "📞 $p", $d['phones']));
$batches = $d['batches'];

// ── Helper: format a single batch card ───────────────────────────────────────
function batch_card(array $b, bool $short = false): string {
    $lines   = [];
    $lines[] = "{$b['emoji']} {$b['name']} — {$b['for']}";

    if ($short) return $lines[0];

    if ($b['medium']) $lines[] = "• Medium: {$b['medium']}";
    if ($b['mode'])   $lines[] = "• Mode: {$b['mode']}";

    if ($b['fees']) {
        $lines[] = "• Fee:";
        $lines[] = "   Offline: {$b['fees']['offline']}";
        $lines[] = "   Online with Module: {$b['fees']['online_with_module']}";
        $lines[] = "   Online without Module: {$b['fees']['online_without_module']}";
    } else {
        $lines[] = "• Fee: Contact us for details";
    }

    $lines[] = "• Next Batch: " . ($b['next_batch'] ?? 'Contact us for details');

    return implode("\n", $lines);
}

// ── Helper: format all batch dates ───────────────────────────────────────────
function all_dates(array $batches): string {
    $lines = [];
    foreach ($batches as $b) {
        $date    = $b['next_batch'] ?? 'Contact us for details';
        $lines[] = "{$b['emoji']} {$b['name']} ({$b['for']}): {$date}";
    }
    return implode("\n", $lines);
}

// ── Helper: format fee table ──────────────────────────────────────────────────
function all_fees(array $batches): string {
    $lines = [];
    foreach ($batches as $b) {
        $lines[] = "\n{$b['emoji']} {$b['name']} ({$b['for']})";
        if ($b['fees']) {
            $lines[] = "   Offline: {$b['fees']['offline']} | Online with Module: {$b['fees']['online_with_module']} | Online without Module: {$b['fees']['online_without_module']}";
        } else {
            $lines[] = "   Contact us for fee details";
        }
    }
    return implode("\n", $lines);
}

// ═════════════════════════════════════════════════════════════════════════════
return [

    // ── All batches overview ─────────────────────────────────────────────────
    [
        'keywords' => ['batch', 'batches', 'nurture', 'enthuse', 'achiever', 'leader', 'which batch', 'what batch', 'all batch'],
        'answer'   =>
            "We offer the following NEET batches:\n\n" .
            implode("\n", array_map(fn($b) => batch_card($b, true) . " | {$b['mode']}", $batches)) .
            "\n\nWhich batch would you like to know more about?",
    ],

    // ── Nurture ───────────────────────────────────────────────────────────────
    [
        'keywords' => ['nurture', 'class 11', 'foundation', 'beginners', 'starting neet'],
        'answer'   => batch_card($batches['nurture']) . "\n\nWant to book a free demo?",
    ],

    // ── Enthuse ───────────────────────────────────────────────────────────────
    [
        'keywords' => ['enthuse', '12th class', 'class 12'],
        'answer'   => batch_card($batches['enthuse']) . "\n\nIdeal for Class 12 students preparing NEET alongside board exams.",
    ],

    // ── Achiever ──────────────────────────────────────────────────────────────
    [
        'keywords' => ['achiever', 'dropper', '12th pass', 'repeater', 'gap year', 'one year'],
        'answer'   => batch_card($batches['achiever']) . "\n\nOnly batch with Hindi Medium available. Interested in joining?",
    ],

    // ── Leader ────────────────────────────────────────────────────────────────
    [
        'keywords' => ['leader', 'elite', 'top ranker', 'serious dropper', 'second attempt', 'aiims'],
        'answer'   =>
            batch_card($batches['leader']) .
            "\n\nContact us for the latest details:\n$phones",
    ],

    // ── Next batch dates ──────────────────────────────────────────────────────
    [
        'keywords' => ['next batch', 'start date', 'when start', 'batch start', 'kab', 'joining date', 'new batch'],
        'answer'   =>
            "Upcoming batch start dates:\n\n" .
            all_dates($batches) .
            "\n\nBoth offline and online modes available. Call us to confirm your seat:\n$phones",
    ],

    // ── Fees ──────────────────────────────────────────────────────────────────
    [
        'keywords' => ['fee', 'fees', 'cost', 'charge', 'price', 'payment', 'pay', 'kitna', 'affordable', 'instalment', 'emi'],
        'answer'   =>
            "Our fee structure:\n" .
            all_fees($batches) .
            "\n\nInstalment options & merit scholarships available!",
    ],

    // ── Timings / schedule ────────────────────────────────────────────────────
    [
        'keywords' => ['timing', 'time', 'schedule', 'slot', 'morning', 'evening', 'hours', 'duration'],
        'answer'   =>
            "Upcoming batch start dates:\n\n" .
            all_dates($batches) .
            "\n\nContact us for detailed daily timetables:\n$phones",
    ],

    // ── Subjects ──────────────────────────────────────────────────────────────
    [
        'keywords' => ['subject', 'physics', 'chemistry', 'biology', 'botany', 'zoology', 'pcb', 'syllabus', 'topics'],
        'answer'   =>
            "We cover all three NEET subjects:\n\n" .
            "⚛️ Physics — Mechanics, Thermodynamics, Optics, Modern Physics\n" .
            "🧪 Chemistry — Physical, Organic & Inorganic (NCERT-focused)\n" .
            "🌿 Biology — Botany + Zoology (Class 11 & 12 NCERT)\n\n" .
            "All topics follow the official NMC NEET syllabus.",
    ],

    // ── Language / Medium ─────────────────────────────────────────────────────
    [
        'keywords' => ['hindi', 'hindi medium', 'language', 'medium', 'हिंदी', 'english medium', 'hinglish'],
        'answer'   =>
            "Medium of instruction by batch:\n\n" .
            implode("\n", array_map(
                fn($b) => "{$b['emoji']} {$b['name']} ({$b['for']}): " . ($b['medium'] ?? 'Contact us'),
                $batches
            )) .
            "\n\nFor Hindi medium, the Achiever batch is the right choice.",
    ],

    // ── Admission process ─────────────────────────────────────────────────────
    [
        'keywords' => ['admission', 'how to join', 'process', 'procedure', 'steps', 'document', 'form', 'office', 'visit'],
        'answer'   =>
            "Enrolling at Sarvam is easy! You have two options:\n\n" .
            "🌐 Online — Register via our website:\n" .
            "   Classroom: {$d['register_offline']}\n" .
            "   Online course: {$d['register_online']}\n\n" .
            "🏫 In Person — Visit our admission office at the institute campus:\n" .
            "   C-9, New Rajeev Gandhi Nagar, Kota\n\n" .
            "Need help? Call us:\n$phones",
    ],

    // ── Registration links ────────────────────────────────────────────────────
    [
        'keywords' => ['register', 'registration', 'enrol', 'apply online', 'sign up', 'link', 'admission link', 'online link'],
        'answer'   =>
            "Sarvam offers two modes of enrollment:\n\n" .
            "🏫 Classroom Course (Kota campus)\n" .
            "Face-to-face classes, live doubt solving, regular tests & a disciplined learning environment.\n" .
            "👉 {$d['register_offline']}\n\n" .
            "💻 Online Course (from anywhere in India)\n" .
            "Live classes, recorded lectures, hard copy modules by courier, DPPs, weekly doubt sessions & online tests.\n" .
            "👉 {$d['register_online']}\n\n" .
            "Need help choosing? Call us:\n$phones",
    ],

    // ── Faculty ───────────────────────────────────────────────────────────────
    [
        'keywords' => ['teacher', 'faculty', 'staff', 'tutor', 'experienced', 'who teaches', 'professor'],
        'answer'   =>
            "Our faculty bring decades of real NEET expertise:\n\n" .
            "• Combined teaching experience of 23+ years in NEET coaching\n" .
            "• Deep NCERT command across Physics, Chemistry & Biology\n" .
            "• 50,000+ students taught and guided to success\n" .
            "• Personally invested in every student's NEET journey\n\n" .
            "You're learning from the best in the field. 💪",
    ],

    // ── Results / Achievements ────────────────────────────────────────────────
    [
        'keywords' => ['result', 'selection', 'rank', 'topper', 'success', 'mbbs', 'selected', 'achievement', 'track record'],
        'answer'   =>
            "We're proud of what we've built together! 🏆\n\n" .
            "• 15+ years of combined faculty experience\n" .
            "• 50,000+ students selected across medical colleges\n" .
            "• 5,00,000+ students taught and mentored\n" .
            "• 100% student connectivity — no one left behind\n\n" .
            "This is our first batch at Sarvam — and we're bringing everything we've built over decades to give you the best start possible.",
    ],

    // ── Study material ────────────────────────────────────────────────────────
    [
        'keywords' => ['material', 'notes', 'book', 'study', 'worksheet', 'mock', 'test series', 'question paper', 'ncert', 'module', 'dpp', 'assignment'],
        'answer'   =>
            "Yes! We provide comprehensive study support:\n\n" .
            "📚 Study Material — complete, NEET-aligned content\n" .
            "📝 Regular Assignments — topic-wise practice after every chapter\n" .
            "📊 Full Syllabus Test Series — mock tests aligned with the NEET pattern\n\n" .
            "🏫 Classroom Students: All material included in course fee\n" .
            "💻 Online Students: Hard copy modules delivered by courier + DPPs\n\n" .
            "Note: Recorded lectures are accessible on Android mobile & tablet only.",
    ],

    // ── Online / Offline classes ──────────────────────────────────────────────
    [
        'keywords' => ['online', 'virtual', 'zoom', 'remote', 'live class', 'recorded', 'video', 'digital', 'offline', 'live stream', 'classroom', 'physical'],
        'answer'   =>
            "Sarvam offers two class modes:\n\n" .
            "🏫 Classroom (Kota campus)\n" .
            "• Face-to-face classes with experienced faculty\n" .
            "• Live doubt-solving sessions\n" .
            "• Regular tests & disciplined learning environment\n" .
            "• Recorded lectures provided the next day\n\n" .
            "💻 Online (from anywhere)\n" .
            "• Live classes streamed in real time\n" .
            "• Recorded lectures available (Android mobile & tablet only)\n" .
            "• Hard copy modules delivered by courier\n" .
            "• Weekly doubt sessions & online tests\n\n" .
            "Same quality, same faculty — whichever mode you choose.\n\n" .
            "Register: {$d['register_online']}",
    ],

    // ── Doubt solving ─────────────────────────────────────────────────────────
    [
        'keywords' => ['doubt', 'help', 'stuck', 'clarif', 'revision', 'support'],
        'answer'   =>
            "Doubt clearing is a priority at Sarvam:\n" .
            "• Dedicated doubt sessions after each class\n" .
            "• WhatsApp support group for quick queries\n" .
            "• Free revision classes before exams\n" .
            "• 100% student connectivity — no one is left behind",
    ],

    // ── Courses overview ──────────────────────────────────────────────────────
    [
        'keywords' => ['course', 'program', 'what do you offer', 'preparation', 'neet preparation', 'dropper', 'class 11', 'class 12'],
        'answer'   =>
            "Sarvam Career Institute offers comprehensive NEET (UG) preparation for:\n\n" .
            "🌱 Class 11 Students — Nurture batch (2-year foundation program)\n" .
            "🔥 Class 12 Students — Enthuse batch (board + NEET preparation)\n" .
            "🏆 Class 12 (improvement) — Achiever batch\n" .
            "👑 12th Pass / Droppers — Leader batch\n\n" .
            "Every course includes structured study plans, a full syllabus test series, regular assignments, and personal mentoring.",
    ],

    // ── Parent tracking / app ─────────────────────────────────────────────────
    [
        'keywords' => ['parent', 'parents', 'track', 'progress', 'attendance', 'report', 'app', 'mobile app', 'ptm', 'parent teacher', 'performance'],
        'answer'   =>
            "Yes! Parents can stay fully updated on their child's progress. 👨‍👩‍👧\n\n" .
            "📱 Student Mobile App — parents can view:\n" .
            "   • Performance reports\n" .
            "   • Attendance records\n" .
            "   • Test scores\n\n" .
            "🤝 Parent-Teacher Meetings — held periodically so parents can discuss progress directly with faculty.\n\n" .
            "We believe parents are partners in every student's NEET journey.",
    ],

    // ── Hostel ────────────────────────────────────────────────────────────────
    [
        'keywords' => ['hostel', 'accommodation', 'stay', 'room', 'pg', 'paying guest', 'outstation', 'kota stay', 'live'],
        'answer'   =>
            "Yes! We help students find the right place to stay. 🏠\n\n" .
            "Sarvam Career Institute assists students in connecting with safe and hygienic hostel accommodations located near our Kota campus.\n\n" .
            "For hostel details and assistance, contact us:\n$phones\n\n" .
            "📍 Campus: C-9, New Rajeev Gandhi Nagar, Kota",
    ],

    // ── NEET exam info ────────────────────────────────────────────────────────
    [
        'keywords' => ['neet', 'exam', 'pattern', 'eligibility', 'cut off', 'cutoff', 'marks required', 'neet ug'],
        'answer'   =>
            "NEET-UG Quick Facts:\n" .
            "• Conducted by: NTA (National Testing Agency)\n" .
            "• Total marks: 720 (180 questions × 4 marks)\n" .
            "• Subjects: Physics (45Q), Chemistry (45Q), Biology (90Q)\n" .
            "• Eligibility: 17+, PCB in Class 12 with 50% marks\n" .
            "• General cut-off: ~550+ for govt. MBBS",
    ],

    // ── Scholarship / SSAT ───────────────────────────────────────────────────
    [
        'keywords' => ['scholarship', 'discount', 'merit', 'waiver', 'concession', 'free seat', 'ssat', 'test', 'scholarship test', 'admission test'],
        'answer'   =>
            "Yes! We conduct the SSAT — Sarvam Scholarship & Admission Test. 🎓\n\n" .
            "Through SSAT, students can win scholarships and secure admission to Sarvam Career Institute.\n\n" .
            "For SSAT dates, eligibility, and how to register:\n$phones\n\n" .
            "Or register directly:\n" .
            "🏫 Classroom: {$d['register_offline']}\n" .
            "💻 Online: {$d['register_online']}",
    ],

    // ── Contact ───────────────────────────────────────────────────────────────
    [
        'keywords' => ['contact', 'phone', 'call', 'number', 'whatsapp', 'reach', 'connect', 'enquiry', 'helpline'],
        'answer'   =>
            "You can reach us at:\n\n$phones\n\n" .
            "Our counsellors will help you choose the right batch for your NEET goal!",
    ],

    // ── Demo class ────────────────────────────────────────────────────────────
    [
        'keywords' => ['demo', 'trial', 'free class', 'sample class', 'try', 'visit'],
        'answer'   =>
            "We offer a FREE demo class for any batch!\n\n" .
            "Call us to schedule:\n$phones\n\n" .
            "Or register directly:\n" .
            "🏫 Offline: {$d['register_offline']}\n" .
            "💻 Online: {$d['register_online']}\n\n" .
            "Completely free, no commitment!",
    ],

    // ── Location ──────────────────────────────────────────────────────────────
    [
        'keywords' => ['location', 'address', 'where', 'branch', 'centre', 'center', 'near', 'direction', 'map', 'kota'],
        'answer'   =>
            "📍 {$d['institute_name']}\n" .
            "   C-9, New Rajeev Gandhi Nagar\n" .
            "   Kota, Rajasthan\n\n" .
            "Find us on Google Maps by searching \"{$d['institute_name']} Kota\".\n\n" .
            "For directions: $phones",
    ],

];
