<?php

namespace simialbi\bexio\models;

use simialbi\bexio\BexioException;

/**
 * A delivery note (`kb_delivery`).
 *
 * bexio only lets you list, fetch and issue deliveries. Create them with [[Order::createDelivery()]]. There is no
 * search endpoint for deliveries.
 */
class Delivery extends Document
{
    public const STATUS_DRAFT = 10;
    public const STATUS_DONE = 18;
    public const STATUS_CANCELED = 20;

    /**
     * {@inheritDoc}
     */
    public static function endpoint(array $scope = []): string
    {
        return '/2.0/kb_delivery';
    }

    /**
     * @throws BexioException
     */
    public function issue(): bool
    {
        return $this->successAction('issue');
    }
}
