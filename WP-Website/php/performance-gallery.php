<?php

declare(strict_types=1);

/**
 * JSON รายการรูปผลงานจาก images/performance — แยกหมวดตามโฟลเดอร์ชั้นแรก / อัลบั้มตามโฟลเดอร์ย่อย
 */

require_once __DIR__ . '/env.php';

if (PHP_SAPI !== 'cli') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: public, max-age=60');
}

const PERF_SUBDIR = 'images' . DIRECTORY_SEPARATOR . 'performance';

/** @var list<string> */
const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'jfif', 'bmp', 'svg'];

/**
 * @return array{categories?: array<string, string>, albums?: array<string, string>, order?: list<string>}
 */
function load_gallery_labels(string $perfRoot): array
{
    $path = $perfRoot . DIRECTORY_SEPARATOR . 'gallery-labels.json';
    if (!is_readable($path)) {
        return [];
    }
    $raw = file_get_contents($path);
    if ($raw === false) {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function path_to_web_url(string $relativeFromWebRoot): string
{
    $relativeFromWebRoot = str_replace('\\', '/', $relativeFromWebRoot);
    $segments = explode('/', $relativeFromWebRoot);
    $out = [];
    foreach ($segments as $seg) {
        if ($seg === '' || $seg === '.') {
            continue;
        }
        $out[] = rawurlencode($seg);
    }
    return implode('/', $out);
}

function format_slug_title(string $slug): string
{
    $slug = str_replace(['-', '_'], ' ', $slug);
    if (function_exists('mb_convert_case')) {
        return mb_convert_case($slug, MB_CASE_TITLE, 'UTF-8');
    }
    return $slug;
}

/**
 * @param array{categories?: array<string, string>, albums?: array<string, string>} $labels
 */
function category_title(string $slug, array $labels): string
{
    $map = $labels['categories'] ?? [];
    if (isset($map[$slug]) && is_string($map[$slug]) && $map[$slug] !== '') {
        return $map[$slug];
    }
    return format_slug_title($slug);
}

/**
 * @param array{categories?: array<string, string>, albums?: array<string, string>} $labels
 */
function album_title(string $albumKey, array $labels): string
{
    $map = $labels['albums'] ?? [];
    if (isset($map[$albumKey]) && is_string($map[$albumKey]) && $map[$albumKey] !== '') {
        return $map[$albumKey];
    }
    if ($albumKey === '__root') {
        return 'ทั่วไป';
    }
    return format_slug_title(str_replace('/', ' / ', $albumKey));
}

/**
 * @return array{ok: bool, categories: list<array{slug: string, title: string, albums: list<array{key: string, title: string, images: list<array{url: string, name: string}>}>}>, error?: string}
 */
function build_performance_payload(): array
{
    $webRoot = wp_website_root();
    $perfRoot = $webRoot . DIRECTORY_SEPARATOR . PERF_SUBDIR;
    if (!is_dir($perfRoot)) {
        return [
            'ok' => false,
            'categories' => [],
            'error' => 'ไม่พบโฟลเดอร์ images/performance',
        ];
    }

    $realPerf = realpath($perfRoot);
    if ($realPerf === false) {
        return ['ok' => false, 'categories' => [], 'error' => 'ไม่สามารถอ่านโฟลเดอร์ได้'];
    }

    $labels = load_gallery_labels($realPerf);

    /** @var list<array{slug: string, title: string, albums: array<string, array{key: string, title: string, images: list<array{url: string, name: string}>}>}> $categoriesAccum */
    $categoriesAccum = [];

    $entries = @scandir($realPerf);
    if ($entries === false) {
        return ['ok' => false, 'categories' => [], 'error' => 'อ่านรายการโฟลเดอร์ไม่ได้'];
    }

    foreach ($entries as $name) {
        if ($name === '.' || $name === '..' || ($name !== '' && ($name[0] === '.' || $name[0] === '_'))) {
            continue;
        }
        if (strtolower($name) === 'gallery-labels.json') {
            continue;
        }
        $catPath = $realPerf . DIRECTORY_SEPARATOR . $name;
        if (!is_dir($catPath)) {
            continue;
        }

        $catSlug = $name;
        /** @var array<string, list<array{url: string, name: string}>> $byAlbum */
        $byAlbum = [];

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($catPath, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($iterator as $fileInfo) {
            if (!$fileInfo instanceof SplFileInfo || !$fileInfo->isFile()) {
                continue;
            }
            $ext = strtolower($fileInfo->getExtension());
            if (!in_array($ext, IMAGE_EXTENSIONS, true)) {
                continue;
            }
            $full = $fileInfo->getPathname();
            $relFromCat = substr($full, strlen($catPath) + 1);
            $relFromCat = str_replace('\\', '/', $relFromCat);
            $parts = explode('/', $relFromCat);
            $baseName = array_pop($parts);
            if ($baseName === null || $baseName === '') {
                continue;
            }
            $albumKey = count($parts) > 0 ? implode('/', $parts) : '__root';

            $relWeb = 'images/performance/' . $catSlug . '/' . $relFromCat;
            $url = path_to_web_url($relWeb);

            if (!isset($byAlbum[$albumKey])) {
                $byAlbum[$albumKey] = [];
            }
            $byAlbum[$albumKey][] = [
                'url' => $url,
                'name' => $baseName,
            ];
        }

        if ($byAlbum === []) {
            continue;
        }

        ksort($byAlbum, SORT_NATURAL);

        $albumsOut = [];
        foreach ($byAlbum as $akey => $imgs) {
            usort($imgs, static function (array $a, array $b): int {
                return strnatcasecmp($a['name'], $b['name']);
            });
            $albumsOut[] = [
                'key' => $akey,
                'title' => album_title($akey, $labels),
                'images' => array_values($imgs),
            ];
        }

        $categoriesAccum[] = [
            'slug' => $catSlug,
            'title' => category_title($catSlug, $labels),
            'albums' => $albumsOut,
        ];
    }

    $order = $labels['order'] ?? null;
    if (is_array($order)) {
        $pos = [];
        $i = 0;
        foreach ($order as $slug) {
            if (is_string($slug) && $slug !== '') {
                $pos[$slug] = $i++;
            }
        }
        usort($categoriesAccum, static function (array $a, array $b) use ($pos): int {
            $pa = $pos[$a['slug']] ?? 999;
            $pb = $pos[$b['slug']] ?? 999;
            if ($pa !== $pb) {
                return $pa <=> $pb;
            }
            return strnatcasecmp($a['title'], $b['title']);
        });
    } else {
        usort($categoriesAccum, static function (array $a, array $b): int {
            return strnatcasecmp($a['title'], $b['title']);
        });
    }

    return [
        'ok' => true,
        'categories' => $categoriesAccum,
    ];
}

try {
    $payload = build_performance_payload();
    $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($encoded === false) {
        throw new \RuntimeException('json_encode failed');
    }

    if (PHP_SAPI === 'cli' && (($GLOBALS['argv'][1] ?? '') === '--write-manifest')) {
        $manifestPath = wp_website_root() . DIRECTORY_SEPARATOR . 'images'
            . DIRECTORY_SEPARATOR . 'performance' . DIRECTORY_SEPARATOR . 'gallery.manifest.json';
        if (file_put_contents($manifestPath, $encoded) === false) {
            fwrite(STDERR, "Cannot write gallery.manifest.json\n");
            exit(1);
        }
        fwrite(STDOUT, 'Updated gallery.manifest.json (' . strlen($encoded) . " bytes)\n");
        exit(0);
    }

    echo $encoded;
} catch (\Throwable $e) {
    if (PHP_SAPI === 'cli' && (($GLOBALS['argv'][1] ?? '') === '--write-manifest')) {
        fwrite(STDERR, $e->getMessage() . "\n");
        exit(1);
    }

    http_response_code(500);
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode(
        [
            'ok' => false,
            'categories' => [],
            'error' => 'server',
        ],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
}
