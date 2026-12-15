<?php

namespace simialbi\bexio\models;

/**
 * An invoice (`kb_invoice`).
 */
class Invoice extends Document
{
    public $is_valid_to;
    public $total_received_payments;
    public $total_credit_vouchers;
    public $total_remaining_payments;

    /**
     * {@inheritDoc}
     */
    public static function endpoint(): string
    {
        return '/2.0/kb_invoice';
    }

    /**
     * {@inheritDoc}
     */
    public static function readOnlyAttributes(): array
    {
        return array_merge(parent::readOnlyAttributes(), [
            'total_received_payments', 'total_credit_vouchers', 'total_remaining_payments'
        ]);
    }

    /**
     * {@inheritDoc}
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            ['is_valid_to', 'date', 'format' => 'php:Y-m-d'],
        ]);
    }
}
