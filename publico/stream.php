<?php
/**
 * Vista para directo YouTube: música, visualizador y fogata (chat).
 * URL: /stream.php
 */
require_once __DIR__ . '/config.php';

function home_cfg_defaults(): array
{
    return [
        'site_title'   => 'SEBAJI',
        'site_tagline' => 'El Despertar',
        'player_idle'  => '◈ SELECCIONA UNA OFRENDA ◈',
        'chat_ph_msg'  => 'conciencias en sintonía',
    ];
}

$def = home_cfg_defaults();
$raw = @file_get_contents(__DIR__ . '/data/home_config.json');
$json = $raw ? json_decode($raw, true) : null;
$home_cfg = is_array($json) ? array_merge($def, array_intersect_key($json, $def)) : $def;
$home_cfg = array_map('strval', $home_cfg);

$chat_file = __DIR__ . '/data/mensajes.txt';
$chat_html = '';
if (is_readable($chat_file)) {
    $lineas = file($chat_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    $chat_html = implode("\n", array_slice($lineas, -40));
}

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

$almas = 0;
$presencia_file = __DIR__ . '/data/presencia.txt';
$ahora = time();
if (is_readable($presencia_file)) {
    $ips = json_decode((string) file_get_contents($presencia_file), true);
    if (is_array($ips)) {
        foreach ($ips as $t) {
            if ($ahora - (int) $t < 300) {
                $almas++;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es" data-stream-mode="1">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($home_cfg['site_title']); ?> — Directo</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,400&family=Josefin+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        :root {
            --gold:        #e8c9a0;
            --gold-dim:    #c4a484;
            --amber:       #e8943a;
            --amber-glow:  #ff9f43;
            --copper:      #a07060;
            --forest:      #1b3022;
            --earth:       #4a3728;
            --bg-deep:     #0a0806;
            --bg-mid:      #14100c;
            --panel:       rgba(28, 22, 18, 0.72);
            --panel-edge:  rgba(232, 201, 160, 0.14);
            --text:        #f5ebe0;
            --text-soft:   rgba(245, 235, 224, 0.62);
            --stream-w:    1920;
            --stream-h:    1080;
        }

        *, *::before, *::after { box-sizing: border-box; }

        html, body {
            margin: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            font-family: 'Cormorant Garamond', Georgia, serif;
            background: var(--bg-deep);
            color: var(--text);
        }

        #stream-viewport {
            width: 100vw;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            background: var(--bg-deep);
        }

        #stream-stage {
            width: calc(var(--stream-w) * 1px);
            height: calc(var(--stream-h) * 1px);
            flex-shrink: 0;
            transform-origin: center center;
            position: relative;
            overflow: hidden;
        }

        /* Fondo atmosférico */
        .stream-bg {
            position: absolute;
            inset: 0;
            background:
                radial-gradient(ellipse 90% 60% at 50% -10%, rgba(232, 148, 58, 0.12) 0%, transparent 55%),
                radial-gradient(ellipse 50% 40% at 15% 85%, rgba(27, 48, 34, 0.45) 0%, transparent 50%),
                radial-gradient(ellipse 45% 35% at 88% 75%, rgba(160, 112, 96, 0.25) 0%, transparent 45%),
                linear-gradient(165deg, #0f0c09 0%, var(--bg-deep) 40%, #120e0a 100%);
            z-index: 0;
        }

        .orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(60px);
            opacity: 0.35;
            animation: orbFloat 18s ease-in-out infinite;
            pointer-events: none;
        }
        .orb-a { width: 420px; height: 420px; background: var(--amber); top: -80px; left: 18%; animation-delay: 0s; }
        .orb-b { width: 320px; height: 320px; background: var(--copper); bottom: 10%; right: 8%; animation-delay: -6s; }
        .orb-c { width: 260px; height: 260px; background: #3d5a45; bottom: 25%; left: 5%; animation-delay: -12s; opacity: 0.22; }

        @keyframes orbFloat {
            0%, 100% { transform: translate(0, 0) scale(1); }
            50%      { transform: translate(24px, -18px) scale(1.06); }
        }

        @keyframes glowBreathe {
            0%, 100% { text-shadow: 0 0 20px rgba(232, 201, 160, 0.25); opacity: 0.92; }
            50%      { text-shadow: 0 0 48px rgba(232, 148, 58, 0.55); opacity: 1; color: var(--gold); }
        }

        @keyframes livePulse {
            0%, 100% { box-shadow: 0 0 0 0 rgba(255, 60, 60, 0.5); }
            50%      { box-shadow: 0 0 0 8px rgba(255, 60, 60, 0); }
        }

        .stream-wrap {
            position: relative;
            z-index: 1;
            width: 100%;
            height: 100%;
            display: grid;
            grid-template-rows: auto 1fr auto;
            padding: 36px 48px 28px;
            gap: 20px;
        }

        /* ── Cabecera ── */
        .stream-header {
            display: grid;
            grid-template-columns: 1fr auto 1fr;
            align-items: center;
            gap: 16px;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .live-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-family: 'Josefin Sans', sans-serif;
            font-size: 0.72rem;
            font-weight: 500;
            letter-spacing: 3px;
            text-transform: uppercase;
            color: #fff;
            background: linear-gradient(135deg, #c0392b, #e74c3c);
            padding: 8px 16px;
            border-radius: 999px;
            animation: livePulse 2.2s ease infinite;
        }
        .live-badge::before {
            content: '';
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #fff;
        }

        .presence-pill {
            font-family: 'Josefin Sans', sans-serif;
            font-size: 0.78rem;
            letter-spacing: 2px;
            color: var(--text-soft);
            padding: 8px 14px;
            border-radius: 999px;
            border: 1px solid var(--panel-edge);
            background: rgba(0, 0, 0, 0.25);
        }
        .presence-pill em {
            font-style: normal;
            color: var(--gold);
            font-weight: 500;
        }

        .stream-hero {
            text-align: center;
        }
        .stream-hero h1 {
            margin: 0;
            font-size: 3rem;
            font-weight: 300;
            letter-spacing: 18px;
            margin-right: -18px;
            color: var(--gold-dim);
            animation: glowBreathe 7s ease-in-out infinite;
        }
        .stream-tagline {
            font-family: 'Josefin Sans', sans-serif;
            font-size: 0.82rem;
            letter-spacing: 6px;
            text-transform: uppercase;
            color: var(--text-soft);
            margin-top: 4px;
        }

        .header-right {
            text-align: right;
            font-family: 'Josefin Sans', sans-serif;
            font-size: 0.75rem;
            letter-spacing: 2px;
            color: rgba(232, 201, 160, 0.45);
        }

        /* ── Cuerpo ── */
        .stream-main {
            display: grid;
            grid-template-columns: 1fr 340px;
            gap: 22px;
            min-height: 0;
        }

        .glass {
            background: var(--panel);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid var(--panel-edge);
            border-radius: 24px;
            box-shadow:
                0 24px 64px rgba(0, 0, 0, 0.45),
                inset 0 1px 0 rgba(255, 255, 255, 0.04);
        }

        .panel-title {
            font-family: 'Josefin Sans', sans-serif;
            font-size: 0.68rem;
            font-weight: 500;
            letter-spacing: 4px;
            text-transform: uppercase;
            color: var(--gold-dim);
            margin: 0 0 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .panel-title::after {
            content: '';
            flex: 1;
            height: 1px;
            background: linear-gradient(90deg, var(--panel-edge), transparent);
        }

        /* Reproductor */
        .player-panel {
            padding: 28px 32px;
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        #now-playing {
            text-align: center;
            color: var(--gold);
            font-size: 1.55rem;
            font-weight: 400;
            font-style: italic;
            min-height: 2rem;
            margin-bottom: 16px;
            letter-spacing: 1px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .viz-wrap {
            flex: 1;
            min-height: 140px;
            border-radius: 18px;
            overflow: hidden;
            border: 1px solid rgba(232, 148, 58, 0.12);
            background: linear-gradient(180deg, rgba(0,0,0,0.35) 0%, rgba(20,16,12,0.5) 100%);
            padding: 4px;
        }

        #visualizer {
            width: 100%;
            height: 100%;
            min-height: 140px;
            display: block;
            border-radius: 14px;
        }

        audio { display: none; }

        /* Chat fogata */
        .chat-panel {
            padding: 20px 18px;
            display: flex;
            flex-direction: column;
            min-height: 0;
            border-color: rgba(160, 112, 96, 0.22);
        }

        #chat-box {
            flex: 1;
            overflow-y: auto;
            overflow-x: hidden;
            font-size: 0.98rem;
            line-height: 1.45;
            padding-right: 6px;
            scroll-behavior: smooth;
            mask-image: linear-gradient(to bottom, transparent 0, black 24px, black 92%, transparent 100%);
        }

        #chat-box::-webkit-scrollbar { width: 4px; }
        #chat-box::-webkit-scrollbar-thumb {
            background: rgba(196, 164, 132, 0.25);
            border-radius: 4px;
        }

        #chat-box .msg {
            margin-bottom: 10px;
            padding: 10px 12px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.03);
            border-left: 2px solid rgba(232, 148, 58, 0.45);
        }

        #chat-box .msg b {
            font-family: 'Josefin Sans', sans-serif;
            font-weight: 500;
            font-size: 0.72rem;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: var(--amber);
            display: block;
            margin-bottom: 4px;
        }

        .chat-empty {
            color: var(--text-soft);
            font-style: italic;
            text-align: center;
            padding: 24px 12px;
            margin: 0;
        }

        .chat-hint {
            font-family: 'Josefin Sans', sans-serif;
            font-size: 0.62rem;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: rgba(196, 164, 132, 0.35);
            text-align: center;
            margin-top: 10px;
        }

        /* Pie */
        .stream-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 4px;
            font-family: 'Josefin Sans', sans-serif;
            font-size: 0.72rem;
            letter-spacing: 3px;
            text-transform: uppercase;
            color: rgba(196, 164, 132, 0.38);
        }

        .stream-url {
            color: rgba(232, 148, 58, 0.7);
            text-decoration: none;
        }

        .footer-ornament {
            color: var(--copper);
            opacity: 0.5;
            letter-spacing: 8px;
        }
    </style>
