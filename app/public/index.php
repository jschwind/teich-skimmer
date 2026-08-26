<?php
date_default_timezone_set('Europe/Berlin');
$v = '1.1.2';
$appTitle = getenv('APP_TITLE') ?: 'Teich-Skimmer';
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="manifest" href="manifest.json?v=<?php echo $v; ?>" />
    <meta name="theme-color" content="#3A78A2" />
    <title><?php echo htmlspecialchars($appTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="icon" type="image/png" sizes="128x128" href="icon-128.png" />
    <link rel="stylesheet" href="src/style.css?v=<?php echo $v; ?>" />
</head>
<body>
<div class="offline-banner" id="offlineBanner" hidden></div>

<div class="container">

    <div class="status-card" id="statusCard">
        <div class="status-text" id="statusText">Skimmer ist aktiv</div>
        <div class="timestamp" id="timestamp"></div>
    </div>

    <button class="btn btn-danger" id="skimmerBtn" onclick="toggleSkimmer()">
        Skimmer deaktivieren
    </button>

    <div class="loading" id="loading">
        <div class="spinner"></div>
        <span style="margin-left: 10px;">Verarbeite...</span>
    </div>
</div>

<div class="poll-status" id="pollStatus" role="status">Warte auf ersten Durchlauf…</div>

<script src="src/script.js?v=<?php echo $v; ?>"></script>

<script>
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('sw.js?v=<?php echo $v; ?>')
            .catch(() => {});
    }
</script>
</body>
</html>
