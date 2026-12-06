<?php
declare(strict_types=1);
require_once __DIR__.'/../app/bootstrap.php';

function google_fail(string $message): never {
    unset($_SESSION['oauth_state'], $_SESSION['oauth_code_verifier'], $_SESSION['oauth_started_at']);
    flash($message, 'error');
    go('login.php');
}

$g = $config['google'] ?? [];
$clientId = trim((string)($g['client_id'] ?? ''));
$clientSecret = trim((string)($g['client_secret'] ?? ''));
$redirectUri = trim((string)($g['redirect_uri'] ?? ''));
$expectedState = (string)($_SESSION['oauth_state'] ?? '');
$verifier = (string)($_SESSION['oauth_code_verifier'] ?? '');
$startedAt = (int)($_SESSION['oauth_started_at'] ?? 0);
$returnedState = (string)($_GET['state'] ?? '');

if ($clientId === '' || $clientSecret === '' || $redirectUri === '') {
    google_fail('Google sign-in is not configured. Please contact the site administrator.');
}
if (isset($_GET['error'])) {
    google_fail('Google sign-in was cancelled or denied. You can try again.');
}
if ($expectedState === '' || $returnedState === '' || !hash_equals($expectedState, $returnedState) || $verifier === '' || $startedAt < time() - 600) {
    google_fail('Google sign-in session expired or could not be verified. Please try again.');
}
$code = trim((string)($_GET['code'] ?? ''));
if ($code === '') google_fail('Google did not return an authorization code. Please try again.');

// Consume one-time state before making outbound requests.
unset($_SESSION['oauth_state'], $_SESSION['oauth_code_verifier'], $_SESSION['oauth_started_at']);
if (!function_exists('curl_init')) {
    google_fail('The server is missing the PHP cURL extension required for secure Google sign-in.');
}

function google_http_post(string $url, array $fields): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($fields, '', '&', PHP_QUERY_RFC3986),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
    ]);
    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    if ($body === false || $status < 200 || $status >= 300) {
        error_log('BORROWBOX Google token exchange failed; HTTP '.$status.' '.$error);
        return [];
    }
    $data = json_decode((string)$body, true);
    return is_array($data) ? $data : [];
}

function google_http_get(string $url): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
    ]);
    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    if ($body === false || $status < 200 || $status >= 300) {
        error_log('BORROWBOX Google ID-token verification request failed; HTTP '.$status.' '.$error);
        return [];
    }
    $data = json_decode((string)$body, true);
    return is_array($data) ? $data : [];
}

$tokens = google_http_post('https://oauth2.googleapis.com/token', [
    'code' => $code,
    'client_id' => $clientId,
    'client_secret' => $clientSecret,
    'redirect_uri' => $redirectUri,
    'grant_type' => 'authorization_code',
    'code_verifier' => $verifier,
]);
$idToken = (string)($tokens['id_token'] ?? '');
if ($idToken === '') google_fail('Google could not complete sign-in. Check the OAuth Client settings and try again.');

// Ask Google's HTTPS tokeninfo endpoint to validate the signed ID token,
// then independently enforce this app's audience, issuer, expiry and email rules.
$claims = google_http_get('https://oauth2.googleapis.com/tokeninfo?'.http_build_query(['id_token' => $idToken], '', '&', PHP_QUERY_RFC3986));
$issuer = (string)($claims['iss'] ?? '');
$audience = (string)($claims['aud'] ?? '');
$expires = (int)($claims['exp'] ?? 0);
$email = strtolower(trim((string)($claims['email'] ?? '')));
$verified = filter_var($claims['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
$subject = trim((string)($claims['sub'] ?? ''));
$name = trim((string)($claims['name'] ?? ''));
if (!$claims || !hash_equals($clientId, $audience) || !in_array($issuer, ['accounts.google.com', 'https://accounts.google.com'], true) || $expires <= time() || !$verified || $subject === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    google_fail('Google account verification failed. Please try again with a verified Google account.');
}

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1 FOR UPDATE');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if (!$user) {
        if ($name === '') $name = strstr($email, '@', true) ?: 'BORROWBOX User';
        $insert = $pdo->prepare('INSERT INTO users (name, email, password_hash, email_verified_at) VALUES (?, ?, NULL, NOW())');
        $safeName = function_exists('mb_substr') ? mb_substr($name, 0, 120, 'UTF-8') : substr($name, 0, 120);
        $insert->execute([$safeName, $email]);
        $userId = (int)$pdo->lastInsertId();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
    } elseif (empty($user['email_verified_at'])) {
        // A verified Google email can safely confirm the matching local email address.
        $pdo->prepare('UPDATE users SET email_verified_at = NOW() WHERE id = ?')->execute([(int)$user['id']]);
        $user['email_verified_at'] = date('Y-m-d H:i:s');
    }
    if (!$user) throw new RuntimeException('Could not load the local user record.');
    $pdo->commit();

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int)$user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role'],
        'phone' => $user['phone'],
        'borrow_trust_score' => $user['borrow_trust_score'],
        'lend_trust_score' => $user['lend_trust_score'],
    ];
    flash('You are now signed in with Google. Welcome to BORROWBOX!');
    go('dashboard.php');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('BORROWBOX Google account login failed: '.$e->getMessage());
    google_fail('We could not finish creating or opening your BORROWBOX account. Please try again.');
}
