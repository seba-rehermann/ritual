<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/config.php';

/* ── LOGIN ───────────────────────────────────────────────────────── */
if (isset($_POST['login'])) {
    admin_require_csrf();
    if (admin_password_ok((string) ($_POST['pass'] ?? ''))) {
        session_regenerate_id(true);
        $_SESSION['admin_logged'] = true;
        header('Location: admin_ritual.php');
        exit;
    }
    $error_login = 'Contraseña incorrecta';
}

if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: admin_ritual.php');
    exit;
}

if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true): ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ritual Admin</title>
    <link rel="stylesheet" href="admin-style.css">
</head>
<body>
<div class="login-wrap">
    <div class="login-card">
        <div class="login-logo">
            <div class="login-logo-dot"></div>
            RITUAL ADMIN
            <div class="login-logo-dot"></div>
        </div>
        <h2>Acceso al Panel</h2>
        <?php if (isset($error_login)): ?>
            <div class="login-error"><?php echo htmlspecialchars($error_login); ?></div>
        <?php endif; ?>
        <form method="post">
            <?php echo admin_csrf_field(); ?>
            <div class="form-group">
                <label for="pass">Contraseña</label>
                <input type="password" id="pass" name="pass" placeholder="••••••••" required autofocus>
            </div>
            <button type="submit" name="login" class="btn btn-primary" style="margin-top:10px;">
                Entrar
            </button>
        </form>
    </div>
</div>
</body>
</html>
<?php exit; endif; ?>

<?php
$yt_file = 'data/youtube_links.txt';
$res     = null;
$upload_error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_require_csrf();
}

if (isset($_POST['submit_any'])) {
    $hadFile = isset($_FILES['fileToUpload']) && (int) $_FILES['fileToUpload']['error'] !== UPLOAD_ERR_NO_FILE;
    if ($hadFile) {
        $up = ritual_process_upload($_FILES['fileToUpload']);
        if (!$up['ok']) {
            $upload_error = $up['error'];
        } else {
            $res = 'Archivo subido con éxito';
        }
    }
    if (!empty($_POST['yt_url'])) {
        $url = trim((string) $_POST['yt_url']);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $vars);
        $v_id = $vars['v'] ?? substr((string) parse_url($url, PHP_URL_PATH), 1);
        $v_id = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) $v_id);
        if ($v_id !== '') {
            file_put_contents($yt_file, $v_id . PHP_EOL, FILE_APPEND | LOCK_EX);
            $res = ($res ? $res . ' y ' : '') . 'Video de YouTube añadido';
        }
    }
}

if (isset($_POST['delete_yt'])) {
    $del_id = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) ($_POST['del_id'] ?? ''));
    if ($del_id !== '' && file_exists($yt_file)) {
        $lines = file($yt_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        $lines = array_values(array_filter($lines, static fn($l) => trim($l) !== $del_id));
        file_put_contents($yt_file, $lines ? implode(PHP_EOL, $lines) . PHP_EOL : '', LOCK_EX);
        $res = 'Video eliminado de la lista';
    }
}

if (isset($_POST['save_home_config'])) {
    home_config_update_from_post();
    $res = 'Configuración del portal guardada.';
}

if (isset($_POST['save_visitas'])) {
    visitas_write((int) ($_POST['visitas_new'] ?? 0));
    $res = 'Contador de visitas actualizado.';
}

if (isset($_POST['delete_media'])) {
    $del = ritual_delete_home_media((string) ($_POST['media_kind'] ?? ''), (string) ($_POST['media_name'] ?? ''));
    $res = $del['ok'] ? 'Archivo eliminado.' : null;
    $upload_error = $del['ok'] ? null : ($del['error'] ?? 'Error al eliminar');
}

if (isset($_POST['rename_media'])) {
    $ren = ritual_rename_home_media(
        (string) ($_POST['media_kind'] ?? ''),
        (string) ($_POST['media_name'] ?? ''),
        (string) ($_POST['media_new'] ?? '')
    );
    $res = $ren['ok'] ? 'Archivo renombrado.' : null;
    $upload_error = $ren['ok'] ? null : ($ren['error'] ?? 'Error al renombrar');
}

if (isset($_POST['chat_clear'])) {
    ritual_chat_clear();
    $res = 'Fogata vaciada.';
}

