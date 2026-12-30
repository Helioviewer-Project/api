<?php
/**
 * Helioviewer Configuration Helper Class Definition
 *
 * Every setting has a default below. A variable named HV_<SETTING> in the
 * environment, or in the .env file at the repository root, overrides it.
 * The class defines one global constant per setting, HV_<SETTING>, which is
 * how the rest of the code reads them.
 *
 * @category Configuration
 * @package  Helioviewer
 * @author   Jeff Stys <jeff.stys@nasa.gov>
 * @author   Keith Hughitt <keith.hughitt@nasa.gov>
 * @license  http://www.mozilla.org/MPL/MPL-1.1.html Mozilla Public License 1.1
 * @link     https://github.com/Helioviewer-Project/
 */

require_once __DIR__ . '/../vendor/autoload.php';

class Config {

    /** The settings after defaults, .env and type fixing. */
    public array $config = [];

    /**
     * Every setting with its default value. The type of the default is the
     * type of the setting: a bool, int or float default makes the value from
     * .env a bool, int or float.
     */
    public static function defaults(): array {
        $repo = dirname(__DIR__);
        return [
            // application
            'app_env'            => 'development',
            'sentry_dsn'         => '',
            'sentry_enabled'     => false,
            'sentry_sample_rate' => 0.1,

            // paths
            'root_dir'  => $repo . '/docroot',
            'cache_dir' => $repo . '/cache',
            'jp2_dir'   => $repo . '/jp2',

            // urls; an empty web_root_url is http://localhost:API_PORT (8081 without the line,
            // what compose publishes), an empty jp2_root_url follows web_root_url
            'web_root_url'   => '',
            'local_test_url' => 'http://nginx',
            'jp2_root_url'   => '',
            'jpip_root_url'  => 'jpip://localhost:8090',
            'client_url'     => 'http://helioviewer.org',
            // CORS: origins allowed, comma separated; a dev app_env allows every origin
            'acao_url' => '',
            'acam'     => 'GET, POST, PUT, PATCH, OPTIONS',

            // database and redis
            'db_host'    => 'database',
            'db_name'    => 'helioviewer',
            'db_user'    => 'helioviewer',
            'db_pass'    => 'helioviewer',
            'redis_host' => 'redis',
            'redis_port' => 6379,
            'db_table_movies'        => 'movies',
            'db_table_screenshots'   => 'screenshots',
            'db_table_client_states' => 'client_states',

            // executables
            'kdu_merge_bin' => '/usr/local/bin/kdu_merge',
            'kdu_expand'    => '/usr/local/bin/kdu_expand',
            'ffmpeg'        => 'ffmpeg',

            // jhelioviewer
            'max_jpx_frames' => 1000,

            // events
            'db_events'                                  => true,
            'import_events_auth'                         => '',
            'events_api_url'                             => 'https://events.helioviewer.org',
            // empty: Helioviewer-API/2.0 (+web_root_url; app_env), which names this installation
            'events_api_user_agent'                      => '',
            'events_api_timeout'                         => 90.0,
            'events_api_events_per_frame_chunksize'      => 150,
            'events_api_events_per_frame_max_chunk_size' => 150,
            'events_api_events_per_frame_max_selections' => 200,
            'events_api_events_per_frame_concurrency'    => 6,
            'events_api_max_in_flight'                   => 16,

            // movies
            'x264_preset'            => 'veryfast',
            'x264_hq_preset'         => 'ultrafast',
            'max_movie_frames'       => 300,
            'max_row_limit'          => 15000,
            'ffmpeg_max_threads'     => 8,
            'movie_queue'            => 'api_movie',
            'movie_piece_queue'      => 'api_movie_piece',
            'movie_piece_min_frames' => 10,
            'movie_pieces_max'       => 8,
            // any random string; the public movie ids are hashed with it
            'movie_id_pass' => '',

            // youtube upload
            'youtube_developer_key'       => '',
            'google_oauth2_client_id'     => '',
            'google_oauth2_client_secret' => '',

            // link shortener
            'bitly_user'           => '',
            'bitly_allowed_domain' => '',
            'bitly_api_key'        => '',
            'shortener_redis_db'   => 10,

            // statistics and rate limit
            'enable_statistics_collection' => true,
            'google_analytics_id'          => '',
            'enforce_rate_limit'           => false,
            'rate_limit_maximum_requests'  => 3000,
            'rate_limit_prefix'            => 'limit',
            'rate_exceeded_prefix'         => 'exceeded',
            'redis_stats_prefix'           => 'stat',

            // misc
            'minimum_date'  => '1990-01-01',
            'news_feed_url' => 'https://helioviewer-project.github.io/feed.xml',
            'contact_email' => 'HelioViewerDevelopment@nasa.onmicrosoft.com',
            'api_logo'      => 'resources/images/about.png',
            'disable_cache' => false,

            // proxy
            'http_proxy'          => '',
            'https_proxy'         => '',
            'http_export'         => '',
            'proxy_host'          => '',
            'proxy_user_password' => '',

            // superset dashboards (docroot/statistics)
            'superset_url'                             => 'http://localhost:8088',
            'superset_sidecar_url'                     => 'http://localhost:8087',
            'superset_coverage_dashboard_id'           => '',
            'superset_movie_stats_dashboard_id'        => '',
            'superset_jhelioviewer_stats_dashboard_id' => '',
            'superset_statistics_dashboard_id'         => '',

            // status page (docroot/status): the downloader watchdog commands,
            // a serialized array of command => name, and the backfill logs
            'terminal_commands' => serialize([]),
            'sdo_weekly_log'     => '/tmp/sdo-backfill.log',
            'sdo_monthly_log'    => '/tmp/sdo-monthly.log',
            'swap_weekly_log'    => '/tmp/rob-backfill.log',
            'swap_monthly_log'   => '/tmp/rob-monthly.log',
            'soho_weekly_log'    => '/tmp/soho-backfill.log',
            'soho_monthly_log'   => '/tmp/soho-monthly.log',
            'stereo_weekly_log'  => '/tmp/stereo-backfill.log',
            'stereo_monthly_log' => '/tmp/stereo-monthly.log',
        ];
    }

