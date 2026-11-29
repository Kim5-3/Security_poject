<?php
declare(strict_types=1);

/*
 * questions.php - the official question bank from handout section 5.
 * Per the teacher's update, each user CHOOSES 3 different questions.
 */

const QUESTION_BANK = [
    1 => 'What was the name of your first pet?',
    2 => 'Who was your best friend in elementary school?',
    3 => 'Who was your favorite teacher in high school?',
    4 => 'What is your mother’s maiden first name?',
    5 => 'What street did you live on in Grade 1?',
    6 => 'What was the first song you learned by heart?',
    7 => 'What was the name of your elementary school?',
    8 => 'What dish did you cook for the first time?',
];

/**
 * Answers are compared case-insensitively: "Bantay" and "bantay" match.
 * We trim and lower-case before hashing and before verifying.
 */
function normalize_answer(string $answer): string
{
    return mb_strtolower(trim($answer), 'UTF-8');
}

/**
 * For a username that does NOT exist, Forgot Password must look exactly the
 * same as for a real account (protection 4). We show three questions chosen
 * from a keyed hash of the username, so the same fake username always
 * shows the same three questions - just like a real account would.
 */
function decoy_questions_for(string $usernameTyped): array
{
    $seed = hash_hmac('sha256', 'decoy:' . mb_strtolower($usernameTyped), (string)config('app_secret'));
    $numbers = array_keys(QUESTION_BANK);
    usort($numbers, static fn(int $a, int $b): int => strcmp(hash('sha256', $seed . $a), hash('sha256', $seed . $b)));
    $chosen = array_slice($numbers, 0, AUTH_QUESTION_COUNT);
    sort($chosen);
    return $chosen;
}