if (isset($_POST['chat_delete']) && isset($_POST['chat_idx'])) {
    if (ritual_chat_delete_at((int) $_POST['chat_idx'])) {
        $res = 'Mensaje eliminado.';
    } else {
        $upload_error = 'No se pudo eliminar el mensaje.';
    }
}

$yt_ids    = file_exists($yt_file) ? file($yt_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
$songs     = glob('musica/home/*.{mp3,m4a,ogg,wav}', GLOB_BRACE) ?: [];
$fotos     = glob('fotos/home/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE) ?: [];
$vids_loc  = glob('videos/home/*.{mp4,webm}', GLOB_BRACE) ?: [];
$n_songs   = count($songs);
$n_fotos   = count($fotos);
$n_videos  = count($yt_ids);
$n_visitas = visitas_read();
$home_cfg  = home_config_load();
$chat_all = ritual_chat_load(500);
$chat_start = max(0, count($chat_all) - 80);
$pub_url   = BASE_URL_PUBLIC;
$csrf      = admin_csrf_field();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Ritual</title>
    <link rel="stylesheet" href="admin-style.css">
    <style>
        .media-table { width:100%; border-collapse:collapse; font-size:0.82em; }
        .media-table th, .media-table td { text-align:left; padding:8px 6px; border-bottom:1px solid var(--border, #333); vertical-align:middle; }
        .media-table input[type=text] { width:100%; max-width:220px; }
        .media-actions { display:flex; gap:6px; flex-wrap:wrap; }
        .chat-mod-list { max-height:280px; overflow:auto; font-size:0.85em; }
        .chat-mod-item { display:flex; gap:10px; align-items:flex-start; padding:8px 0; border-bottom:1px solid rgba(255,255,255,0.06); }
        .chat-mod-item form { margin:0; }
    </style>
</head>
<body>

<header class="topbar">
    <div class="topbar-brand">
        <div class="dot"></div>
        RITUAL ADMIN
    </div>
    <div class="topbar-right">
        <a href="<?php echo htmlspecialchars($pub_url); ?>" target="_blank" class="btn-pub">Ver sitio público</a>
        <a href="?logout=1" class="btn-logout">Salir</a>
    </div>
</header>

<main class="dashboard">

    <?php if ($res): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($res); ?></div>
    <?php endif; ?>
    <?php if ($upload_error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($upload_error); ?></div>
    <?php endif; ?>

    <div class="stats-strip">
        <div class="stat-card">
            <div class="stat-label">Canciones</div>
            <div class="stat-value"><?php echo $n_songs; ?></div>
            <div class="stat-sub">en musica/home</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Fotos</div>
            <div class="stat-value"><?php echo $n_fotos; ?></div>
            <div class="stat-sub">en fotos/home</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Videos YT</div>
            <div class="stat-value"><?php echo $n_videos; ?></div>
            <div class="stat-sub">en la lista</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Medicinas</div>
            <div class="stat-value">2</div>
            <div class="stat-sub">rapé · ayahuasca</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Visitas</div>
            <div class="stat-value"><?php echo number_format($n_visitas, 0, ',', '.'); ?></div>
            <div class="stat-sub">total al portal</div>
        </div>
    </div>

    <div class="section-title">Gestión de contenido</div>
    <div class="grid-2">
        <div class="card">
            <div class="card-title">Subir multimedia</div>
            <form action="" method="post" enctype="multipart/form-data">
                <?php echo $csrf; ?>
                <div class="form-group">
                    <label>Archivo (foto, audio o video)</label>
                    <div class="file-drop" id="fileDrop">
                        <input type="file" name="fileToUpload" id="fileInput">
                        <span class="file-drop-text">Arrastrá o hacé click para seleccionar</span>
                        <div class="file-drop-name" id="fileName"></div>
                    </div>
                </div>
                <div class="form-group">
                    <label>O pegá un link de YouTube</label>
                    <input type="url" name="yt_url" placeholder="https://www.youtube.com/watch?v=...">
                </div>
                <button type="submit" name="submit_any" class="btn btn-primary">Subir al portal</button>
            </form>
        </div>

        <div class="card">
            <div class="card-title">Editar páginas</div>
            <p style="font-size:0.83em; color:var(--text-dim); margin: 0 0 16px;">
                Textos de introducción, CTA y galerías de cada medicina.
            </p>
            <a href="editar_medicina.php?slug=ayahuasca" class="btn btn-ayu">Editar Ayahuasca</a>
            <a href="editar_medicina.php?slug=rape" class="btn btn-rape">Editar Rapé</a>
        </div>
    </div>

    <div class="section-title">Biblioteca media (home)</div>
    <div class="card">
        <div class="card-title">Canciones</div>
        <?php if (!$songs): ?>
            <p style="color:var(--text-dim);font-size:0.85em;">Sin canciones.</p>
        <?php else: ?>
        <table class="media-table">
            <thead><tr><th>Archivo</th><th>Renombrar</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($songs as $f):
                $bn = basename($f);
                $label = ritual_track_label($bn);
            ?>
                <tr>
                    <td title="<?php echo htmlspecialchars($bn); ?>"><?php echo htmlspecialchars($label); ?></td>
                    <td>
                        <form method="post" class="media-actions">
                            <?php echo $csrf; ?>
                            <input type="hidden" name="media_kind" value="musica">
                            <input type="hidden" name="media_name" value="<?php echo htmlspecialchars($bn); ?>">
                            <input type="text" name="media_new" value="<?php echo htmlspecialchars($label); ?>" maxlength="120">
                            <button type="submit" name="rename_media" class="btn" style="width:auto;padding:6px 10px;">OK</button>
                        </form>
                    </td>
                    <td>
                        <form method="post" onsubmit="return confirm('¿Eliminar esta canción?')">
                            <?php echo $csrf; ?>
                            <input type="hidden" name="media_kind" value="musica">
                            <input type="hidden" name="media_name" value="<?php echo htmlspecialchars($bn); ?>">
                            <button type="submit" name="delete_media" class="btn" style="width:auto;padding:6px 10px;background:#5c2a2a;">Quitar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>

        <div class="card-title" style="margin-top:24px;">Fotos / videos locales</div>
        <table class="media-table">
            <tbody>
            <?php foreach (array_merge($fotos, $vids_loc) as $f):
                $bn = basename($f);
                $kind = in_array(strtolower(pathinfo($bn, PATHINFO_EXTENSION)), ['mp4','webm'], true) ? 'videos' : 'fotos';
            ?>
                <tr>
                    <td><?php echo htmlspecialchars($bn); ?></td>
                    <td>
                        <form method="post" onsubmit="return confirm('¿Eliminar?')">
                            <?php echo $csrf; ?>
                            <input type="hidden" name="media_kind" value="<?php echo $kind; ?>">
                            <input type="hidden" name="media_name" value="<?php echo htmlspecialchars($bn); ?>">
                            <button type="submit" name="delete_media" class="btn" style="width:auto;padding:6px 10px;background:#5c2a2a;">Quitar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$fotos && !$vids_loc): ?>
                <tr><td colspan="2" style="color:var(--text-dim);">Sin fotos ni videos locales.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="section-title">Fogata (chat)</div>
    <div class="card">
        <div class="card-title">Últimos mensajes</div>
        <div class="chat-mod-list">
            <?php if (!$chat_all): ?>
                <p style="color:var(--text-dim);font-size:0.85em;">Sin mensajes.</p>
            <?php else: ?>
                <?php for ($i = $chat_start; $i < count($chat_all); $i++):
                    $row = $chat_all[$i];
                ?>
                    <div class="chat-mod-item">
                        <div style="flex:1;">
                            <strong><?php echo htmlspecialchars($row['name']); ?>:</strong>
                            <?php echo htmlspecialchars($row['text']); ?>
                        </div>
                        <form method="post" onsubmit="return confirm('¿Borrar mensaje?')">
                            <?php echo $csrf; ?>
                            <input type="hidden" name="chat_idx" value="<?php echo (int) $i; ?>">
                            <button type="submit" name="chat_delete" class="btn" style="width:auto;padding:4px 8px;background:#5c2a2a;">X</button>
                        </form>
                    </div>
                <?php endfor; ?>
            <?php endif; ?>
        </div>
        <form method="post" style="margin-top:12px;" onsubmit="return confirm('¿Vaciar toda la fogata?')">
            <?php echo $csrf; ?>
            <button type="submit" name="chat_clear" class="btn" style="background:#5c2a2a;">Vaciar fogata</button>
        </form>
    </div>

    <div class="section-title">Home — Portal público</div>
    <div class="grid-2">
        <div class="card">
            <div class="card-title">Textos e identidad</div>
            <form method="post">
                <?php echo $csrf; ?>
                <input type="hidden" name="save_home_config" value="1">
                <div class="form-sub-title">Identidad</div>
                <div class="form-group">
                    <label>Título principal</label>
                    <input type="text" name="hcfg_site_title" value="<?php echo htmlspecialchars($home_cfg['site_title']); ?>" maxlength="80">
                </div>
                <div class="form-group">
                    <label>Tagline</label>
                    <input type="text" name="hcfg_site_tagline" value="<?php echo htmlspecialchars($home_cfg['site_tagline']); ?>" maxlength="80">
                </div>
                <div class="form-group">
                    <label>Texto de presencia (junto al contador)</label>
                    <input type="text" name="hcfg_presence_label" value="<?php echo htmlspecialchars($home_cfg['presence_label']); ?>" maxlength="80">
                </div>
                <div class="form-sub-title">Reproductor</div>
                <div class="form-group">
                    <label>Texto en espera</label>
                    <input type="text" name="hcfg_player_idle" value="<?php echo htmlspecialchars($home_cfg['player_idle']); ?>" maxlength="100">
                </div>
                <div class="form-group">
                    <label>Botón continuo</label>
                    <input type="text" name="hcfg_btn_continuous" value="<?php echo htmlspecialchars($home_cfg['btn_continuous']); ?>" maxlength="60">
                </div>
                <div class="form-group">
                    <label>Botón azar</label>
                    <input type="text" name="hcfg_btn_random" value="<?php echo htmlspecialchars($home_cfg['btn_random']); ?>" maxlength="60">
                </div>
                <div class="form-sub-title">Chat</div>
                <div class="form-group">
                    <label>Placeholder nombre</label>
                    <input type="text" name="hcfg_chat_ph_name" value="<?php echo htmlspecialchars($home_cfg['chat_ph_name']); ?>" maxlength="60">
                </div>
                <div class="form-group">
                    <label>Placeholder mensaje</label>
                    <input type="text" name="hcfg_chat_ph_msg" value="<?php echo htmlspecialchars($home_cfg['chat_ph_msg']); ?>" maxlength="100">
                </div>
                <div class="form-group">
                    <label>Botón enviar</label>
                    <input type="text" name="hcfg_chat_btn" value="<?php echo htmlspecialchars($home_cfg['chat_btn']); ?>" maxlength="60">
                </div>
                <div class="form-sub-title">Medicinas</div>
                <div class="form-group">
                    <label>Ayahuasca — título</label>
                    <input type="text" name="hcfg_med_ayu_title" value="<?php echo htmlspecialchars($home_cfg['med_ayu_title']); ?>" maxlength="60">
                </div>
                <div class="form-group">
                    <label>Ayahuasca — subtítulo</label>
                    <input type="text" name="hcfg_med_ayu_sub" value="<?php echo htmlspecialchars($home_cfg['med_ayu_sub']); ?>" maxlength="100">
                </div>
                <div class="form-group">
                    <label>Rapé — título</label>
                    <input type="text" name="hcfg_med_rape_title" value="<?php echo htmlspecialchars($home_cfg['med_rape_title']); ?>" maxlength="60">
                </div>
                <div class="form-group">
                    <label>Rapé — subtítulo</label>
                    <input type="text" name="hcfg_med_rape_sub" value="<?php echo htmlspecialchars($home_cfg['med_rape_sub']); ?>" maxlength="100">
                </div>
                <button type="submit" class="btn btn-primary" style="margin-top:10px;">Guardar textos</button>
            </form>
        </div>

        <div class="card">
            <div class="card-title">Redes Sociales</div>
            <form method="post">
                <?php echo $csrf; ?>
                <input type="hidden" name="save_home_config" value="1">
                <div class="form-group">
                    <label>WhatsApp</label>
                    <input type="url" name="hcfg_share_ws_url" value="<?php echo htmlspecialchars($home_cfg['share_ws_url']); ?>" placeholder="https://wa.me/549...">
                </div>
                <div class="form-group">
                    <label>Telegram</label>
                    <input type="url" name="hcfg_share_tg_url" value="<?php echo htmlspecialchars($home_cfg['share_tg_url']); ?>" placeholder="https://t.me/...">
                </div>
                <div class="form-group">
                    <label>YouTube</label>
                    <input type="url" name="hcfg_share_yt_url" value="<?php echo htmlspecialchars($home_cfg['share_yt_url']); ?>" placeholder="https://youtube.com/@sebaji">
                </div>
                <button type="submit" class="btn btn-primary" style="margin-top:10px;">Guardar links</button>
            </form>
            <hr class="divider">
            <div class="card-title">Contador de visitas</div>
            <div class="visits-display">
                <span class="visits-count"><?php echo number_format($n_visitas, 0, ',', '.'); ?></span>
                <span class="visits-label">visitas registradas</span>
            </div>
            <form method="post">
                <?php echo $csrf; ?>
                <input type="hidden" name="save_visitas" value="1">
                <div class="form-group">
                    <label>Ajustar manualmente</label>
                    <input type="number" name="visitas_new" value="<?php echo $n_visitas; ?>" min="0" step="1">
                </div>
                <button type="submit" class="btn" style="background:var(--amber); color:#0a0a0a; width:100%; margin-top:6px; font-weight:700;">
                    Actualizar contador
                </button>
            </form>
        </div>
    </div>

    <div class="section-title">Biblioteca de YouTube</div>
    <div class="card">
        <div class="card-title">Videos en la lista pública</div>
        <div class="yt-search-wrap">
            <input type="text" class="yt-search" id="ytSearch" placeholder="Buscar por ID de video...">
        </div>
        <div class="yt-counter">
            Mostrando <span id="ytVisible"><?php echo count($yt_ids); ?></span>
            de <?php echo count($yt_ids); ?> videos
        </div>
        <div class="yt-grid" id="ytGrid">
            <?php if (empty($yt_ids)): ?>
                <div class="yt-empty">No hay videos en la lista aún.</div>
            <?php else: ?>
                <?php foreach ($yt_ids as $vid):
                    $vid = trim($vid);
                    if ($vid === '') continue;
                    $safe = htmlspecialchars($vid, ENT_QUOTES, 'UTF-8');
                ?>
                <div class="yt-item" data-id="<?php echo $safe; ?>">
                    <img src="https://img.youtube.com/vi/<?php echo $safe; ?>/mqdefault.jpg" loading="lazy" alt="<?php echo $safe; ?>">
                    <div class="yt-item-overlay">
                        <div class="yt-item-id"><?php echo $safe; ?></div>
                        <div class="yt-item-actions">
                            <a href="https://youtube.com/watch?v=<?php echo $safe; ?>" target="_blank" rel="noopener">Ver</a>
                            <form method="post" style="flex:1; display:contents;" onsubmit="return confirm('¿Eliminar este video?')">
                                <?php echo $csrf; ?>
                                <input type="hidden" name="del_id" value="<?php echo $safe; ?>">
                                <button type="submit" name="delete_yt" class="del-btn" style="flex:1; text-align:center; font-size:0.7em; padding:4px 6px; border-radius:5px; background:rgba(0,0,0,0.6); color:var(--red); border:none; cursor:pointer; font-family:inherit;">
                                    Quitar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

</main>

<script>
(function () {
    var drop  = document.getElementById('fileDrop');
    var input = document.getElementById('fileInput');
    var name  = document.getElementById('fileName');
    if (!drop || !input) return;
    input.addEventListener('change', function () {
        name.textContent = input.files[0] ? input.files[0].name : '';
    });
    drop.addEventListener('dragover', function (e) { e.preventDefault(); drop.classList.add('drag-over'); });
    drop.addEventListener('dragleave', function () { drop.classList.remove('drag-over'); });
    drop.addEventListener('drop', function (e) {
        e.preventDefault();
        drop.classList.remove('drag-over');
        if (e.dataTransfer.files.length) {
            input.files = e.dataTransfer.files;
            name.textContent = e.dataTransfer.files[0].name;
        }
    });
})();
(function () {
    var searchInput = document.getElementById('ytSearch');
    var grid = document.getElementById('ytGrid');
    var counter = document.getElementById('ytVisible');
    if (!searchInput || !grid || !counter) return;
    searchInput.addEventListener('input', function () {
        var q = searchInput.value.trim().toLowerCase();
        var shown = 0;
        grid.querySelectorAll('.yt-item').forEach(function (item) {
            var id = (item.getAttribute('data-id') || '').toLowerCase();
            var match = q === '' || id.indexOf(q) !== -1;
            item.style.display = match ? '' : 'none';
            if (match) shown++;
        });
        counter.textContent = shown;
    });
})();
</script>
</body>
</html>
