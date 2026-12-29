<?php

declare(strict_types=1);

namespace Maatify\Seo\MerchantCenter\DTO;

use Maatify\Seo\Common\Service\ListItems;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** The status and issues of one product, as Google reports them. It gives no overall verdict. */
final readonly class MerchantCenterProductStatusResultDTO implements \JsonSerializable
{
    /**
     * Empty lists do not mean that the product is approved: they are also empty when Google sends no status. A date is null
     * when Google does not send it.
     *
     * @param list<MerchantCenterDestinationStatusDTO> $destinationStatuses
     * @param list<MerchantCenterItemIssueDTO> $itemLevelIssues
     * @param ?string $base64EncodedName the product name in the encoded form that product requests also accept
     * @throws SeoInvalidArgumentException when a status or an issue has another type
     */
    public function __construct(
        public string $productName,
        public array $destinationStatuses,
        public array $itemLevelIssues,
        public ?string $creationDate,
        public ?string $lastUpdateDate,
        public ?string $googleExpirationDate,
        public ?string $base64EncodedName = null,
    ) {
        ListItems::requireInstances($destinationStatuses, MerchantCenterDestinationStatusDTO::class, 'destinationStatuses');
        ListItems::requireInstances($itemLevelIssues, MerchantCenterItemIssueDTO::class, 'itemLevelIssues');
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'product_name' => $this->productName,
            'destination_statuses' => $this->destinationStatuses,
            'item_level_issues' => $this->itemLevelIssues,
            'creation_date' => $this->creationDate,
            'last_update_date' => $this->lastUpdateDate,
            'google_expiration_date' => $this->googleExpirationDate,
            'base64_encoded_name' => $this->base64EncodedName,
        ];
    }
}
