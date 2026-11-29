<?php
$role = $argv[1] ?? 'renter';
$out = $argv[2] ?? '';
$base = '';
$fullName = match ($role) { 'admin' => 'Preview Administrator', 'owner' => 'Preview Owner', default => 'Preview Renter' };
$user = ['id'=>0,'username'=>'preview-account','email'=>'preview@example.test','full_name'=>$fullName,'role'=>$role,'email_verified_at'=>null,'contact_number'=>null];
ob_start();
require 'C:/Users/MyPc/Documents/BoardMap-Security/Web/public/dashboard.php';
$html = ob_get_clean();
$html = str_replace('<script src="../assets/dashboard.js" defer></script>', '', $html);
$html = str_replace('../assets/', '../../Web/public/assets/', $html);
file_put_contents($out, $html);