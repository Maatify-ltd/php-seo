<?php

declare(strict_types=1);

namespace Maatify\Seo\BingWebmaster\Exception;

use Maatify\Exceptions\Exception\MaatifyException;
use Maatify\Seo\Exception\SeoExceptionInterface;

/** The base class of the Bing Webmaster exceptions. */
abstract class BingWebmasterException extends MaatifyException implements SeoExceptionInterface {}
