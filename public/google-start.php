<?php
declare(strict_types=1);
require_once __DIR__.'/../app/bootstrap.php';

$g = $config['google'] ?? [];
$clientId = trim((string)($g['client_id'] ?? ''));
$redirectUri = trim((string)($g['redirect_uri'] ?? ''));
if ($clientId === '' || $redirectUri === '') {
    flash('Google sign-in is not configured yet. Add the Client ID and exact callback URL in config.php.', 'error');
    go('login.php');
}
if (!filter_var($redirectUri, FILTER_VALIDATE_URL) || !str_starts_with($redirectUri, 'https://')) {
    flash('Google sign-in requires a valid HTTPS callback URL.', 'error');
    go('login.php');
}

// OAuth state prevents login CSRF; PKCE protects the authorization code.
$state = bin2hex(random_bytes(32));
$verifier = rtrim(strtr(base64_encode(random_bytes(64)), '+/', '-_'), '=');
$challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
$_SESSION['oauth_state'] = $state;
$_SESSION['oauth_code_verifier'] = $verifier;
$_SESSION['oauth_started_at'] = time();

$params = [
    'client_id' => $clientId,
    'redirect_uri' => $redirectUri,
    'response_type' => 'code',
    'scope' => 'openid email profile',
    'state' => $state,
    'code_challenge' => $challenge,
    'code_challenge_method' => 'S256',
    'prompt' => 'select_account',
];
header('Location: https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query($params, '', '&', PHP_QUERY_RFC3986));
exit;
