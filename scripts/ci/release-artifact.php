<?php

declare(strict_types=1);

/*
 * Checks the package archives of the committed HEAD, and the release documents of a prepared version.
 * Usage: php scripts/ci/release-artifact.php [VERSION]
 *
 * Without VERSION, it takes the undated version section of CHANGELOG.md, if there is one.
 * docs/CI.md explains the result and what the Lead still reviews.
 */

const REQUIRED_FILES = [
    'README.md', 'SEO_PACKAGE_REFERENCE.md', 'CHANGELOG.md', 'SECURITY.md', 'CONTRIBUTING.md', 'CODE_OF_CONDUCT.md', 'LICENSE',
    'composer.json', 'llms.txt', 'docs/guides/USAGE_GUIDE.md',
];
const REQUIRED_DIRECTORIES = ['src/', 'schema/', 'examples/', 'docs/guides/'];
// Everything that the package ships. A file at another path fails, so a new development file cannot slip in.
const SHIPPED_PATHS = '~^(?:(?:README|SEO_PACKAGE_REFERENCE|CHANGELOG|SECURITY|CONTRIBUTING|CODE_OF_CONDUCT|docs/README)\.md|LICENSE|composer\.json|llms\.txt|src/.+\.php|tests/.+\.(?:php|json|xsd)|examples/.+\.php|schema/.+\.sql|docs/(?:guides|SEO/library)/.+\.md)$~D';
const PROHIBITED_PATHS = '~(?:^|/)(?:\.|(?:AGENTS|CLAUDE)\.md$|auth\.json$|composer\.lock$|id_[a-z0-9]+$|vendor/|node_modules/)|\.(?:pem|key|p12|pfx|log)$~i';
const VERSION = '\d+\.\d+\.\d+(?:-[0-9A-Za-z-]+(?:\.[0-9A-Za-z-]+)*)?';
const SECRETS = '~-----BEGIN [A-Z ]*PRIVATE KEY-----|\bgh[pousr]_[A-Za-z0-9]{30,}|\bgithub_pat_[A-Za-z0-9_]{30,}|\bAKIA[0-9A-Z]{16}\b|\bAIza[0-9A-Za-z_-]{35}|\bxox[abprs]-[0-9A-Za-z-]{10,}~';

/** @param list<string> $command */
function run(array $command, string $directory): string
{
    // A file for the errors, so that a full pipe cannot block the command.
    $errorFile = tmpfile();
    $process = proc_open($command, [1 => ['pipe', 'w'], 2 => $errorFile], $pipes, $directory);
    $output = $process === false ? '' : (string) stream_get_contents($pipes[1]);
    $status = $process === false ? 1 : proc_close($process);
    if ($status !== 0) {
        rewind($errorFile);
        $errors = stream_get_contents($errorFile);
        throw new RuntimeException(implode(' ', $command) . " failed:\n" . $output . $errors);
    }

    return $output;
}

/** @return array<string, string> the content of each file by its path */
function readFiles(string $directory): array
{
    $files = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if ($file instanceof SplFileInfo) {
            $files[substr($file->getPathname(), strlen($directory) + 1)] = (string) file_get_contents($file->getPathname());
        }
    }
    ksort($files);

    return $files;
}

function removeDirectory(string $directory): void
{
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $file) {
        if ($file instanceof SplFileInfo) {
            $file->isDir() && !$file->isLink() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
    }
    rmdir($directory);
}

/** Blanks out the fenced code blocks and keeps the line numbers. */
function withoutCode(string $markdown): string
{
    return (string) preg_replace_callback('~^(`{3,}|\~{3,}).*?^\1[^\n]*$~ms', static fn(array $match): string => str_repeat("\n", substr_count($match[0], "\n")), $markdown);
}

function mentions(string $text, string $version): bool
{
    return preg_match('~(?<![0-9A-Za-z.])v?' . preg_quote($version, '~') . '(?![0-9A-Za-z-]|\.[0-9A-Za-z])~', $text) === 1;
}

$root = dirname(__DIR__, 2);
$target = $argv[1] ?? null;
if ($target !== null && preg_match('~^' . VERSION . '$~D', $target) !== 1) {
    fwrite(STDERR, "[{$target}] is not a version such as 1.0.0 or 1.0.0-rc.3, without a leading v.\n");
    exit(1);
}

/** @var array<string, list<string>> $problems */
$problems = [];
$work = sys_get_temp_dir() . '/release-artifact-' . bin2hex(random_bytes(6));
mkdir($work, 0700);

