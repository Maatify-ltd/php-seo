<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/in-memory-repositories.php';

use Maatify\Seo\Exception\SeoCodeAlreadyExistsException;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Exception\SeoNotFoundException;
use Maatify\Seo\Redirect\Command\CreateRedirectCommand;
use Maatify\Seo\Redirect\Service\RedirectCommandService;
use Maatify\Seo\Redirect\Service\RedirectQueryService;

/**
 * Turns the errors of the package into the answer of an admin page. Your application chooses the status and the text.
 *
 * @param callable(): mixed $action
 */
function answer(string $label, callable $action): void
{
    try {
        $action();
        [$status, $message] = [200, 'Done.'];
    } catch (SeoInvalidArgumentException $exception) {
        // The value is wrong. The message names it, so write it to your log.
        [$status, $message] = [400, 'Check the values.'];
    } catch (SeoNotFoundException) {
        [$status, $message] = [404, 'This redirect does not exist.'];
    } catch (SeoCodeAlreadyExistsException) {
        [$status, $message] = [409, 'This old URL already has a redirect.'];
    }

    echo "{$label}: {$status} {$message}\n";
    if (isset($exception)) {
        echo '  Log: ' . $exception->getMessage() . "\n";
    }
}

$repository = new InMemoryRedirectRepository();
$commands = new RedirectCommandService($repository);
$queries = new RedirectQueryService($repository);

answer('Create', static fn(): int => $commands->create(new CreateRedirectCommand('article', 1, '/old', 'article', '42')));
answer('Create it again', static fn(): int => $commands->create(new CreateRedirectCommand('article', 1, '/old', 'article', '42')));
answer('Create with status 308', static fn(): int => $commands->create(new CreateRedirectCommand('article', 1, '/older', 'article', '42', 308)));
answer('Read a missing one', static fn(): object => $queries->getById(17));
