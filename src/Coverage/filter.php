<?php

xdebug_set_filter(
    XDEBUG_FILTER_CODE_COVERAGE,
    XDEBUG_PATH_EXCLUDE,
    [__DIR__ . DIRECTORY_SEPARATOR . "lines.php", __FILE__]
);