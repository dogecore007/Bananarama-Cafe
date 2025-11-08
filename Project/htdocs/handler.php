<?php
header('Content-Type: application/json');

$apiKey = "AIzaSyBRUBswjtHxU3-3EwFJQniZA3Rx-QGdos0"; 
$apiUrl = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=" . $apiKey;

$json_input = file_get_contents('php://input');
$data = json_decode($json_input, true);

if (empty($data) || empty($data['contents'])) {
    echo json_encode(['error' => 'No valid contents received.']);
    exit;
}

$payload = [
    'contents' => $data['contents']
];

$ch = curl_init($apiUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json'
]);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

if ($http_code !== 200) {
    http_response_code($http_code); 
    echo $response ?: json_encode(['error' => "API call failed with HTTP code $http_code."]);
    curl_close($ch);
    exit;
}

curl_close($ch);

echo $response;
?>