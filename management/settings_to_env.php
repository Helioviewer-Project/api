<?php
/**
 * Prints the .env lines for an existing installation: every setting of the old
 * settings/Config.ini, settings/Private.php and install/settings/settings.cfg
 * whose value differs from the default in src/Config.php. Run it once when a
 * machine moves to .env, and save the output as .env in the repository root.
 *
 *   php management/settings_to_env.php settings/Config.ini settings/Private.php [install/settings/settings.cfg] > .env
 */
if ($argc < 3) {
    fwrite(STDERR, "usage: php management/settings_to_env.php <Config.ini> <Private.php> [settings.cfg]\n");
    exit(1);
}

require_once __DIR__ . '/../src/Config.php';
require_once $argv[2];
$ini      = parse_ini_file($argv[1], false, INI_SCANNER_TYPED);
$defaults = Config::defaults();

// The same string for a value from the ini, from a constant and from the defaults
$norm = function ($value): string {
    if (is_bool($value)) return $value ? 'true' : 'false';
    if (is_array($value)) return implode(',', $value);
    return (string) $value;
};
$quote = fn(string $value): string => preg_match('/[\s#\'"$]/', $value) ? "'" . $value . "'" : $value;
$line  = fn(string $key, string $value) => printf("HV_%s=%s\n", strtoupper($key), $quote($value));

echo "# Written by management/settings_to_env.php from the old settings files: the values\n";
echo "# that differ from the defaults in src/Config.php.\n";
foreach ($defaults as $key => $default) {
    $name = 'HV_' . strtoupper($key);
    if (array_key_exists($key, $ini)) {
        $value = $norm($ini[$key]);
    } elseif ($key === 'terminal_commands' && defined('TERMINAL_COMMANDS')) {
        $value = TERMINAL_COMMANDS;
    } elseif (defined($name)) {
        $value = $norm(constant($name));
    } else {
        continue;
    }
    if ($value !== $norm($default)) {
        $line($key, $value);
    }
}

// The downloader settings that only settings.cfg had
if ($argc > 3) {
    $cfg = parse_ini_file($argv[3], true, INI_SCANNER_RAW);
    $map = [
        ['database_v2', 'dbhost_v2', 'db_host_v2', ''], ['database_v2', 'dbname_v2', 'db_name_v2', ''],
        ['database_v2', 'dbuser_v2', 'db_user_v2', ''], ['database_v2', 'dbpass_v2', 'db_pass_v2', ''],
        ['directories', 'working_dir', 'hvpull_working_dir', '/tmp/hvpull'],
        ['network', 'max_downloads', 'hvpull_max_downloads', '2'],
        ['kakadu', 'kdu_transcode', 'kdu_transcode', 'kdu_transcode'],
        ['notifications', 'server', 'hvpull_email_server', 'localhost'],
        ['notifications', 'from', 'hvpull_email_from', 'Helioviewer <helioviewer@localhost>'],
        ['notifications', 'to', 'hvpull_email_to', 'Admin <root@localhost>'],
    ];
    foreach ($map as [$section, $old, $key, $default]) {
        $value = trim($cfg[$section][$old] ?? $default);
        if ($value !== $default) {
            $line($key, $value);
        }
    }
    $archive = rtrim(trim($cfg['directories']['image_archive'] ?? ''), '/');
    if ($archive !== '' && $archive !== rtrim($ini['jp2_dir'] ?? $defaults['jp2_dir'], '/')) {
        echo "# settings.cfg image_archive was $archive; the downloaders now use HV_JP2_DIR\n";
    }
}
