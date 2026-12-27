<?php

declare(strict_types=1);

/** Checks that editors can show a description of every public type of the package. */
$root = dirname(__DIR__) . '/src/';
$missing = [];
$checked = 0;

/** @var SplFileInfo $file */
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $file) {
    if ($file->getExtension() !== 'php') {
        continue;
    }

    $docComment = null;
    foreach (PhpToken::tokenize((string) file_get_contents($file->getPathname())) as $token) {
        if ($token->is(T_DOC_COMMENT)) {
            $docComment = $token->text;
        } elseif ($token->is([';', '}'])) {
            $docComment = null;
        } elseif ($token->is([T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM])) {
            break;
        }
    }

    $checked++;
    if ($docComment !== null && str_contains($docComment, '@internal')) {
        continue;
    }

    $lines = explode("\n", trim($docComment ?? '', "/* \n"));
    $firstLine = trim($lines[0], "* \t");
    if ($firstLine === '' || $firstLine[0] === '@') {
        $missing[] = substr($file->getPathname(), strlen($root));
    }
}

if ($checked === 0 || $missing !== []) {
    sort($missing);
    fwrite(STDERR, "Assertion failed: every type that is not @internal starts with a short description. Missing in:\n" . implode("\n", $missing) . "\n");
    exit(1);
}

fwrite(STDOUT, "Class description test passed.\n");
