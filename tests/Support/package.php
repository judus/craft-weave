<?php

declare(strict_types=1);

// Describe the exact local ZIP to Composer without tagging or publishing a version.
$archive = new ZipArchive();
if ($archive->open('weave.zip') !== true) {
    throw new RuntimeException('Could not open distribution archive.');
}
$allowed = '~^(?:src/|templates/|composer\.json$|(?:README|CHANGELOG|LICENSE)\.md$|LICENSE\.txt$)~D';
for ($i = 0; $i < $archive->numFiles; $i++) {
    $path = $archive->getNameIndex($i);
    if (!$path || !preg_match($allowed, $path)) {
        throw new RuntimeException("Unexpected distribution file $path.");
    }
}
$manifest = $archive->getFromName('composer.json');
if (!$manifest) {
    throw new RuntimeException('Missing package manifest.');
}
$plugin = json_decode($manifest, true, flags: JSON_THROW_ON_ERROR);
$plugin['version'] = 'dev-main';
$plugin['dist'] = [
    'type' => 'zip',
    'url' => 'file://' . realpath('weave.zip'),
    'shasum' => sha1_file('weave.zip'),
    'reference' => hash_file('sha256', 'weave.zip'),
];
$path = 'tests/craft/composer.json';
$host = json_decode((string)file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
$host['repositories'] = [['type' => 'package', 'package' => $plugin]];
if ($argv[1] === 'minimum') {
    $constraint = $plugin['require']['craftcms/cms'];
    if (!preg_match('/^\^(\d+\.\d+\.\d+)$/D', $constraint, $matches)) {
        throw new RuntimeException("Expected a single Craft caret constraint, got $constraint.");
    }
    $host['require']['craftcms/cms'] = $matches[1];
}
if ($argv[1] === 'locked') {
    // Keep the existing dependency graph. Only the local Weave archive can change.
    $host['repositories'][] = ['packagist.org' => false];
}
file_put_contents($path, json_encode($host, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
