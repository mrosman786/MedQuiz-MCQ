<?php
/**
 * Shared display helpers: subject codes, attempt labels.
 */

declare(strict_types=1);

/**
 * Map of all known subject codes from the question bank to friendly names.
 * Codes that don't appear here are rendered as the bare 3-letter code.
 */
function subject_label(?string $code): string {
    if ($code === null || $code === '') return '';
    $map = [
        'ANA' => 'Anatomy',
        'PHY' => 'Physiology',
        'PAT' => 'Pathology',
        'PHA' => 'Pharmacology',
        'COM' => 'Community Medicine',
        'BSE' => 'Behavioural Sciences',
        'BHS' => 'Behavioural Health Sci.',
        'DMT' => 'Dental Materials',
        'PHS' => 'Pharm. Sciences',
        'BPH' => 'Biophysics',
        'NEW' => 'Other',
    ];
    $code = strtoupper($code);
    return $map[$code] ?? $code;
}

/**
 * Render a human label for an attempt row (or any associative array
 * that has speciality/subject/paper_no fields).
 *
 *   { speciality: null, subject: null, paper_no: null }   → "Random mix"
 *   { speciality: "PATHOLOGY" }                            → "Pathology"
 *   { subject: "ANA" }                                     → "Anatomy"
 *   { speciality: "MEDICINE & ALLIED", subject: "PHY" }    → "Medicine & Allied · Physiology"
 *   { speciality: ..., subject: ..., paper_no: 1 }         → "... · ... · Paper 1"
 */
function attempt_label(array $row): string {
    $parts = [];
    if (!empty($row['speciality'])) {
        // Prettify SHOUTING speciality names.
        $parts[] = mb_convert_case(mb_strtolower($row['speciality']), MB_CASE_TITLE);
    }
    if (!empty($row['subject'])) {
        $parts[] = subject_label((string)$row['subject']);
    }
    if (!empty($row['paper_no'])) {
        $parts[] = 'Paper ' . (int)$row['paper_no'];
    }
    return $parts ? implode(' · ', $parts) : 'Random mix';
}
