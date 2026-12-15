<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__);
$catalog = require $projectRoot.'/config/document_templates.php';
$catalogKeys = array_fill_keys(array_keys($catalog), true);

$keyFromPrintRouteName = static function (string $routeName): ?string {
    if (! str_contains($routeName, '.print')) {
        return null;
    }
    $segments = explode('.', $routeName);
    $last = array_pop($segments);
    if ($last === 'print') {
        return $segments !== [] ? implode('-', $segments) : null;
    }
    if (str_starts_with($last, 'print-')) {
        $suffix = substr($last, 6);
        if ($suffix === '' || $segments === []) {
            return null;
        }

        return implode('-', $segments).'-'.$suffix;
    }

    return null;
};

$fromViews = [];
$viewsRoot = $projectRoot.'/resources/views';
foreach (glob($viewsRoot.'/*/print*.blade.php') ?: [] as $printViewPath) {
    $module = basename(dirname($printViewPath));
    $file = basename($printViewPath, '.blade.php');
    if ($file === 'print') {
        $key = $module;
    } elseif (str_starts_with($file, 'print-')) {
        $key = $module.'-'.substr($file, 6);
    } else {
        continue;
    }
    $fromViews[$key] = str_replace($viewsRoot.'/', '', $printViewPath);
}

$fromRoutes = [];
$routesPath = $projectRoot.'/routes/web.php';
if (is_readable($routesPath)) {
    $routesContents = file_get_contents($routesPath);
    if (is_string($routesContents) && preg_match_all("/->name\\('([^']+)'\\)/", $routesContents, $routeMatches)) {
        foreach ($routeMatches[1] as $routeName) {
            $key = $keyFromPrintRouteName((string) $routeName);
            if ($key !== null) {
                $fromRoutes[$key] = (string) $routeName;
            }
        }
    }
}

$expectedKeys = array_unique(array_merge(array_keys($fromViews), array_keys($fromRoutes)));
sort($expectedKeys);

$missing = [];
foreach ($expectedKeys as $key) {
    if (! isset($catalogKeys[$key])) {
        $missing[$key] = [
            'view' => $fromViews[$key] ?? null,
            'route' => $fromRoutes[$key] ?? null,
        ];
    }
}

$catalogOnly = [];
foreach (array_keys($catalogKeys) as $key) {
    if (! in_array($key, $expectedKeys, true)) {
        $catalogOnly[] = $key;
    }
}

echo '=== Document catalog audit ==='.PHP_EOL;
echo 'Catalog entries: '.count($catalogKeys).PHP_EOL;
echo 'Print view keys: '.count($fromViews).PHP_EOL;
echo 'Print route keys: '.count($fromRoutes).PHP_EOL;
echo 'Expected union: '.count($expectedKeys).PHP_EOL;
echo PHP_EOL;

if ($missing === []) {
    echo 'OK: Every print view/route key is in the catalog.'.PHP_EOL;
} else {
    echo 'MISSING from catalog ('.count($missing).'):'.PHP_EOL;
    foreach ($missing as $key => $meta) {
        echo '  - '.$key;
        if ($meta['view']) {
            echo ' | view: '.$meta['view'];
        }
        if ($meta['route']) {
            echo ' | route: '.$meta['route'];
        }
        echo PHP_EOL;
    }
}

echo PHP_EOL;
echo 'In catalog but no print view/route ('.count($catalogOnly).'):'.PHP_EOL;
foreach ($catalogOnly as $key) {
    $label = $catalog[$key]['label'] ?? $key;
    echo '  - '.$key.' ('.$label.')'.PHP_EOL;
}

// Other document-like routes (pdf/document/export) not using .print
$otherDocRoutes = [];
if (isset($routesContents) && is_string($routesContents)) {
    if (preg_match_all("/->name\\('([^']*(?:\\.(?:pdf|document|preview|export-excel))[^']*)'\\)/", $routesContents, $otherMatches)) {
        foreach ($otherMatches[1] as $name) {
            $otherDocRoutes[] = $name;
        }
    }
}
$otherDocRoutes = array_values(array_unique($otherDocRoutes));
sort($otherDocRoutes);

echo PHP_EOL;
echo 'Other document output routes (not .print) — manual review ('.count($otherDocRoutes).'):'.PHP_EOL;
foreach ($otherDocRoutes as $name) {
    $base = preg_replace('/\\.(pdf|document|preview|export-excel).*$/', '', $name);
    $base = str_replace('.', '-', (string) $base);
    $inCatalog = isset($catalogKeys[$base]) ? 'in catalog' : 'NOT in catalog';
    echo '  - '.$name.' ['.$inCatalog.']'.PHP_EOL;
}
