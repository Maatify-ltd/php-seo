<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Enum;

/** The Schema.org values for how a customer gets the shipping label of a return. */
enum ReturnLabelSourceEnum: string
{
    case ReturnLabelCustomerResponsibility = 'https://schema.org/ReturnLabelCustomerResponsibility';
    case ReturnLabelDownloadAndPrint = 'https://schema.org/ReturnLabelDownloadAndPrint';
    case ReturnLabelInBox = 'https://schema.org/ReturnLabelInBox';
}
