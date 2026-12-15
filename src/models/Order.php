<?php

namespace simialbi\bexio\models;

use simialbi\bexio\BexioException;

/**
 * An order (`kb_order`).
 */
class Order extends Document
{
    public const STATUS_PENDING = 5;
    public const STATUS_DONE = 6;
    public const STATUS_PARTIAL = 15;
    public const STATUS_CANCELED = 21;

    public $is_recurring;

    /**
     * {@inheritDoc}
     */
    public static function endpoint(array $scope = []): string
    {
        return '/2.0/kb_order';
    }

    /**
     * Create a delivery from this order.
     *
     * @param array|null $positions Positions to take over (all if omitted)
     *
     * @throws BexioException
     */
    public function createDelivery(?array $positions = null): Delivery
    {
        return Delivery::populate($this->action('POST', 'delivery', $positions === null ? [] : ['positions' => $positions]));
    }

    /**
     * Create an invoice from this order.
     *
     * @param array|null $positions Positions to take over (all if omitted)
     *
     * @throws BexioException
     */
    public function createInvoice(?array $positions = null): Invoice
    {
        return Invoice::populate($this->action('POST', 'invoice', $positions === null ? [] : ['positions' => $positions]));
    }

    /**
     * Get the PDF.
     *
     * @return array `name`, `size`, `mime` and base64 encoded `content`
     * @throws BexioException
     */
    public function pdf(): array
    {
        return $this->action('GET', 'pdf');
    }
}
