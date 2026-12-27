<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Enum;

/** The Schema.org values for how a customer returns a product. */
enum ReturnMethodEnum: string
{
    case KeepProduct = 'https://schema.org/KeepProduct';
    case ReturnAtKiosk = 'https://schema.org/ReturnAtKiosk';
    case ReturnByMail = 'https://schema.org/ReturnByMail';
    case ReturnInStore = 'https://schema.org/ReturnInStore';
}
