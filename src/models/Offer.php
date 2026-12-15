<?php

namespace simialbi\bexio\models;

/**
 * A quote (called "offer" / `kb_offer` in the bexio API).
 */
class Offer extends Document
{
    public $is_valid_until;

    /**
     * {@inheritDoc}
     */
    public static function endpoint(): string
    {
        return '/2.0/kb_offer';
    }

    /**
     * {@inheritDoc}
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            ['is_valid_until', 'date', 'format' => 'php:Y-m-d'],
        ]);
    }
}
