
<?php

function geocodeAddress($address) {

    $address = trim($address);

    if ($address === '') {
        return false;
    }

    $url = 'https://nominatim.openstreetmap.org/search?' .
        http_build_query([
            'q' => $address,
            'format' => 'jsonv2',
            'limit' => 1
        ]);

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_USERAGENT =>
            'InternshipManagementPlatform/1.0 (student project)',
        CURLOPT_HTTPHEADER => [
            'Accept: application/json'
        ]
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    if ($response === false || $httpCode !== 200) {
        return false;
    }

    $data = json_decode($response, true);

    if (empty($data[0]['lat']) ||
        empty($data[0]['lon']) ||
        empty($data[0]['display_name'])) {
        return false;
    }

    return [
        'latitude' => (float) $data[0]['lat'],
        'longitude' => (float) $data[0]['lon'],
        'address' => $data[0]['display_name']
    ];
}
