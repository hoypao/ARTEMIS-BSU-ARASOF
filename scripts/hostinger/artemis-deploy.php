<?php

declare(strict_types=1);

// Place beside artemis/ and public_html/. No inbound HTTP endpoint or site credentials.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

const CHANNEL = 'https://github.com/hoypao/ARTEMIS-BSU-ARASOF/releases/download/hostinger-channel/';
const MAX_PACKAGE = 64 * 1024 * 1024;

function ensure(bool $ok, string $reason): void
{
    if (!$ok) {
        throw new RuntimeException($reason);
    }
}

function isCodeFile(string $path): bool
{
    if (!preg_match('~\A[a-zA-Z0-9_-][a-zA-Z0-9_.-]*(?:/[a-zA-Z0-9_-][a-zA-Z0-9_.-]*)+\z~', $path)) {
        return false;
    }
    if (in_array($path, [
        'artemis/artisan', 'artemis/bootstrap/app.php', 'artemis/bootstrap/providers.php',
        'public_html/index.php', 'public_html/favicon.ico', 'public_html/robots.txt', 'public_html/manifest.json',
    ], true)) {
        return true;
    }
    if (preg_match('~^artemis/(?:app|config|routes|resources/views)/.+\.php$~', $path)) {
        return true;
    }
    return (bool) preg_match('~^public_html/(?:assets|build)/.+\.(?:css|js|mjs|json|woff2?|ttf|png|webp|jpe?g|svg|gif|ico|avif|LICENSE\.md)$~', $path)
        && !preg_match('~\.(?:php\d*|phtml|phar|cgi|pl)\.~i', $path);
}

function dependencyId(string $app): string
{
    $hash = hash_init('sha256');
    foreach (['composer.json', 'composer.lock'] as $file) {
        $content = file_get_contents("$app/$file");
        ensure($content !== false, "Missing $file");
        hash_update($hash, str_replace("\r\n", "\n", $content));
    }
    return hash_final($hash);
}

function downloadReleaseFile(string $name, string $path, int $limit, string $base = CHANNEL): void
{
    $out = fopen($path, 'xb');
    ensure($out !== false, 'Cannot stage download.');
    $request = curl_init($base.$name);
    try {
        curl_setopt_array($request, [
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 80,
            CURLOPT_FAILONERROR => true,
            CURLOPT_USERAGENT => 'ARTEMIS-Hostinger/1',
            CURLOPT_WRITEFUNCTION => static function ($curl, string $data) use ($out, $limit): int {
                return ftell($out) + strlen($data) <= $limit ? (int) fwrite($out, $data) : 0;
            },
        ]);
        ensure(curl_exec($request) && curl_getinfo($request, CURLINFO_RESPONSE_CODE) === 200,
            "Cannot download $name. HTTP ".curl_getinfo($request, CURLINFO_RESPONSE_CODE).' curl '.curl_errno($request));
    } finally {
        fclose($out);
    }
}

function manifest(string $file): array
{
    $info = json_decode(file_get_contents($file), true, 12, JSON_THROW_ON_ERROR);
    ensure(($info['format'] ?? 0) === 1 && preg_match('/^[0-9a-f]{40}$/D', $info['commit'] ?? '')
        && preg_match('/^[0-9a-f]{64}$/D', $info['sha256'] ?? '')
        && is_int($info['build'] ?? null) && $info['build'] > 0, 'Invalid release manifest.');
    return $info;
}

// Check the manifest against GitHub Actions independently of the mutable release assets.
function verifyRun(array $info, array $run, array $jobs, string $digest): void
{
    ensure(($run['path'] ?? '') === '.github/workflows/hostinger.yml'
        && ($run['head_branch'] ?? '') === 'main'
        && in_array($run['event'] ?? '', ['push', 'workflow_dispatch'], true)
        && ($run['head_repository']['full_name'] ?? '') === 'hoypao/ARTEMIS-BSU-ARASOF'
        && ($run['head_sha'] ?? '') === $info['commit']
        && ($run['run_number'] ?? null) === $info['build']
        && ($run['id'] ?? null) === $info['run']
        && ($run['conclusion'] ?? '') === 'success', 'Waiting for a successful main workflow.');
    $results = array_column($jobs['jobs'] ?? [], 'conclusion', 'name');
    ensure(($results['build'] ?? '') === 'success' && ($results['Publish '.$digest] ?? '') === 'success',
        'Manifest does not match the successful GitHub build.');
}

function verifyPublishedBuild(string $work, array $info): void
{
    ensure(is_int($info['run'] ?? null) && $info['run'] > 0, 'Missing GitHub run identifier.');
    $api = 'https://api.github.com/repos/hoypao/ARTEMIS-BSU-ARASOF/actions/runs/';
    $read = static function (string $resource, string $file) use ($api): array {
        downloadReleaseFile($resource, $file, 512 * 1024, $api);
        return json_decode(file_get_contents($file), true, 64, JSON_THROW_ON_ERROR);
    };
    $run = $read((string) $info['run'], "$work/run.json");
    $jobs = $read($info['run'].'/jobs', "$work/jobs.json");
    verifyRun($info, $run, $jobs, hash_file('sha256', "$work/release.json"));
}

// Resolve each parent individually. Never follow links into uploads, storage or other sites.
function checkTarget(string $root, string $path): void
{
    ensure(isCodeFile($path), "Disallowed package entry: $path");
    $parts = explode('/', $path);
    array_pop($parts);
    $parent = $root;
    foreach ($parts as $part) {
        $parent .= '/'.$part;
        ensure(!is_link($parent) && (!file_exists($parent) || is_dir($parent)), "Unsafe directory for $path");
    }
    $file = "$root/$path";
    ensure(!is_link($file) && (!file_exists($file) || is_file($file)), "Unsafe destination for $path");
}

