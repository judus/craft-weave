<?php

declare(strict_types=1);

// Describe the exact local ZIP to Composer without tagging or publishing a version.
$archive = new ZipArchive();
if ($archive->open('weave.zip') !== true) {
    throw new RuntimeException('Could not open distribution archive.');
}
$allowed = '~^(?:src/.*|themes/weave/twig/.+\.twig'
    . '|themes/weave/frontend/(?:css/.+\.css|package\.json|vite\.config\.js)'
    . '|docs/[a-z-]+\.md|composer\.json|(?:README|CHANGELOG|LICENSE)\.md)$~D';
for ($i = 0; $i < $archive->numFiles; $i++) {
    $path = $archive->getNameIndex($i);
    if (!$path || (!str_ends_with($path, '/') && !preg_match($allowed, $path))) {
        throw new RuntimeException("Unexpected distribution file $path.");
    }
}
if ($archive->locateName('themes/weave/twig/blocks/block.twig') === false) {
    throw new RuntimeException('Missing stock block template.');
}
$css = 'themes/weave/frontend/css';
foreach (['main.css', 'critical.css'] as $entry) {
    $styles = $archive->getFromName("$css/$entry");
    if (!$styles || !preg_match_all('~@import "\./([^"]+\.css)";~', $styles, $imports)) {
        throw new RuntimeException("Missing stock imports in $entry.");
    }
    foreach ($imports[1] as $file) {
        if ($archive->locateName("$css/$file") === false) {
            throw new RuntimeException("Missing $file imported by $entry.");
        }
    }
}
$manifest = $archive->getFromName('composer.json');
if (!$manifest) {
    throw new RuntimeException('Missing package manifest.');
}
$plugin = json_decode($manifest, true, flags: JSON_THROW_ON_ERROR);
$license = $archive->getFromName('LICENSE.md');
$author = $plugin['authors'][0]['name'] ?? null;
if (
    ($plugin['license'] ?? null) !== 'proprietary' || !$license
    || !str_starts_with($license, '# The Craft License')
    || !is_string($author) || $author === '' || !str_contains($license, 'Copyright © ' . $author)
) {
    throw new RuntimeException('Missing or inconsistent Craft license in the distribution.');
}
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