    /**
     * Stops everything, web request or command, when the repository has no .env.
     */
    private static function requireEnvFile(string $repo): void {
        if (is_file($repo . '/.env')) {
            return;
        }
        $message = "No .env in $repo: run  cp .env.example .env  and edit it";
        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, $message . "\n");
        } else {
            http_response_code(500);
            header('Content-Type: text/plain');
            echo $message, "\n";
        }
        exit(1);
    }

    /**
     * Reads .env, applies the defaults and defines the HV_* constants.
     */
    public function __construct() {
        $repo = dirname(__DIR__);
        self::requireEnvFile($repo);
        $env = Dotenv\Repository\RepositoryBuilder::createWithDefaultAdapters()->immutable()->make();
        Dotenv\Dotenv::create($env, $repo)->load();

        foreach (self::defaults() as $key => $default) {
            $value = $env->get('HV_' . strtoupper($key));
            $this->config[$key] = $value === null ? $default : self::cast($value, $default);
        }

        if ($this->config['web_root_url'] === '') {
            $this->config['web_root_url'] = 'http://localhost:' . ($env->get('API_PORT') ?: '8081');
        }
        if ($this->config['jp2_root_url'] === '') {
            $this->config['jp2_root_url'] = $this->config['web_root_url'] . '/jp2';
        }
        if ($this->config['events_api_user_agent'] === '') {
            $this->config['events_api_user_agent'] = sprintf('Helioviewer-API/2.0 (+%s; %s)', $this->config['web_root_url'], $this->config['app_env']);
        }

        $this->sendCorsHeaders();

        foreach ($this->config as $key => $value) {
            define('HV_' . strtoupper($key), $value);
        }

        $this->_setAdditionalParams();

        include_once HV_ROOT_DIR.'/../lib/Resque.php';
        Resque::setBackend(HV_REDIS_HOST . ":" . HV_REDIS_PORT);

        if (HV_HTTP_PROXY !== '') {
            putenv('HTTP_PROXY=' . HV_HTTP_PROXY);
            putenv('http_proxy=' . HV_HTTP_PROXY);
        }
        if (HV_HTTPS_PROXY !== '') {
            putenv('HTTPS_PROXY=' . HV_HTTPS_PROXY);
            putenv('https_proxy=' . HV_HTTPS_PROXY);
        }
    }

    /**
     * Gives a value from .env the type of its default.
     */
    private static function cast(string $value, $default) {
        if (is_bool($default)) {
            return $value === 'true' || $value === '1';
        }
        if (is_int($default)) {
            return (int) $value;
        }
        if (is_float($default)) {
            return (float) $value;
        }
        return $value;
    }

    /**
     * In dev environments every origin may call the api; elsewhere only the
     * origins listed in acao_url.
     */
    private function sendCorsHeaders(): void {
        $allowed = array_filter(array_map('trim', explode(',', $this->config['acao_url'])));
        $origin  = $_SERVER['HTTP_ORIGIN'] ?? null;

        if (str_starts_with($this->config['app_env'], 'dev')) {
            header("Access-Control-Allow-Origin: *");
        } elseif ($origin !== null && in_array($origin, $allowed)) {
            header("Access-Control-Allow-Origin: " . $origin);
        } else {
            return;
        }
        header("Access-Control-Allow-Methods: " . $this->config['acam']);
        header("Access-Control-Allow-Headers: Content-Type");
    }

    /**
     * Some useful values can be determined automatically...
     *
     * @return void
     */
    private function _setAdditionalParams() {

        define('HV_LOG_DIR',      dirname(__DIR__) . '/log');
        define('HV_CACHE_URL',    HV_WEB_ROOT_URL . '/cache');

        // 1 au in meters (http://maia.usno.navy.mil/NSFA/IAU2009_consts.html)
        define('HV_CONSTANT_AU',     149597870700);
        // Solar radius in arc-seconds at 1 au
        define('HV_CONSTANT_RSUN',   959.644);
        // Solar radius in meters (sunpy.sun.constants.radius)
        define('HV_CONSTANT_RSUN_M', 695508000.0);

        // Image compression settings
        // See:
        //   http://www.imagemagick.org/script/command-line-options.php#quality

        // Faster, large files
        define('PNG_LOW_COMPRESSION',   10);
        // Slower, small files
        define('PNG_HIGH_COMPRESSION',  50);

        // Good quality, small files, faster
        define('JPG_HIGH_COMPRESSION',  80);
        // Best quality, large files, slower
        define('JPG_LOW_COMPRESSION',  100);

        // ImageMagick 6.6.2-6 API Version Number
        define('IMAGE_MAGICK_662_VERSION_NUM', 1634);

        // Movie queue throttles for speeding up processing during high-demand
        define('MOVIE_QUEUE_THROTTLE_ONE',  20);
        define('MOVIE_QUEUE_THROTTLE_TWO',  50);
        define('MOVIE_QUEUE_MAX_SIZE',     100);
        define('MOVIE_EST_TIME_PER_FRAME', 0.5);
    }
}
?>
