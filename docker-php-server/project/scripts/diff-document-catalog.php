<?php

$catalog = require __DIR__ . '/../config/document_templates.php';
$catalogKeys = array_keys($catalog);

$viewsRoot = __DIR__ . '/../resources/views';
$printSlugs = [];
foreach (glob($viewsRoot . '/*/print.blade.php') as $path) {
    $printSlugs[] = basename(dirname($path));
}
sort($printSlugs);
sort($catalogKeys);

$missing = array_values(array_diff($printSlugs, $catalogKeys));
$extra = array_values(array_diff($catalogKeys, $printSlugs));

echo 'catalog=' . count($catalogKeys) . ' print_views=' . count($printSlugs) . PHP_EOL;
echo 'missing_from_catalog (' . count($missing) . '):' . PHP_EOL;
foreach ($missing as $m) {
    echo '  ' . $m . PHP_EOL;
}
echo 'in_catalog_not_print_view (' . count($extra) . '):' . PHP_EOL;
foreach ($extra as $e) {
    echo '  ' . $e . PHP_EOL;
}
