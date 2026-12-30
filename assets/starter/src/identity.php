<?php
declare(strict_types=1);

function adminEmail(mixed $input): string {
    if (!is_string($input)) return '';
    $email=strtolower(trim($input));
    return strlen($email)<=254 && filter_var($email,FILTER_VALIDATE_EMAIL) ? $email : '';
}

function loginFingerprint(string $email,string $hash,int $generation): string {
    return hash('sha256',$email."\0".$hash."\0".$generation);
}

function startAdminSession(string $email,string $hash,int $generation): void {
    session_regenerate_id(true);
    $_SESSION=['auth'=>loginFingerprint($email,$hash,$generation),'last'=>time(),'csrf'=>bin2hex(random_bytes(24))];
}

function adminPassword(mixed $input): string {
    return is_string($input) && strlen($input)<=72 && !str_contains($input,"\0") ? $input : '';
}
