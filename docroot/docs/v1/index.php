<?php
    require_once dirname(realpath(__FILE__)).'/../../../src/Config.php';
    $config = new Config();

    require_once HV_ROOT_DIR.'/docs/index.php';

    output_html($api_version);
?>