<?php

namespace simialbi\bexio\models;

/**
 * An invoice (`kb_invoice`).
 */
class Invoice extends Document
{
    public const STATUS_DRAFT = 7;
    public const STATUS_PENDING = 8;
    public const STATUS_PAID = 9;
    public const STATUS_PARTIAL = 16;
    public const STATUS_CANCELED = 19;
    public const STATUS_UNPAID = 31;

    public $reference;
    public $is_valid_to;
    public $total_received_payments;
    public $total_credit_vouchers;
    public $total_remaining_payments;
    public $esr_id;
    public $qr_invoice_id;

    /**
     * {@inheritDoc}
     */
    public static function endpoint(array $scope = []): string
    {
        return '/2.0/kb_invoice';
    }

    /**
     * {@inheritDoc}
     */
    public static function readOnlyAttributes(): array
    {
        return array_merge(parent::readOnlyAttributes(), [
            'total_received_payments', 'total_credit_vouchers', 'total_remaining_payments', 'esr_id', 'qr_invoice_id'
        ]);
    }

    /**
     * {@inheritDoc}
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            ['is_valid_to', 'date', 'format' => 'php:Y-m-d'],
            ['reference', 'string'],
        ]);
    }
}
