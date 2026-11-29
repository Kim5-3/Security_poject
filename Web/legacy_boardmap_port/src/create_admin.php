<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$name=trim((string)readline('Administrator full name: '));
$username=strtolower(trim((string)readline('Administrator username (6-20 letters/digits): ')));
$email=strtolower(trim((string)readline('Administrator email: ')));
if(mb_strlen($name)<2||!preg_match('/^[a-z][a-z0-9]{5,19}$/',$username)||!filter_var($email,FILTER_VALIDATE_EMAIL))exit("Invalid administrator details.\n");
echo 'Administrator password (minimum 12 characters): ';
if(PHP_OS_FAMILY==='Windows')$password=trim((string)readline());else{system('stty -echo');$password=trim((string)readline());system('stty echo');echo "\n";}
echo 'Confirm password: ';
if(PHP_OS_FAMILY==='Windows')$confirm=trim((string)readline());else{system('stty -echo');$confirm=trim((string)readline());system('stty echo');echo "\n";}
if(strlen($password)<12||strlen($password)>64||!preg_match('/[A-Z]/',$password)||!preg_match('/[a-z]/',$password)||!preg_match('/\d/',$password)||!preg_match('/[^A-Za-z0-9]/',$password)||$password!==$confirm)exit("Passwords must match, contain 12–64 characters, and include upper/lowercase, a number, and a symbol.\n");
$q=$pdo->prepare('SELECT id FROM users WHERE email=? OR username=?');$q->execute([$email,$username]);if($q->fetch())exit("That email or username already exists.\n");
$passwordHash=password_hash($password,PASSWORD_ARGON2ID);$pdo->prepare("INSERT INTO users(full_name,username,email,password_hash,role) VALUES(?,?,?,?,'admin')")->execute([$name,$username,$email,$passwordHash]);
$id=(int)$pdo->lastInsertId();
$pdo->prepare('INSERT INTO password_history(user_id,password_hash) VALUES(?,?)')->execute([$id,$passwordHash]);
// Admins must verify control of the inbox, then sign in using the same OTP flow.
issue_otp($id,$email,'email_verification');
echo "Admin account created. Verify the email OTP before signing in.\n";
