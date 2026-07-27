<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/config.php';

$home_cfg = home_config_load();

$yt_file = 'data/youtube_links.txt';

if (empty($_SESSION['play_notif_token'])) {
    $_SESSION['play_notif_token'] = bin2hex(random_bytes(16));
}
if (empty($_SESSION['chat_csrf_token'])) {
    $_SESSION['chat_csrf_token'] = bin2hex(random_bytes(16));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['play_notif'])) {
    header('Content-Type: text/plain; charset=utf-8');
    $tok = isset($_POST['token']) ? (string) $_POST['token'] : '';
    if ($tok === '' || !hash_equals($_SESSION['play_notif_token'], $tok)) {
        http_response_code(403);
        exit('Forbidden');
    }
    $track = isset($_POST['track']) ? (string) $_POST['track'] : '';
    $track = preg_replace('/[^\p{L}\p{N}._\- ]/u', '', $track) ?? '';
    if (strlen($track) > 200) {
        $track = substr($track, 0, 200);
    }
    if ($track !== '') {
        avisarTelegram('Elevando con: ' . $track, $bot_token, $chat_id);
    }
    exit;
}

$ip_visitante = $_SERVER['HTTP_CF_CONNECTING_IP']
    ?? $_SERVER['HTTP_X_FORWARDED_FOR']
    ?? $_SERVER['REMOTE_ADDR']
    ?? '0.0.0.0';
$ip_visitante = trim(explode(',', (string) $ip_visitante)[0]);

$pres = ritual_presencia_touch($ip_visitante);
$almas = $pres['count'];
if ($pres['is_new']) {
    $geo = ritual_geo_lookup($ip_visitante);
    avisarTelegram(
        "Nueva conciencia en la fogata...\nIP: $ip_visitante\nLugar: $geo",
        $bot_token,
        $chat_id
    );
}

$visitas = ritual_visitas_increment();

if (isset($_POST['send_msg'])) {
    $csrf_ok = isset($_POST['chat_csrf_token'])
        && hash_equals($_SESSION['chat_csrf_token'], (string) $_POST['chat_csrf_token']);
    if (!$csrf_ok) {
        header('Location: index.php#chat-box');
        exit;
    }

    $last = $_SESSION['last_chat_time'] ?? 0;
    if (time() - $last < 15) {
        header('Location: index.php#chat-box');
        exit;
    }

    $nombre = trim((string) ($_POST['chat_name'] ?? ''));
    $texto  = trim((string) ($_POST['chat_msg'] ?? ''));
    $nombre = preg_replace('/[\x00-\x1F\x7F]/', '', $nombre) ?? '';
    $texto  = preg_replace('/[\x00-\x1F\x7F]/', '', $texto) ?? '';
    if ($nombre !== '' && $texto !== '') {
        ritual_chat_append($nombre, $texto);
        $_SESSION['last_chat_time'] = time();
        avisarTelegram("$nombre: $texto", $bot_token, $chat_id);
        header('Location: index.php#chat-box');
        exit;
    }
}

