<?php
/**
 * ╔══════════════════════════════════════════════════════════════╗
 *  SARVAM COACHING — MASTER DATA FILE
 *  Edit this file to update ANYTHING on the chatbot.
 *  No other file needs to be touched.
 * ╚══════════════════════════════════════════════════════════════╝
 */
return [

    // ── Institute ─────────────────────────────────────────────────────────────
    'institute_name' => 'Sarvam Career Institute',
    'tagline'        => 'India\'s Most Trusted NEET Coaching',

    // ── Contact ───────────────────────────────────────────────────────────────
    'phones' => ['70451 44445', '86908 77701'],

    // ── Registration links ────────────────────────────────────────────────────
    'register_offline' => 'https://sarvamcareerinstitute.com/homenew/Classroom-Course-Registration',
    'register_online'  => 'https://digital.sarvamcareerinstitute.com',

    // ── Batches ───────────────────────────────────────────────────────────────
    // To update a batch: just change next_batch, fees, or medium below.
    // Set next_batch to null if "Contact us for details".
    'batches' => [

        'nurture' => [
            'name'        => 'Nurture',
            'emoji'       => '🌱',
            'for'         => 'Class 11 Students',
            'medium'      => 'English Medium Only',
            'mode'        => 'Offline & Online',
            'next_batch'  => '10 June 2026',          // ← change date here
            'fees' => [
                'offline'              => '₹1,25,000',
                'online_with_module'   => '₹7,499',
                'online_without_module'=> '₹4,999',
            ],
        ],

        'enthuse' => [
            'name'        => 'Enthuse',
            'emoji'       => '🔥',
            'for'         => 'Class 12 Students',
            'medium'      => 'English Medium Only',
            'mode'        => 'Offline & Online',
            'next_batch'  => null,                    // null = "Contact us for details"
            'fees' => [
                'offline'              => '₹1,30,000',
                'online_with_module'   => '₹7,499',
                'online_without_module'=> '₹4,999',
            ],
        ],

        'achiever' => [
            'name'        => 'Achiever',
            'emoji'       => '🏆',
            'for'         => 'Class 12 Students (aiming for improvement)',
            'medium'      => 'English & Hindi Medium',
            'mode'        => 'Offline & Online',
            'next_batch'  => '3 June 2026',           // ← change date here
            'fees' => [
                'offline'              => '₹1,35,000',
                'online_with_module'   => '₹7,499',
                'online_without_module'=> '₹4,999',
            ],
        ],

        'leader' => [
            'name'        => 'Leader',
            'emoji'       => '👑',
            'for'         => '12th Pass Students',
            'medium'      => null,                    // null = "Contact us"
            'mode'        => 'Offline & Online',
            'next_batch'  => null,
            'fees'        => null,                    // null = "Contact us for details"
        ],

    ],

];
