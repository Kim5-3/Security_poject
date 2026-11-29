<?php
declare(strict_types=1);

/*
 * scripts/create_admin.php - creates the administrator account.
 * The admin role can NEVER be chosen in the registration form; it is only
 * set here, from the command line, by the person who runs the server.
 *
 *   php scripts/create_admin.php
 *
 * It asks for the same fields as registration and runs the same
 * validation. The admin must then verify the email with the OTP on the
 * first log-in (the same log-in + OTP flow as everyone else).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Page Not Found');
}
require dirname(__DIR__) . '/php/bootstrap.php';

function ask(string $label, bool $hidden = false): string
{
    echo $label . ': ';
    if ($hidden && stripos(PHP_OS_FAMILY, 'Windows') === false) {
        system('stty -echo');
        $value = trim((string)fgets(STDIN));
        system('stty echo');
        echo "\n";
        return $value;
    }
    return trim((string)fgets(STDIN));
}

echo "== Create BoardMap Security administrator ==\n";
$in = [
    'id_number' => ask('ID Number (xxxx-xxxx)'),
    'first_name' => ask('First Name'),
    'middle_name' => ask('Middle Name (optional)'),
    'family_name' => ask('Family Name'),
    'name_extension' => '',
    'birthdate' => ask('Birthdate (YYYY-MM-DD)'),
    'street' => ask('Purok / Street'),
    'barangay' => ask('Barangay'),
    'city' => ask('Municipality / City'),
    'province' => ask('Province'),
    'country' => ask('Country'),
    'zip_code' => ask('ZIP Code'),
    'email' => ask('Email (a real inbox for the OTP)'),
    'username' => ask('Username'),
    'password' => ask('Password', true),
    'password_confirm' => ask('Re-enter Password', true),
    'contact_number' => ask('Contact Number (09xxxxxxxxx)'),
    'account_type' => 'Boarding House Owner',
    'id_expiry_date' => ask('Valid ID Expiration Date (YYYY-MM-DD)'),
    'affiliation' => ask('School / Workplace / Business'),
    'privacy_consent' => '1',
];
echo "Security questions (choose 3 different numbers):\n";
foreach (QUESTION_BANK as $no => $text) {
    echo "  $no. $text\n";
}
for ($i = 1; $i <= AUTH_QUESTION_COUNT; $i++) {
    $in["question_$i"] = ask("Question $i number");
    $in["answer_$i"] = ask("Answer $i");
}

[$clean, $errors] = validate_registration($in);
if ($errors) {
    echo "\nPlease fix:\n";
    foreach ($errors as $field => $msg) {
        echo "  - $field: $msg\n";
    }
    exit(1);
}

$pdo = db();
$pdo->beginTransaction();
$hash = password_hash($clean['password'], PASSWORD_ARGON2ID);
$pdo->prepare(
    'INSERT INTO users (id_number, first_name, middle_name, family_name, name_extension, birthdate, age, street, barangay, city,
        province, country, zip_code, email, username, password_hash, role, contact_number_enc, account_type,
        id_expiry_date, affiliation, privacy_consent_at, created_at)
     VALUES (?, ?, ?, ?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'admin\', ?, ?, ?, ?, ?, ?)'
)->execute([
    $clean['id_number'], $clean['first_name'], $clean['middle_name'] ?: null, $clean['family_name'], $clean['birthdate'], $clean['age'],
    $clean['street'], $clean['barangay'], $clean['city'], $clean['province'], $clean['country'], $clean['zip_code'],
    $clean['email'], $clean['username'], $hash, encrypt_field($clean['contact_number']), $clean['account_type'],
    $clean['id_expiry_date'], $clean['affiliation'], now_sql(), now_sql(),
]);
$answer = $pdo->prepare('INSERT INTO auth_answers (user_id, question_no, answer_hash) VALUES (?, ?, ?)');
foreach ($clean['answers'] as $entry) {
    $answer->execute([$clean['id_number'], $entry['question'], password_hash(normalize_answer($entry['answer']), PASSWORD_ARGON2ID)]);
}
$pdo->prepare('INSERT INTO password_history (user_id, password_hash) VALUES (?, ?)')->execute([$clean['id_number'], $hash]);
$pdo->commit();
log_event('REGISTERED', $clean['username'], $clean['id_number'], 'Administrator created from the command line');

echo "\nAdministrator '{$clean['username']}' created. Log in at /login - the first log-in asks you to verify the email with an OTP.\n";
