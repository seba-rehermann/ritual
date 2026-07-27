<?php
declare(strict_types=1);

/**
 * Home-page configuration — data/home_config.json vía volumen compartido.
 */

require_once __DIR__ . '/ritual_io.php';

function home_config_path(): string
{
    return ritual_data_dir() . '/home_config.json';
}

function home_config_defaults(): array
{
    return [
        'site_title'       => 'SEBAJI',
        'site_tagline'     => 'El Despertar',
        'share_ws_url'     => '',
        'share_tg_url'     => '',
        'share_yt_url'     => '',
        'player_idle'      => '◈ SELECCIONA UNA OFRENDA ◈',
        'btn_continuous'   => 'Sintonía Continua',
        'btn_random'       => 'Azar Sagrado',
        'chat_ph_name'     => 'Tu nombre',
        'chat_ph_msg'      => 'Comparte tu sentir...',
        'chat_btn'         => 'Elevar Pensamiento',
        'presence_label'   => 'conciencias en sintonía',
        'med_ayu_title'    => 'AYAHUASCA',
        'med_ayu_sub'      => 'La Soga del Alma',
        'med_rape_title'   => 'RAPÉ',
        'med_rape_sub'     => 'El Soplo Sagrado',
    ];
}

function home_config_load(): array
{
    $def  = home_config_defaults();
    $path = home_config_path();
    if (!is_readable($path)) {
        return $def;
    }
    $json = ritual_json_read($path, null);
    if (!is_array($json)) {
        return $def;
    }
    foreach ($def as $k => $v) {
        if (isset($json[$k])) {
            $def[$k] = (string) $json[$k];
        }
    }
    return $def;
}

function home_config_save(array $cfg): void
{
    $clean = [];
    foreach (home_config_defaults() as $k => $v) {
        $clean[$k] = isset($cfg[$k]) ? (string) $cfg[$k] : $v;
    }
    ritual_json_write(home_config_path(), $clean);
}

function home_config_update_from_post(): void
{
    $cfg = home_config_load();
    foreach (array_keys(home_config_defaults()) as $k) {
        $pk = 'hcfg_' . $k;
        if (array_key_exists($pk, $_POST)) {
            $cfg[$k] = (string) $_POST[$pk];
        }
    }
    home_config_save($cfg);
}

function visitas_path(): string
{
    return ritual_visitas_path();
}

function visitas_read(): int
{
    $p = visitas_path();
    return is_readable($p) ? max(0, (int) trim(ritual_file_read_locked($p))) : 0;
}

function visitas_write(int $n): void
{
    ritual_file_write_locked(visitas_path(), (string) max(0, $n));
}
