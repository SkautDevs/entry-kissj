<?php

declare(strict_types=1);

// Per-event configuration defaults.
// For a real event: copy to config.php (git-ignored, survives FTP re-uploads) and edit.
return [
    // Trailing slash required.
    'kissj_base_uri' => 'https://staging.kissj.net/',
    // Participants born strictly before this date show as 18+ (use the event start date minus 18 years).
    'adult_cutoff_date' => '2006-08-01',
    // Disable when the event does not use Safe From Harm (kissj then reports sfh=false for everyone).
    'sfh_required' => true,
    // Git-ignored list of people who must sign a paper at the gate: one full name per line
    // (any word order, case-insensitive, diacritics significant). Matched people get a
    // "✍️ potřeba podepsat" badge; a missing file simply turns the feature off.
    'sign_people_file' => __DIR__ . '/sign-people.txt',
];