function prepareFolder(string $dir): void
{
    ensure(is_dir($dir) || mkdir($dir, 0755, true), 'Cannot create deployment directory.');
}

function installCode(string $root, string $work, string $archive, array $info): int
{
    ensure(hash_equals($info['sha256'], hash_file('sha256', $archive)), 'Archive hash mismatch. Will retry.');
    ensure(dependencyId("$root/artemis") === $info['dependencies'], 'Composer dependencies changed. Review them before upgrading.');
    $zip = new ZipArchive();
    ensure($zip->open($archive, ZipArchive::CHECKCONS) === true && $zip->numFiles <= 3000, 'Invalid code bundle.');
    $total = 0;
    $seen = [];
    $updates = [];
    for ($i = 0; $i < $zip->numFiles; ++$i) {
        $entry = $zip->statIndex($i);
        $path = $entry['name'];
        checkTarget($root, $path);
        $total += $entry['size'];
        ensure(!isset($seen[strtolower($path)]) && $total <= MAX_PACKAGE * 3, 'Duplicate or oversized archive.');
        $seen[strtolower($path)] = true;
        $content = $zip->getFromIndex($i);
        ensure($content !== false && strlen($content) === $entry['size'], "Cannot read $path");
        if (is_file("$root/$path") && hash_file('sha256', "$root/$path") === hash('sha256', $content)) {
            continue;
        }
        $tmp = "$work/new-$i";
        ensure(file_put_contents($tmp, $content) === strlen($content), "Cannot stage $path");
        ensure(chmod($tmp, $path === 'artemis/artisan' ? 0755 : 0644), "Cannot set mode on staged file $path");
        $updates[$path] = $i;
    }
    $zip->close();
    foreach (['artemis/bootstrap/app.php', 'artemis/routes/web.php', 'public_html/index.php', 'public_html/build/manifest.json'] as $required) {
        ensure(isset($seen[$required]), "Missing $required");
    }

    // Copy changed files only. Prepare a rollback copy before replacing any code.
    foreach ($updates as $path => $i) {
        $target = "$root/$path";
        prepareFolder(dirname($target));
        ensure(is_writable(dirname($target)), "Cannot write $path");
        if (is_file($target)) {
            ensure(copy($target, "$work/old-$i") && chmod("$work/old-$i", fileperms($target) & 0777), "Cannot back up $path");
        }
    }
    $order = static fn (string $p): int => match (true) {
        str_starts_with($p, 'public_html/build/assets/') => 0,
        str_ends_with($p, 'manifest.json') => 2,
        $p === 'artemis/routes/web.php', $p === 'public_html/index.php' => 3,
        default => 1,
    };
    uksort($updates, static fn ($a, $b) => $order($a) <=> $order($b));
    $installed = [];
    try {
        foreach ($updates as $path => $i) {
            ensure(rename("$work/new-$i", "$root/$path"), "Cannot publish $path");
            $installed[$path] = $i;
        }
    } catch (Throwable $failure) {
        $rollbackFailures = [];
        foreach (array_reverse($installed, true) as $path => $i) {
            $restored = is_file("$work/old-$i")
                ? rename("$work/old-$i", "$root/$path")
                : unlink("$root/$path");
            if (!$restored) {
                $rollbackFailures[$path] = $i;
            }
        }
        if ($rollbackFailures) {
            file_put_contents("$work/recovery.json", json_encode($rollbackFailures));
            throw new RuntimeException("Incomplete rollback. Inspect $work before retrying.", 0, $failure);
        }
        throw $failure;
    }
    return count($updates);
}

function pullCode(string $root): void
{
    ensure(PHP_VERSION_ID >= 80300 && extension_loaded('curl') && extension_loaded('zip'), 'Use PHP 8.3+ with curl and zip.');
    foreach (['artemis/vendor/autoload.php', 'artemis/.env', 'public_html/index.php'] as $file) {
        ensure(is_file("$root/$file"), 'Place this file alongside artemis/ and public_html/.');
    }
    $state = "$root/.artemis-deploy";
    ensure(!is_link($state) && (is_dir($state) || mkdir($state, 0700)), 'Cannot open private deployment directory.');
    $lock = fopen("$state/deploy.lock", 'c');
    ensure($lock !== false, 'Cannot create deployment lock.');
    if (!flock($lock, LOCK_EX | LOCK_NB)) {
        return;
    }
    ensure(!glob("$state/stage-*/recovery.json"), 'An earlier rollback needs review.');
    $work = $state.'/stage-'.bin2hex(random_bytes(8));
    ensure(mkdir($work, 0700), 'Cannot create private staging directory.');
    try {
        downloadReleaseFile('release.json', "$work/release.json", 4096);
        $info = manifest("$work/release.json");
        if (is_file("$state/current.json")) {
            $old = manifest("$state/current.json");
            if ($info['build'] < $old['build'] || $old['sha256'] === $info['sha256']) {
                return;
            }
        }
        verifyPublishedBuild($work, $info);
        downloadReleaseFile('portal.zip', "$work/portal.zip", MAX_PACKAGE);
        $changed = installCode($root, $work, "$work/portal.zip", $info);
        ensure(rename("$work/release.json", "$state/current.json"), 'Cannot record release state.');
        echo 'Installed '.$info['commit']." ($changed files updated)\n";
    } finally {
        if (!is_file("$work/recovery.json")) {
            foreach (glob("$work/*") as $file) {
                unlink($file);
            }
            rmdir($work);
        }
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    try {
        pullCode(__DIR__);
    } catch (Throwable $e) {
        fwrite(STDERR, 'ARTEMIS deployment stopped. '.$e->getMessage().PHP_EOL);
        exit(1);
    }
}
