<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require 'google_config.php';

$redirectAfterLogin = $_GET['redirect'] ?? 'enquiry.php';
$_SESSION['oauth_redirect'] = $redirectAfterLogin;

$params = [
    'client_id' => GOOGLE_CLIENT_ID,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'response_type' => 'code',
    'scope' => 'openid email profile',
    'access_type' => 'online',
    'include_granted_scopes' => 'true',
    'state' => bin2hex(random_bytes(8))
];

$_SESSION['oauth_state'] = $params['state'];

$authUrl = GOOGLE_OAUTH_ENDPOINT . '?' . http_build_query($params);

header('Location: ' . $authUrl);
exit;
