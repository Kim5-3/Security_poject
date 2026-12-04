<?php
declare(strict_types=1);

/*
 * BoardMap Security - security settings.
 *
 * These are the EXACT values from the teacher's updated announcement.
 * They replace the student-number (D1/D2) formulas of handout section 2.2.
 * Every page, script and email reads them from here, so a value is
 * changed in one place only.
 */

const SYSTEM_NAME = 'BoardMap Security';     // approved prospect name (shown above the header)
const APP_TIMEZONE = 'Asia/Manila';          // all displayed times are Philippine time

const USERNAME_MIN = 6;
const USERNAME_MAX = 20;
const PASSWORD_MIN = 8;
const PASSWORD_MAX = 64;
const NAME_MIN = 2;
const NAME_MAX = 50;

const FORGOT_LINK_AFTER = 2;                 // consecutive failures before "Forgot Password? Reset Here"

// Progressive lockout: consecutive failures => seconds locked.
// 3 failures = 15 s, 6 failures = 30 s, 9 failures = 60 s (and 60 s for every 3 after that).
const LOCKOUT_TIERS = [3 => 15, 6 => 30, 9 => 60];

const OTP_LENGTH = 6;
const OTP_EXPIRY_MINUTES = 5;
const OTP_MAX_ATTEMPTS = 3;                  // 3 wrong entries cancel the code (handout 6.2)
const OTP_RESEND_COOLDOWN = 60;              // seconds between "Resend OTP"
const OTP_MAX_RESENDS = 3;                   // resends allowed ...
const OTP_RESEND_WINDOW_MINUTES = 15;        // ... per 15 minutes

const IDLE_TIMEOUT_MINUTES = 15;             // log out after 15 minutes without activity
const IDLE_TIMEOUT_SECONDS = IDLE_TIMEOUT_MINUTES * 60;
const IDLE_WARNING_SECONDS = 60;             // show the countdown warning for the last minute

const IP_BLOCK_THRESHOLD = 10;               // failures from one IP, across ANY accounts ...
const IP_BLOCK_WINDOW_MINUTES = 10;          // ... within 10 minutes ...
const IP_BLOCK_MINUTES = 10;                 // ... block that IP for 10 minutes

const PASSWORD_HISTORY_COUNT = 3;            // the last 3 passwords cannot be reused
const AUTH_QUESTION_COUNT = 3;               // user chooses 3 DIFFERENT questions from the bank

const CAPTCHA_LENGTH = 6;                    // GD image CAPTCHA: 5-6 characters
const RESET_AUTH_MINUTES = 10;               // how long a verified reset authorization lasts

// The live "is this username taken?" check (handout 4.9) necessarily says
// whether a username exists, so it is rate-limited per IP to stop bulk
// username harvesting. 30 lookups per 5 minutes is plenty for a person typing.
const USERNAME_CHECK_LIMIT = 30;
const USERNAME_CHECK_WINDOW_SECONDS = 300;

/** Seconds of lockout for a given number of consecutive failures (0 = not a tier). */
function lockout_seconds_for(int $failures): int
{
    if ($failures < 3 || $failures % 3 !== 0) {
        return 0;
    }
    return LOCKOUT_TIERS[$failures] ?? 60;   // after tier 3, every 3rd failure locks 60 s again
}

/** Tier number (1, 2 or 3) reached at a given failure count. */
function lockout_tier_for(int $failures): int
{
    return min(3, intdiv($failures, 3));
}
