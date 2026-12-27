<?php

declare(strict_types=1);

namespace Maatify\Seo\Contract;

/** Gives the URL template of the site search. No service of the package calls it. */
interface HostSearchContextInterface
{
    public function getInternalSearchUrlTemplate(): ?string;
}
