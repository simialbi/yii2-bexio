<?php

namespace simialbi\bexio\models;

/**
 */
class BusinessActivity extends Model
{
    public ?int $id;
    public string $name;
    public ?bool $default_is_billable;
    public ?float $default_price_per_hour;
    public ?int $account_id;

    /**
     * {@inheritDoc}
     */
    public static function tableName(): string
    {
        return '/2.0/client/business_activity';
    }

    /**
     * {@inheritDoc}
     */
    public function rules(): array
    {
        return [
            [['id', 'account_id'], 'integer'],
            ['name', 'string', 'max' => 255],
            ['default_is_billable', 'boolean'],
            ['default_price_per_hour', 'number'],

            ['name', 'required']
        ];
    }
}
