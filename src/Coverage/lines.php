<?php

$options = getopt("", ["code:", "ignore:"]);
$code = explode(',', $options["code"]);

$ignore = isset($options["ignore"]) ?
    explode(',', $options["ignore"]) :
    [];

$prefixes = require dirname(__DIR__, 2) . "/state/prefixes.php";
$root = dirname(__FILE__,

    // extract from own relative path
    substr_count($prefixes["Valvoid\\Reflex"], '/') + 2);

spl_autoload_register(function (string $loadable) use ($root, $prefixes)
{
    foreach ($prefixes as $prefix => $path)
        if (str_starts_with($loadable, $prefix)) {
            $suffix = substr($loadable, strlen($prefix));
            $suffix = str_replace('\\', '/', $suffix);
            $file = "$root$path$suffix.php";

            if (file_exists($file)) {
                require $file;
                return;
            }
        }

    exit(1);
});

xdebug_start_code_coverage(XDEBUG_CC_UNUSED|
    XDEBUG_CC_DEAD_CODE);

foreach ($code as $file)
    if (is_dir($file))
        loop($file, $ignore);

    // may just file
    else load($file, $ignore);

$coverage = [];

foreach (xdebug_get_code_coverage() as $file => $lines)
    foreach ($lines as $line => $indicator)

        // drop used while require and
        // dead code
        if ($indicator === -1)
            $coverage[$file][$line] = $indicator;

$coverage = json_encode($coverage);

if ($coverage === false)
    exit(1);

xdebug_stop_code_coverage();

echo $coverage;

function loop(string $dir, array $ignore): void
{
    $filenames = scandir($dir,

        // config has own order
        SCANDIR_SORT_NONE);

    if ($filenames === false)
        exit(1);

    foreach ($filenames as $filename)
        if ($filename != "." && $filename != "..") {
            $file = "$dir/$filename";

            if (is_dir($file))
                loop($file, $ignore);

            else load($file, $ignore);
        }
}

function load(string $file, array $ignore): void
{
    if (!str_ends_with($file, ".php"))
        return;

    foreach ($ignore as $value)
        if (str_starts_with($file, $value))
            return;

    require_once $file;
}