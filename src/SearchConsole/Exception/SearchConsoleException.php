<?php

declare(strict_types=1);

namespace Maatify\Seo\SearchConsole\Exception;

use Maatify\Exceptions\Exception\MaatifyException;
use Maatify\Seo\Exception\SeoExceptionInterface;

/** The base class of the Search Console exceptions. */
abstract class SearchConsoleException extends MaatifyException implements SeoExceptionInterface {}
