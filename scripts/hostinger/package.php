<?php

declare(strict_types=1);

require __DIR__.'/artemis-deploy.php';

chdir(dirname(__DIR__, 2));
$commit = getenv('GITHUB_SHA') ?: trim((string) shell_exec('git rev-parse HEAD'));
$build = (int) (getenv('GITHUB_RUN_NUMBER') ?: 1);
ensure(is_file('public/build/manifest.json'), 'Missing Vite build.');
ensure(!is_link('dist'), 'Invalid output directory.');
prepareFolder('dist');
$zip = new ZipArchive();
ensure($zip->open('dist/portal.zip', ZipArchive::CREATE | ZipArchive::OVERWRITE) === true, 'Cannot create bundle.');
$add = static function (string $file) use ($zip): void {
    $path = str_starts_with($file, 'public/') ? 'public_html/'.substr($file, 7) : 'artemis/'.$file;
    ensure(isCodeFile($path) && is_file($file) && !is_link($file), "Unexpected deployment path: $path");
    ensure($zip->addFile($file, $path), "Cannot package $file");
};

$tracked = shell_exec('git ls-files -z -- app artisan bootstrap config routes resources/views public');
ensure(is_string($tracked) && $tracked !== '', 'Cannot determine tracked files.');
foreach (explode("\0", rtrim($tracked, "\0")) as $file) {
    if (preg_match('~^(?:public/(?:uploads/|storage/|build/|\.|hot$)|bootstrap/cache/|config/php/)~', $file)) {
        continue;
    }
    $add($file);
}
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator('public/build', FilesystemIterator::SKIP_DOTS)) as $file) {
    $add(str_replace('\\', '/', $file->getPathname()));
}
// Publish only the two public GitHub identifiers so the protected site can be
// checked from a browser without opening hPanel or exposing the private manifest.
ensure($zip->addFromString('public_html/build/artemis-release.json',
    json_encode(['build' => $build, 'commit' => $commit], JSON_THROW_ON_ERROR)."\n"),
    'Cannot include the deployed build identifier.');
ensure($zip->close() && filesize('dist/portal.zip') <= MAX_PACKAGE, 'Archive size exceeds allowed limit.');
$info = [
    'format' => 1, 'build' => $build, 'commit' => $commit,
    'run' => (int) (getenv('GITHUB_RUN_ID') ?: 1),
    'sha256' => hash_file('sha256', 'dist/portal.zip'),
    'dependencies' => dependencyId('.'),
];
ensure(file_put_contents('dist/release.json', json_encode($info, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT).PHP_EOL) !== false,
    'Cannot create manifest.');
echo "Packaged $commit\n";
