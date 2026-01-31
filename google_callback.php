<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require 'db.php';
require 'google_config.php';

if (!isset($_GET['code'])) {
    echo 'Missing authorization code.';
    exit;
}

if (!isset($_GET['state']) || !isset($_SESSION['oauth_state']) || $_GET['state'] !== $_SESSION['oauth_state']) {
    echo 'Invalid OAuth state.';
    exit;
}

$code = $_GET['code'];

$postFields = [
    'code' => $code,
    'client_id' => GOOGLE_CLIENT_ID,
    'client_secret' => GOOGLE_CLIENT_SECRET,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'grant_type' => 'authorization_code'
];

$ch = curl_init(GOOGLE_TOKEN_ENDPOINT);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postFields));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);
if ($response === false) {
    echo 'Error while requesting access token.';
    exit;
}
curl_close($ch);

$tokenData = json_decode($response, true);

if (!isset($tokenData['access_token'])) {
    echo 'Access token not found in response.';
    exit;
}

$accessToken = $tokenData['access_token'];

$ch = curl_init(GOOGLE_USERINFO_ENDPOINT);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $accessToken
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$userInfoResponse = curl_exec($ch);
if ($userInfoResponse === false) {
    echo 'Error while requesting user info.';
    exit;
}
curl_close($ch);

$userInfo = json_decode($userInfoResponse, true);

if (!isset($userInfo['sub'])) {
    echo 'User ID not found in user info.';
    exit;
}

$rawName   = $userInfo['name'] ?? '';
$rawEmail  = $userInfo['email'] ?? '';
$rawPic    = $userInfo['picture'] ?? '';

$googleId  = mysqli_real_escape_string($conn, $userInfo['sub']);
$name      = mysqli_real_escape_string($conn, $rawName);
$email     = mysqli_real_escape_string($conn, $rawEmail);
$picture   = mysqli_real_escape_string($conn, $rawPic);

$sqlCheck = "SELECT id, name, email, phone, picture FROM users WHERE google_id = '$googleId' LIMIT 1";
$result   = mysqli_query($conn, $sqlCheck);

$userId      = null;
$userName    = $rawName;
$userEmail   = $rawEmail;
$userPicture = $rawPic;

if ($result && mysqli_num_rows($result) > 0) {
    $row = mysqli_fetch_assoc($result);
    $userId      = (int)$row['id'];
    $userName    = $row['name'] ?: $rawName;
    $userEmail   = $row['email'] ?: $rawEmail;
    $userPicture = $row['picture'] ?: $rawPic;

    $sqlUpdate = "
        UPDATE users
        SET name = '$name', email = '$email', picture = '$picture'
        WHERE id = $userId
    ";
    mysqli_query($conn, $sqlUpdate);
} else {
    $sqlInsert = "
        INSERT INTO users (google_id, name, email, picture)
        VALUES ('$googleId', '$name', '$email', '$picture')
    ";
    mysqli_query($conn, $sqlInsert);
    $userId = mysqli_insert_id($conn);
}

$_SESSION['user_id']       = $userId;
$_SESSION['user_name']     = $userName;
$_SESSION['user_email']    = $userEmail;
$_SESSION['user_picture']  = $userPicture;

$adminEmail = 'lucasfss.contato@gmail.com';
$_SESSION['is_admin'] = (strcasecmp($userEmail, $adminEmail) === 0);

$redirect = $_SESSION['oauth_redirect'] ?? 'enquiry.php';

unset($_SESSION['oauth_state'], $_SESSION['oauth_redirect']);

header('Location: ' . $redirect);
exit;
