<?php

function haRequest(string $url, string $token, ?array $data = null): array
{
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $token,
        'Content-Type: application/json',
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    if ($data !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [(int)$httpCode, (string)$response];
}

function haGetState(string $url, string $token, string $entityId): ?array
{
    [$httpCode, $response] = haRequest($url . '/api/states/' . $entityId, $token);
    if ($httpCode !== 200) {
        fwrite(STDERR, "Fehler beim Statusabfragen von $entityId ($httpCode): $response\n");
        return null;
    }

    return json_decode($response, true);
}

function haCallService(string $url, string $token, string $domain, string $service, array $data): bool
{
    [$httpCode, $response] = haRequest($url . '/api/services/' . $domain . '/' . $service, $token, $data);
    if ($httpCode !== 200) {
        fwrite(STDERR, "Fehler beim Aufruf $domain.$service ($httpCode): $response\n");
        return false;
    }

    return true;
}
