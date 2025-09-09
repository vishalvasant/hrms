<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// --- Configuration ---
$apiBaseUrl = 'http://122.179.128.233:44308/api';
$credentials = [
    'UserName' => 'hr@shreejiquarry.com',
    'Password' => '1234',
    'authkey' => 'Shreeji@123'
];

// --- Helper Function for cURL ---
function execute_curl_request($url, $method = 'POST', $payload = null, $headers = [])
{
    echo "\n--- Executing cURL Request ---\n";
    echo "URL: $url\n";
    echo "Method: $method\n";

    $ch = curl_init();

    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_VERBOSE, true); // Enable verbose output for debugging
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
    curl_setopt($ch, CURLOPT_TIMEOUT, 60);

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, 1);
        if ($payload) {
            $jsonPayload = json_encode($payload);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonPayload);
            echo "Payload: $jsonPayload\n";
            $headers[] = 'Content-Length: ' . strlen($jsonPayload);
        }
    } elseif ($method === 'GET' && $payload) {
        // Non-standard GET with body, as used in the original command
        $jsonPayload = json_encode($payload);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'GET');
        curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonPayload);
        echo "Payload (for GET): $jsonPayload\n";
        $headers[] = 'Content-Length: ' . strlen($jsonPayload);
    }

    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    echo "Headers: " . implode(', ', $headers) . "\n";

    // For HTTPS, you might need to uncomment these lines if the server has SSL/TLS issues.
    // curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    // curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

    $responseBody = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);

    echo "\n--- cURL Response ---\n";
    if ($error) {
        echo "cURL Error: $error\n";
    }
    echo "HTTP Status Code: $httpCode\n";
    echo "Response Body:\n$responseBody\n";

    curl_close($ch);

    return ['body' => $responseBody, 'code' => $httpCode, 'error' => $error];
}

// --- Step 1: Authentication ---
echo "\n--- Step 1: Authenticating... ---";
$authHeaders = ['Content-Type: application/json', 'Accept: application/json'];
$authResult = execute_curl_request($apiBaseUrl . '/token', 'POST', $credentials, $authHeaders);

if ($authResult['error'] || $authResult['code'] != 200 || empty($authResult['body'])) {
    echo "\nAuthentication failed. Cannot proceed to fetch data. Exiting.\n";
    exit;
}

$authToken = $authResult['body'];
echo "\nAuthentication successful. Token received.\n";

// --- Step 2: Fetch Attendance Data ---
echo "\n--- Step 2: Fetching Attendance Data... ---";
$dataUrl = $apiBaseUrl . '/Timesheetpunchclocks/GetPunchData';
$dataPayload = [
    'employeeId' => '0',
    'fromDate' => '2025-07-23T00:00:00',
    'toDate' => '2025-07-23T23:59:59'
];
$dataHeaders = [
    'Content-Type: application/json',
    'Accept: application/json',
    'Authorization: Bearer ' . $authToken
];

$dataResult = execute_curl_request($dataUrl, 'GET', $dataPayload, $dataHeaders);

if ($dataResult['error'] || $dataResult['code'] != 200) {
    echo "\nFailed to fetch attendance data. Exiting.\n";
    exit;
}

echo "\n--- Final Result ---";
echo "\nAttendance data fetched successfully!\n";
echo "\nResponse:\n";
print_r(json_decode($dataResult['body'], true));

echo "\n\n--- Script Finished ---\n";

?>
