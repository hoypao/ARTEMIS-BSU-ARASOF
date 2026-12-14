<?php

declare(strict_types=1);

require __DIR__.'/artemis-deploy.php';

chdir(dirname(__DIR__, 2));
$archive = 'dist/portal.zip';
$info = manifest('dist/release.json');
$digest = hash_file('sha256', 'dist/release.json');
$run = [
    'id' => $info['run'], 'path' => '.github/workflows/hostinger.yml', 'head_branch' => 'main',
    'event' => 'push', 'head_repository' => ['full_name' => 'hoypao/ARTEMIS-BSU-ARASOF'],
    'head_sha' => $info['commit'], 'run_number' => $info['build'], 'conclusion' => 'success',
];
$jobs = ['jobs' => [
    ['name' => 'build', 'conclusion' => 'success'],
    ['name' => 'Publish '.$digest, 'conclusion' => 'success'],
]];
verifyRun($info, $run, $jobs, $digest);
foreach ([[['head_branch' => 'other'], $digest], [['conclusion' => 'failure'], $digest], [[], str_repeat('0', 64)]] as [$change,$hash]) {
    try {
        verifyRun($info, $change + $run, $jobs, $hash);
    } catch (RuntimeException $expected) {
        continue;
    }
    throw new RuntimeException('Unverified release accepted.');
}
$root = sys_get_temp_dir().'/artemis-verify-'.bin2hex(random_bytes(10));
ensure(mkdir($root, 0700), 'Cannot make isolated deployment check directory.');
$removeFixture = static function (string $dir) use (&$removeFixture): void {
    foreach (new FilesystemIterator($dir, FilesystemIterator::SKIP_DOTS) as $entry) {
        if (!$entry->isLink() && $entry->isDir()) {
            $removeFixture($entry->getPathname());
        } else {
            unlink($entry->getPathname());
        }
    }
    rmdir($dir);
};
try {
    $protected = [
        'artemis/.env', 'artemis/database/database.sqlite', 'artemis/storage/app/private/uploads/submission.mp4',
        'artemis/bootstrap/cache/packages.php', 'artemis/vendor/autoload.php', 'public_html/.htaccess',
        'public_html/.htpasswd', 'public_html/uploads/profile_photos/profile.png', 'public_html/uploads/documents/resume.pdf',
    ];
    foreach ($protected as $file) {
        ensure(!isCodeFile($file), "Unsafe rule for $file");
        prepareFolder(dirname("$root/$file"));
        file_put_contents("$root/$file", 'preserve');
    }
    foreach (['public_html/assets/../uploads/a.jpg', 'artemis/app/.env', 'public_html/assets/image.php.jpg',
        'public_html/assets/run.php', 'public_html/storage/file.png', '../outside', 'artemis/app/../../escaped.php'] as $file) {
        ensure(!isCodeFile($file), "Invalid path accepted: $file");
    }
    foreach (['composer.json', 'composer.lock'] as $file) {
        copy($file, "$root/artemis/$file");
    }
    prepareFolder("$root/artemis/routes");
    file_put_contents("$root/artemis/routes/web.php", 'previous');
    prepareFolder("$root/stage");
    $invalid = ['sha256' => str_repeat('0', 64)] + $info;
    try {
        installCode($root, "$root/stage", $archive, $invalid);
        throw new RuntimeException('Invalid digest accepted.');
    } catch (RuntimeException $e) {
        ensure(str_contains($e->getMessage(), 'hash mismatch'), $e->getMessage());
    }
    ensure(file_get_contents("$root/artemis/routes/web.php") === 'previous', 'Bad archive changed the site.');
    $count = installCode($root, "$root/stage", $archive, $info);
    ensure($count > 100 && hash_file('sha256', "$root/artemis/routes/web.php") === hash_file('sha256', 'routes/web.php'),
        'Code did not install.');
    ensure(is_file("$root/public_html/build/manifest.json") && is_file("$root/artemis/app/Http/Controllers/AuditionWorkerController.php"),
        'Missing application or public files.');
    $version = json_decode(file_get_contents("$root/public_html/build/artemis-release.json"), true, 8, JSON_THROW_ON_ERROR);
    ensure($version === ['build' => $info['build'], 'commit' => $info['commit']], 'Installed build identifier differs from the release.');
    ensure(installCode($root, "$root/stage", $archive, $info) === 0, 'Repeated release changed files.');
    if (PHP_OS_FAMILY !== 'Windows') {
        ensure(symlink("$root/public_html/uploads", "$root/public_html/assets/redirect"), 'Cannot check symlink protection.');
        try {
            checkTarget($root, 'public_html/assets/redirect/photo.png');
            throw new RuntimeException('Unsafe symlink accepted.');
        } catch (RuntimeException $e) {
            ensure(str_contains($e->getMessage(), 'Unsafe directory'), $e->getMessage());
        }
    }
    foreach ($protected as $file) {
        ensure(file_get_contents("$root/$file") === 'preserve', "Overwrote $file");
    }
    echo "Verified $count files, digest rejection, protected paths and repeat install.\n";
} finally {
    $removeFixture($root);
}
