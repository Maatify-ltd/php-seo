<?php

declare(strict_types=1);

/*
 * scripts/ci/release-artifact.php checks the package archives, and the documents of a prepared version.
 * Each case changes a small copy of the repository, commits it, and runs the copied command.
 */

/** @return array{string, int} the output and the exit code */
function releaseArtifactExec(string $command, string $directory): array
{
    exec('cd ' . escapeshellarg($directory) . ' && ' . $command . ' 2>&1', $output, $status);

    return [implode("\n", $output), $status];
}

$root = dirname(__DIR__);
$copy = sys_get_temp_dir() . '/release-artifact-test-' . bin2hex(random_bytes(6));
mkdir($copy);
register_shutdown_function(static function () use ($copy): void {
    exec('rm -rf ' . escapeshellarg($copy));
});

$files = array_filter(explode("\n", releaseArtifactExec('git -c core.quotePath=false ls-files --cached --others --exclude-standard', $root)[0]), static fn(string $path): bool => is_file($root . '/' . $path) && preg_match('~^(?:tests/|\.agents/|docs/php-|docs/SEO/|src/(?!Page/)|examples/[c-z])~', $path) !== 1);
foreach ($files as $path) {
    if (!is_dir(dirname($copy . '/' . $path))) {
        mkdir(dirname($copy . '/' . $path), 0777, true);
    }
    copy($root . '/' . $path, $copy . '/' . $path);
}
// The cases use their own release documents, so an edit of the real ones cannot change a result.
$changelog = "# Changelog\n\n## [Unreleased]\n\n## [9.9.9-rc.1]\n- **Added:** A change.\n\n## [1.0.0-rc.2] - 2026-09-14\n- **Added:** Another change.\n";
$readme = "# SEO\n\nThis tree is `v9.9.9-rc.1`. The command works after its publication:\n\n```bash\ncomposer require maatify/php-seo:9.9.9-rc.1\n```\n";
$published = ['CHANGELOG.md' => str_replace('[9.9.9-rc.1]', '[9.9.9-rc.1] - 2026-12-27', $changelog)];
foreach (['README.md' => "# SEO\n", 'SECURITY.md' => "# Security\n", 'SEO_PACKAGE_REFERENCE.md' => "# Reference\n"] + $published as $path => $content) {
    file_put_contents($copy . '/' . $path, $content);
}
$git = 'git -c user.name=Test -c user.email=test@example.com -c commit.gpgsign=false -c core.autocrlf=false ';
[, $status] = releaseArtifactExec('git init -q && ' . $git . 'add -A -f && ' . $git . 'commit -q -m base', $copy);
if ($status !== 0) {
    fwrite(STDERR, "The copy of the repository was not committed.\n");
    exit(1);
}

/**
 * @param array<string, string|null> $changes the new content of each file, or null to delete it
 * @param list<string> $expected parts of the output
 */
function releaseArtifactCase(string $label, string $copy, string $git, array $changes, string $arguments, int $expectedStatus, array $expected): void
{
    foreach ($changes as $path => $content) {
        if ($content === null) {
            unlink($copy . '/' . $path);
        } else {
            file_put_contents($copy . '/' . $path, $content);
        }
    }
    releaseArtifactExec($git . 'add -A -f && ' . $git . 'commit -q --allow-empty -m case', $copy);
    [$output, $status] = releaseArtifactExec(escapeshellarg(PHP_BINARY) . ' scripts/ci/release-artifact.php ' . $arguments, $copy);
    releaseArtifactExec('git reset -q --hard HEAD~1', $copy);

    $missing = array_filter($expected, static fn(string $part): bool => !str_contains($output, $part));
    if ($status !== $expectedStatus || $missing !== []) {
        fwrite(STDERR, "Assertion failed: {$label}\nExit code {$status}, expected {$expectedStatus}.\nMissing: " . implode(' | ', $missing) . "\nOutput:\n{$output}\n");
        exit(1);
    }
}

$read = static fn(string $path): string => (string) file_get_contents($copy . '/' . $path);
$prepared = ['CHANGELOG.md' => $changelog, 'README.md' => $readme, 'SECURITY.md' => "# Security\n\nThis tree is v9.9.9-rc.1.\n"];

