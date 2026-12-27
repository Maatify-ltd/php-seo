<?php

declare(strict_types=1);

namespace Maatify\Seo\MerchantCenter\Exception;

use Maatify\Exceptions\Exception\MaatifyException;
use Maatify\Seo\Exception\SeoExceptionInterface;

/** The base class of the Merchant Center exceptions. */
abstract class MerchantCenterException extends MaatifyException implements SeoExceptionInterface {}
