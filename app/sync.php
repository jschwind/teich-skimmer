<?php

date_default_timezone_set('Europe/Berlin');

require __DIR__ . '/lib/ha.php';

const LOCK_FILE = '/share/skimmer.lock';
const SYNC_INTERVAL_SECONDS = 1;

$haUrl = rtrim((string)getenv('HA_URL'), '/');
$haToken = (string)getenv('HA_TOKEN');
$entityId = (string)getenv('SKIMMER_ENTITY_ID');
$pauseSeconds = 60 * max(1, (int)(getenv('PAUSE_MINUTES') ?: 30));

if ($haUrl === '' || $haToken === '') {
    fwrite(STDERR, "HA_URL oder HA_TOKEN nicht gesetzt\n");
    exit(1);
}

if ($entityId === '') {
    fwrite(STDERR, "SKIMMER_ENTITY_ID nicht gesetzt (z. B. switch.steckdose_skimmer)\n");
    exit(1);
}

echo "Sync-Loop gestartet: $entityId, Pause " . ($pauseSeconds / 60) . " Min, Intervall " . SYNC_INTERVAL_SECONDS . "s\n";

function enforce(): void
{
    global $haUrl, $haToken, $entityId, $pauseSeconds;

    $timestamp = is_file(LOCK_FILE) ? (int)file_get_contents(LOCK_FILE) : 0;

    $state = haGetState($haUrl, $haToken, $entityId);
    if ($state === null) {
        return;
    }

    $isOn = (($state['state'] ?? '') === 'on');
    $pauseActive = ($timestamp > time() - $pauseSeconds);

    if ($pauseActive && $isOn) {
        if (haCallService($haUrl, $haToken, 'homeassistant', 'turn_off', ['entity_id' => $entityId])) {
            echo 'Skimmer ausgeschaltet, Pause bis ' . date('H:i', $timestamp + $pauseSeconds) . " Uhr\n";
        }
    } elseif (!$pauseActive && !$isOn) {
        if (haCallService($haUrl, $haToken, 'homeassistant', 'turn_on', ['entity_id' => $entityId])) {
            echo "Skimmer eingeschaltet\n";
        }
    }
}

while (true) {
    try {
        enforce();
    } catch (Throwable $e) {
        fwrite(STDERR, 'Fehler im Sync-Loop: ' . $e->getMessage() . "\n");
    }

    sleep(SYNC_INTERVAL_SECONDS);
}