releaseArtifactCase('no prepared version', $copy, $git, $published, '', 0, ['Target: none prepared', 'RP-MANIFEST: PASS', 'RP-FILES: PASS', 'RP-DIST: PASS']);
releaseArtifactCase('a prepared version is found', $copy, $git, $prepared, '', 0, ['Target: 9.9.9-rc.1', 'RP-CL-STRUCT: PASS', 'RP-ID-TARGET: PASS', 'RP-INSTALL: PASS', 'RP-SEC-LIFECYCLE: PASS', 'Still for the Lead to review']);
releaseArtifactCase('a version without its documents', $copy, $git, ['README.md' => str_replace('9.9.9-rc.1', '9.9.9-rc.10', $readme)] + $published, '9.9.9-rc.1', 1, ['RP-CL-STRUCT: FAIL', 'already has a date', 'RP-ID-TARGET: FAIL', 'RP-INSTALL: FAIL', 'RP-SEC-LIFECYCLE: FAIL']);
releaseArtifactCase('no section, and a link to a release that does not exist', $copy, $git, ['CHANGELOG.md' => "```\n## [9.9.9-rc.1]\n```\n" . str_replace("## [9.9.9-rc.1]\n", '', $changelog) . "\n[9.9.9-rc.1]: https://github.com/Maatify-ltd/php-seo/releases/tag/v9.9.9-rc.1\n"] + $prepared, '9.9.9-rc.1', 1, ['RP-CL-STRUCT: FAIL', 'has 0 sections [9.9.9-rc.1]', 'does not exist yet']);
releaseArtifactCase('wrong archives', $copy, $git, ['SECURITY.md' => null, '.gitattributes' => str_replace('/AGENTS.md export-ignore', '', $read('.gitattributes')) . "/src/Page export-ignore\n", 'examples/.env' => 'A=1', 'CLAUDE.md' => 'Notes', 'debug.log' => 'x', 'src/id_rsa' => 'x', 'examples/service-account.json' => '{}', 'schema/notes.txt' => 'x', 'docs/guides/dump.sql' => 'x', 'examples/auth.json' => '{}', 'new-tool.php' => '<?php', 'examples/key.txt' => '-----BEGIN ' . 'PRIVATE KEY-----'], '', 1, ['RP-FILES: FAIL', 'has no SECURITY.md', 'has no src/Page/', 'RP-DIST: FAIL', 'contains AGENTS.md', 'contains examples/.env', 'contains CLAUDE.md', 'contains debug.log', 'contains src/id_rsa', 'contains examples/service-account.json', 'contains schema/notes.txt', 'contains docs/guides/dump.sql', 'contains examples/auth.json', 'contains new-tool.php', 'looks like a secret in examples/key.txt']);
releaseArtifactCase('a heading that hides a prepared version', $copy, $git, ['CHANGELOG.md' => str_replace('[9.9.9-rc.1]', '[9.9.9-rc.1] - Unreleased', $changelog)], '', 1, ['Target: none prepared', 'RP-CL-STRUCT: FAIL', '## [9.9.9-rc.1] - Unreleased']);
releaseArtifactCase('other forms of a heading', $copy, $git, ['CHANGELOG.md' => str_replace('## [9.9.9-rc.1]', " ## [9.9.9-rc.1]\n##\t[9.9.9-rc.2]\n##[9.9.9-rc.3]\n### [9.9.9-rc.4]\n# [9.9.9-rc.5]\n### Release v9.9.9-rc.6\n### [Added]", $changelog)], '', 1, ['RP-CL-STRUCT: FAIL', '" ## [9.9.9-rc.1]"', "\"##\t[9.9.9-rc.2]\"", '"##[9.9.9-rc.3]"', '"### [9.9.9-rc.4]"', '"# [9.9.9-rc.5]"', '"### Release v9.9.9-rc.6"']);
releaseArtifactCase('wrong names and dates', $copy, $git, ['CHANGELOG.md' => $changelog . "\n## [Unreleased]\n\n## [Foo] - 2026-01-01\n\n## [1.0.0-rc.1] - 2026-99-99\n"], '', 1, ['RP-CL-STRUCT: FAIL', 'has 2 sections [Unreleased]', '[Foo] in CHANGELOG.md is not a version', 'date of [1.0.0-rc.1] in CHANGELOG.md does not exist']);
releaseArtifactCase('a wrong version', $copy, $git, [], 'v1.0.0', 1, ['is not a version']);

echo "Release artifact check tests passed\n";