$links = file_exists($yt_file) ? file($yt_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
$admin_url = BASE_URL_ADMIN . '/admin_ritual.php';

$musica_dir = __DIR__ . '/musica/home/';
$canciones  = [];
if (is_dir($musica_dir)) {
    foreach (glob($musica_dir . '*.*') ?: [] as $f) {
        $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
        if (in_array($ext, ['mp3', 'm4a', 'ogg', 'wav'], true)) {
            $canciones[] = 'musica/home/' . basename($f);
        }
    }
}
sort($canciones);

$yt_share_url = $home_cfg['share_yt_url'] !== ''
    ? $home_cfg['share_yt_url']
    : $enlace_youtube_canal;

$chat_rows = ritual_chat_load(50);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($home_cfg['site_title']); ?> — <?php echo htmlspecialchars($home_cfg['site_tagline']); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;1,400&family=Josefin+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/home.css">
</head>
<body>

    <header class="hero">
        <h1><?php echo htmlspecialchars($home_cfg['site_title']); ?></h1>
        <div class="hero-tagline"><?php echo htmlspecialchars($home_cfg['site_tagline']); ?></div>
        <div class="hero-presence">
            <?php echo (int) $almas; ?>
            <?php echo htmlspecialchars($home_cfg['presence_label']); ?>
        </div>
        <div class="hero-share">
            <?php if ($home_cfg['share_ws_url'] !== ''): ?>
                <a href="<?php echo htmlspecialchars($home_cfg['share_ws_url']); ?>" target="_blank" rel="noopener noreferrer">WhatsApp</a>
            <?php endif; ?>
            <?php if ($home_cfg['share_tg_url'] !== ''): ?>
                <a href="<?php echo htmlspecialchars($home_cfg['share_tg_url']); ?>" target="_blank" rel="noopener noreferrer">Telegram</a>
            <?php endif; ?>
            <a href="<?php echo htmlspecialchars($yt_share_url); ?>" target="_blank" rel="noopener noreferrer">YouTube</a>
        </div>
    </header>

    <div class="main-grid">

        <nav class="medicina-nav" aria-label="Medicinas">
            <a href="ayahuasca.php" class="med-link ayu-style">
                <span class="med-title"><?php echo htmlspecialchars($home_cfg['med_ayu_title']); ?></span>
                <span class="med-sub"><?php echo htmlspecialchars($home_cfg['med_ayu_sub']); ?></span>
            </a>
            <a href="rape.php" class="med-link rape-style">
                <span class="med-title"><?php echo htmlspecialchars($home_cfg['med_rape_title']); ?></span>
                <span class="med-sub"><?php echo htmlspecialchars($home_cfg['med_rape_sub']); ?></span>
            </a>
        </nav>

        <section class="section" aria-label="Reproductor">
            <div id="now-playing"><?php echo htmlspecialchars($home_cfg['player_idle']); ?></div>
            <canvas id="visualizer"></canvas>
            <div class="player-shell">
                <audio id="mplayer" controls crossorigin="anonymous"></audio>
            </div>
            <div class="play-actions">
                <button type="button" class="btn" id="btn-sintonia-continua"><?php echo htmlspecialchars($home_cfg['btn_continuous']); ?></button>
                <button type="button" class="btn btn-accent" id="btn-azar-sagrado"><?php echo htmlspecialchars($home_cfg['btn_random']); ?></button>
            </div>
            <ul class="track-list">
                <?php foreach ($canciones as $idx => $can):
                    $base = basename($can);
                    $label = ritual_track_label($base);
                ?>
                    <li id="t-<?php echo $idx; ?>" data-name="<?php echo htmlspecialchars($base, ENT_QUOTES, 'UTF-8'); ?>">
                        <?php echo htmlspecialchars($label); ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <div class="video-grid">
            <?php
            foreach ($links as $id) {
                $vid = htmlspecialchars(trim($id), ENT_QUOTES, 'UTF-8');
                if ($vid === '') {
                    continue;
                }
                echo '<div class="video-item"><a href="https://youtube.com/watch?v=' . $vid . '" target="_blank" rel="noopener">'
                   . '<img src="https://img.youtube.com/vi/' . $vid . '/hqdefault.jpg" loading="lazy" alt="Video"></a></div>';
            }
            $fotos  = glob('fotos/home/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE) ?: [];
            $videos = glob('videos/home/*.{mp4,webm,MP4}', GLOB_BRACE) ?: [];
            foreach (array_merge($fotos, $videos) as $file) {
                $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                $src = htmlspecialchars($file, ENT_QUOTES, 'UTF-8');
                if (in_array($ext, ['mp4', 'webm'], true)) {
                    echo "<div class='video-item'><video src='$src' controls playsinline preload='metadata'></video></div>";
                } else {
                    echo "<div class='video-item'><a href='$src' target='_blank' rel='noopener'><img src='$src' loading='lazy' alt=''></a></div>";
                }
            }
            ?>
        </div>

        <section class="section" id="seccion-chat" aria-label="Fogata">
            <div id="chat-box">
                <?php foreach ($chat_rows as $row): ?>
                    <div class="msg"><b><?php echo htmlspecialchars($row['name']); ?>:</b> <?php echo htmlspecialchars($row['text']); ?></div>
                <?php endforeach; ?>
            </div>
            <form action="index.php" method="post" class="chat-form">
                <input type="hidden" name="chat_csrf_token" value="<?php echo htmlspecialchars($_SESSION['chat_csrf_token']); ?>">
                <input type="text" name="chat_name"
                       placeholder="<?php echo htmlspecialchars($home_cfg['chat_ph_name']); ?>"
                       maxlength="50" required>
                <input type="text" name="chat_msg"
                       placeholder="<?php echo htmlspecialchars($home_cfg['chat_ph_msg']); ?>"
                       maxlength="300" required>
                <button type="submit" name="send_msg" class="btn btn-fill">
                    <?php echo htmlspecialchars($home_cfg['chat_btn']); ?>
                </button>
            </form>
        </section>

        <p class="admin-gate">
            <a href="<?php echo htmlspecialchars($admin_url); ?>" class="admin-gate-link" aria-label="Admin"></a>
        </p>
    </div>

    <footer class="home-footer">
        <div class="footer-visits">
            <span class="footer-visits-num"><?php echo number_format($visitas, 0, ',', '.'); ?></span>
            <span class="footer-visits-lbl">visitas al portal</span>
        </div>
        <span class="footer-copy">&copy; <?php echo date('Y'); ?> — <?php echo htmlspecialchars($home_cfg['site_title']); ?></span>
    </footer>

    <script type="application/json" id="sebaji-lista-json"><?php echo json_encode($canciones, JSON_UNESCAPED_SLASHES); ?></script>
    <script type="application/json" id="sebaji-token-json"><?php echo json_encode($_SESSION['play_notif_token']); ?></script>
    <script src="js/index-player.js" defer></script>
</body>
</html>
