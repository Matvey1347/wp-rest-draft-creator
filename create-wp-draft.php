<?php

declare(strict_types=1);

/**
 * Create a draft post on a WordPress site via REST API.
 *
 * Usage:
 * php create-wp-draft.php https://example.com username application_password
 */

const TIMEOUT_SECONDS = 10;

if ($argc < 4) {
    fwrite(STDERR, "Usage: php create-wp-draft.php <site_url> <username> <password>\n");
    exit(1);
}

$siteUrl = rtrim($argv[1], '/');
$username = $argv[2];
$password = $argv[3];

if (!filter_var($siteUrl, FILTER_VALIDATE_URL)) {
    fwrite(STDERR, "Error: invalid site URL.\n");
    exit(1);
}

$endpoint = $siteUrl . '/wp-json/wp/v2/posts';

$payload = [
    'title'   => 'Test draft post from API',
    'content' => 'This is a test draft post created via the WordPress REST API.',
    'status'  => 'draft',
];

$ch = curl_init($endpoint);

curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPAUTH       => CURLAUTH_BASIC,
    CURLOPT_USERPWD        => $username . ':' . $password,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'Accept: application/json',
    ],
    CURLOPT_POSTFIELDS     => json_encode($payload, JSON_THROW_ON_ERROR),
    CURLOPT_CONNECTTIMEOUT => TIMEOUT_SECONDS,
    CURLOPT_TIMEOUT        => TIMEOUT_SECONDS,
]);

$responseBody = curl_exec($ch);
$curlErrorNo = curl_errno($ch);
$curlError = curl_error($ch);
$httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

curl_close($ch);

if ($curlErrorNo !== 0) {
    if ($curlErrorNo === CURLE_OPERATION_TIMEDOUT) {
        fwrite(STDERR, "Error: request timeout after " . TIMEOUT_SECONDS . " seconds.\n");
        exit(1);
    }

    fwrite(STDERR, "Error: site unavailable or connection failed. cURL error {$curlErrorNo}: {$curlError}\n");
    exit(1);
}

$data = json_decode((string) $responseBody, true);

if ($httpCode >= 200 && $httpCode < 300 && is_array($data) && isset($data['id'])) {
    echo "Created draft post ID: {$data['id']}\n";
    exit(0);
}

$errorCode = is_array($data) && isset($data['code']) ? (string) $data['code'] : 'unknown_error';
$errorMessage = is_array($data) && isset($data['message']) ? strip_tags((string) $data['message']) : 'Unexpected response from WordPress.';

$hint = match ($httpCode) {
    401 => 'Authentication failed. Check username and password/application password.',
    403 => 'Permission denied. The user may not have permission to create posts.',
    404 => 'REST API endpoint not found. Check the site URL and whether REST API is enabled.',
    0   => 'No HTTP response received.',
    default => 'WordPress returned an error response.',
};

fwrite(
    STDERR,
    "Error: {$hint}\nHTTP code: {$httpCode}\nWordPress error: {$errorCode}\nMessage: {$errorMessage}\n"
);

exit(1);