try {
    // A clean clone holds only committed files, so vendor/ and local changes cannot reach the archives.
    $sha = trim(run(['git', 'rev-parse', '--verify', 'HEAD^{commit}'], $root));
    run(['git', '-c', 'advice.detachedHead=false', 'clone', '-q', '--no-hardlinks', $root, $work . '/clone'], $work);
    run(['git', '-c', 'advice.detachedHead=false', 'checkout', '-q', $sha], $work . '/clone');

    $blobs = [];
    foreach (array_filter(explode("\0", run(['git', 'ls-tree', '-r', '-z', $sha], $work . '/clone'))) as $entry) {
        [$meta, $path] = explode("\t", $entry, 2);
        $blobs[$path] = explode(' ', $meta)[2];
    }

    $archives = [];
    foreach (['git' => ['git', 'archive', '--format=tar', '--output=' . $work . '/git.tar', $sha], 'composer' => ['composer', 'archive', '--no-interaction', '--quiet', '--format=tar', '--dir=' . $work, '--file=composer']] as $name => $command) {
        run($command, $work . '/clone');
        mkdir($work . '/' . $name);
        run(['tar', '-xf', $work . '/' . $name . '.tar', '-C', $work . '/' . $name], $work);
        $archives[$name] = readFiles($work . '/' . $name);
    }

    try {
        run(['composer', 'validate', '--strict', '--no-interaction', '--no-check-lock'], $work . '/clone');
    } catch (RuntimeException $exception) {
        $problems['RP-MANIFEST'][] = $exception->getMessage();
    }
    $manifest = json_decode((string) file_get_contents($work . '/clone/composer.json'), true);
    $package = is_array($manifest) && is_string($manifest['name'] ?? null) ? $manifest['name'] : '';

    foreach ($archives as $name => $files) {
        foreach (array_diff(REQUIRED_FILES, array_keys($files)) as $path) {
            $problems['RP-FILES'][] = "The {$name} archive has no {$path}.";
        }
        foreach (REQUIRED_DIRECTORIES as $directory) {
            $expected = array_filter(array_keys($blobs), static fn(string $path): bool => str_starts_with($path, $directory));
            foreach ($expected === [] ? [$directory] : array_diff($expected, array_keys($files)) as $path) {
                $problems['RP-FILES'][] = "The {$name} archive has no {$path}.";
            }
        }
        foreach ($files as $path => $content) {
            if (preg_match(SHIPPED_PATHS, $path) !== 1 || preg_match(PROHIBITED_PATHS, $path) === 1) {
                $problems['RP-DIST'][] = "The {$name} archive contains {$path}, which the package does not ship. A new public path needs an entry in SHIPPED_PATHS.";
            }
            if (preg_match(SECRETS, $content) === 1) {
                $problems['RP-DIST'][] = "The {$name} archive contains text that looks like a secret in {$path}.";
            }
            if (($blobs[$path] ?? null) !== sha1('blob ' . strlen($content) . "\0" . $content)) {
                $problems['RP-DIST'][] = "{$path} of the {$name} archive is not the committed file.";
            }
        }
    }
    foreach (array_merge(array_diff_key($archives['git'], $archives['composer']), array_diff_key($archives['composer'], $archives['git'])) as $path => $content) {
        $problems['RP-DIST'][] = "{$path} is in only one of the two archives.";
    }

    $document = static fn(string $path): string => $archives['git'][$path] ?? '';
    $changelog = withoutCode($document('CHANGELOG.md'));
    // Any other line that starts a level 2 heading, or a heading that names a version, would hide a prepared version.
    preg_match_all('~^(?!## (?:\[Unreleased\]|\[[^\]]+\](?: - \d{4}-\d{2}-\d{2})?)$)[ \t]*(?:##(?=[ \t\[]|$)|#+.*(?<![0-9A-Za-z.])v?\d+\.\d+\.\d+).*$~m', $changelog, $wrongHeadings);
    foreach ($wrongHeadings[0] as $heading) {
        $problems['RP-CL-STRUCT'][] = "The heading \"{$heading}\" of CHANGELOG.md is not [Unreleased], [VERSION], or [VERSION] - YYYY-MM-DD.";
    }
    preg_match_all('~^## \[([^\]]+)\](.*)$~m', $changelog, $sections, PREG_SET_ORDER);
    foreach (array_count_values(array_column($sections, 1)) as $name => $count) {
        if ($name !== 'Unreleased' && preg_match('~^' . VERSION . '$~D', (string) $name) !== 1) {
            $problems['RP-CL-STRUCT'][] = "[{$name}] in CHANGELOG.md is not a version such as 1.0.0 or 1.0.0-rc.3.";
        }
        if ($count > 1) {
            $problems['RP-CL-STRUCT'][] = "CHANGELOG.md has {$count} sections [{$name}].";
        }
    }
    foreach ($sections as $section) {
        if (preg_match('~^ - (\d{4})-(\d{2})-(\d{2})$~D', $section[2], $date) === 1 && !checkdate((int) $date[2], (int) $date[3], (int) $date[1])) {
            $problems['RP-CL-STRUCT'][] = "The date of [{$section[1]}] in CHANGELOG.md does not exist.";
        }
    }
    $versions = array_values(array_filter($sections, static fn(array $section): bool => $section[1] !== 'Unreleased'));
    if ($target === null && $versions !== [] && trim($versions[0][2]) === '') {
        $target = $versions[0][1];
    }

    $checks = ['RP-MANIFEST', 'RP-FILES', 'RP-DIST', 'RP-CL-STRUCT'];
    $review = [];
    if ($target !== null) {
        $checks = [...$checks, 'RP-ID-TARGET', 'RP-INSTALL', 'RP-SEC-LIFECYCLE'];
        if (is_array($manifest) && isset($manifest['version']) && $manifest['version'] !== $target) {
            $problems['RP-MANIFEST'][] = "composer.json has another version than {$target}.";
        }

        $own = array_values(array_filter($versions, static fn(array $section): bool => $section[1] === $target));
        if (count($own) !== 1) {
            $problems['RP-CL-STRUCT'][] = 'CHANGELOG.md has ' . count($own) . " sections [{$target}] instead of one.";
        } elseif (trim($own[0][2]) !== '') {
            $problems['RP-CL-STRUCT'][] = "The section [{$target}] already has a date or other text. Add the date after the publication.";
        } elseif ($versions[0][1] !== $target) {
            $problems['RP-CL-STRUCT'][] = "[{$target}] is not the first version section of CHANGELOG.md.";
        }
        if (preg_match('~^\[' . preg_quote($target, '~') . '\]:~m', $document('CHANGELOG.md')) === 1) {
            $problems['RP-CL-STRUCT'][] = "CHANGELOG.md links to the release of {$target}, which does not exist yet.";
        }

        if (!mentions($document('README.md'), $target)) {
            $problems['RP-ID-TARGET'][] = "README.md does not name {$target}.";
        }
        if (preg_match('~composer require ' . preg_quote($package, '~') . ':' . preg_quote($target, '~') . '\s*$~m', $document('README.md')) !== 1) {
            $problems['RP-INSTALL'][] = "README.md does not show composer require {$package}:{$target}.";
        }
        if (!mentions($document('SECURITY.md'), $target)) {
            $problems['RP-SEC-LIFECYCLE'][] = "SECURITY.md does not name {$target}.";
        }

        // Another version can be a true statement about the past, so a person reads these lines.
        foreach (['README.md', 'SECURITY.md', 'SEO_PACKAGE_REFERENCE.md'] as $path) {
            foreach (explode("\n", $document($path)) as $index => $line) {
                if (preg_match_all('~(?<![0-9A-Za-z.])v?(\d+\.\d+\.\d+(?:-{1,2}(?:alpha|beta|rc)\.\d+)?)(?![0-9A-Za-z])~i', $line, $found) > 0 && array_diff(str_replace('--', '-', $found[1]), [$target]) !== []) {
                    $review[] = $path . ':' . ($index + 1) . ' ' . substr(trim($line), 0, 160);
                }
            }
        }
    }

    echo 'Package: ', $package, "\nTarget: ", $target ?? 'none prepared, so only the archives and the changelog headings are checked', "\nCommit: ", $sha, "\n";
    foreach (['git', 'composer'] as $name) {
        echo 'SHA-256 of the ', $name, ' archive: ', hash_file('sha256', $work . '/' . $name . '.tar'), ' (', count($archives[$name]), " files)\n";
    }
    foreach (['README.md', 'CHANGELOG.md', 'SECURITY.md', 'SEO_PACKAGE_REFERENCE.md', 'composer.json'] as $path) {
        echo 'SHA-256 of ', $path, ': ', hash('sha256', $document($path)), "\n";
    }
    foreach ($checks as $check) {
        echo $check, ': ', isset($problems[$check]) ? 'FAIL' : 'PASS', "\n";
        foreach ($problems[$check] ?? [] as $problem) {
            echo '  ', $problem, "\n";
        }
    }
    if ($target !== null) {
        echo "Still for the Lead to review: the meaning of RP-ID-TARGET, RP-INSTALL, RP-SEC-LIFECYCLE, RP-NO-FALSE-PUB, RP-TIME-SCOPE, and RP-CL-SEMANTIC.\n";
        foreach ($review as $line) {
            echo '  Names another version: ', $line, "\n";
        }
    }
} catch (RuntimeException $exception) {
    fwrite(STDERR, $exception->getMessage() . "\n");
    $problems['run'][] = $exception->getMessage();
} finally {
    removeDirectory($work);
}

exit($problems === [] ? 0 : 1);
