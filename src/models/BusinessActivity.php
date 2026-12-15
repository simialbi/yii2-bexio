<?php

namespace simialbi\bexio\models;

/**
 * A business activity (`client_service`).
 */
class BusinessActivity extends Model
{
    public $name;
    public $default_is_billable;
    public $default_price_per_hour;
    public $account_id;

    /**
     * {@inheritDoc}
     */
    public static function endpoint(array $scope = []): string
    {
        return '/2.0/client_service';
    }

    /**
     * {@inheritDoc}
     */
    public function rules(): array
    {
        return [
            [['id', 'account_id'], 'integer'],
            ['name', 'string'],
            ['default_is_billable', 'boolean'],
            ['default_price_per_hour', 'number'],
            [['name', 'default_is_billable'], 'required'],
        ];
    }
}
