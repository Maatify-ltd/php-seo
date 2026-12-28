<?php

declare(strict_types=1);

namespace Maatify\Seo\IndexNow\Exception;

use Maatify\Exceptions\Exception\MaatifyException;
use Maatify\Seo\Exception\SeoExceptionInterface;

/** The base class of the IndexNow exceptions. */
abstract class IndexNowException extends MaatifyException implements SeoExceptionInterface {}
