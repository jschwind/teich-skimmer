<?php

date_default_timezone_set('Europe/Berlin');

const LOCK_FILE = '/share/skimmer.lock';

$pauseSeconds = 60 * max(1, (int)(getenv('PAUSE_MINUTES') ?: 30));

try {
    $input = [];
    if (isset($_POST['action'])) {
        $input['action'] = $_POST['action'];
    } else {
        $input['action'] = '';
    }

    switch ($input['action']) {
        case 'toggle':
            break;
        default:
            $input['action'] = 'status';
            break;
    }

    if ($input['action'] === 'toggle') {
        $timestamp = 0;
        $input['active'] = 1;

        if (file_exists(LOCK_FILE)) {
            $timestamp = (int)file_get_contents(LOCK_FILE);
            if ($timestamp >= time() - $pauseSeconds) {
                $input['active'] = 0;
            }
        }

        $newState = !$input['active'];
        $action = $newState ? 'aktiviert' : 'deaktiviert';

        if ($newState) {
            if (file_exists(LOCK_FILE)) {
                file_put_contents(LOCK_FILE, time() - $pauseSeconds - 1);
            }
        } else {
            file_put_contents(LOCK_FILE, time());
        }

        $statusstring = '';
        if (is_file(LOCK_FILE)) {
            $timestamp = (int)file_get_contents(LOCK_FILE);
            if ($timestamp >= time() - $pauseSeconds) {
                $statusstring = 'Bis ' . date('H:i', $timestamp + $pauseSeconds) . ' Uhr';
            } else {
                $timestamp = 0;
            }
        }

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'timestamp' => $timestamp,
            'statusstring' => $statusstring,
            'active' => $newState,
            'message' => "Skimmer $action",
        ]);
    }

    if ($input['action'] === 'status') {
        // Telemetrie vom Client entgegennehmen und speichern (Hochladen)
        if (isset($_POST['client_time'])) {
            $heartbeat = [
                'client_time' => $_POST['client_time'],
                'visibility' => $_POST['visibility'] ?? '',
                'screen' => $_POST['screen'] ?? '',
                'timezone' => $_POST['timezone'] ?? '',
                'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
                'server_time' => date('c'),
            ];
            @file_put_contents('/share/heartbeat.json', json_encode($heartbeat, JSON_PRETTY_PRINT));
        }

        $active = true;
        $timestamp = 0;
        $statusstring = '';
        if (file_exists(LOCK_FILE)) {
            $timestamp = (int)file_get_contents(LOCK_FILE);
            if ($timestamp < time() - $pauseSeconds) {
                $active = true;
                $timestamp = 0;
            } else {
                $active = false;
                $statusstring = 'Bis ' . date('H:i', $timestamp + $pauseSeconds) . ' Uhr';
            }
        }

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'active' => $active,
            'timestamp' => $timestamp,
            'statusstring' => $statusstring,
        ]);
    }
} catch (Exception $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ]);
}

?>