</head>
<body>
    <div id="stream-viewport">
        <div id="stream-stage">
            <div class="stream-bg" aria-hidden="true">
                <div class="orb orb-a"></div>
                <div class="orb orb-b"></div>
                <div class="orb orb-c"></div>
            </div>

            <div class="stream-wrap">
                <header class="stream-header">
                    <div class="header-left">
                        <span class="live-badge">En vivo</span>
                        <span class="presence-pill">✨ <em id="stream-almas"><?php echo (int) $almas; ?></em> <?php echo htmlspecialchars($home_cfg['chat_ph_msg']); ?></span>
                    </div>
                    <div class="stream-hero">
                        <h1><?php echo htmlspecialchars($home_cfg['site_title']); ?></h1>
                        <div class="stream-tagline"><?php echo htmlspecialchars($home_cfg['site_tagline']); ?></div>
                    </div>
                    <div class="header-right">Ritual · Música sagrada</div>
                </header>

                <main class="stream-main">
                    <section class="player-panel glass">
                        <h2 class="panel-title">Ofrenda sonora</h2>
                        <div id="now-playing"><?php echo htmlspecialchars($home_cfg['player_idle']); ?></div>
                        <div class="viz-wrap">
                            <canvas id="visualizer" width="900" height="160"></canvas>
                        </div>
                        <audio id="mplayer" controls crossorigin="anonymous"></audio>
                    </section>

                    <aside class="chat-panel glass">
                        <h2 class="panel-title">Fogata</h2>
                        <div id="chat-box">
                            <?php
                            if ($chat_html !== '') {
                                echo $chat_html;
                            } else {
                                echo '<p class="chat-empty">La fogata aguarda la primera voz…</p>';
                            }
                            ?>
                        </div>
                        <p class="chat-hint">Escribe en <?php echo htmlspecialchars(parse_url(BASE_URL_PUBLIC, PHP_URL_HOST) ?: 'ritual.sebaji.org'); ?></p>
                    </aside>
                </main>

                <footer class="stream-footer">
                    <span class="footer-ornament">✧ ◈ ✧</span>
                    <a class="stream-url" href="<?php echo htmlspecialchars(BASE_URL_PUBLIC); ?>"><?php echo htmlspecialchars(BASE_URL_PUBLIC); ?></a>
                    <span class="footer-ornament">✧ ◈ ✧</span>
                </footer>
            </div>
        </div>
    </div>

    <script type="application/json" id="sebaji-lista-json"><?php echo json_encode($canciones, JSON_UNESCAPED_SLASHES); ?></script>
    <script type="application/json" id="sebaji-token-json">""</script>
    <script src="js/index-player.js" defer></script>
    <script src="js/stream-ui.js" defer></script>
</body>
</html>
