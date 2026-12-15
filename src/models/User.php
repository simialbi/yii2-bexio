<?php

namespace simialbi\bexio\models;

use simialbi\bexio\BexioException;

/**
 * A bexio user (`/3.0/users`). Read only.
 */
class User extends Model
{
    public $salutation_type;
    public $firstname;
    public $lastname;
    public $email;
    public $is_superadmin;
    public $is_accountant;

    /**
     * {@inheritDoc}
     */
    public static function endpoint(array $scope = []): string
    {
        return '/3.0/users';
    }

    /**
     * The user the current token belongs to.
     *
     * @throws BexioException
     */
    public static function me(): static
    {
        return static::populate(static::getModule()->request('GET', static::endpoint() . '/me'));
    }

    /**
     * {@inheritDoc}
     */
    public function rules(): array
    {
        return [
            ['id', 'integer'],
            [['salutation_type', 'firstname', 'lastname'], 'string'],
            ['email', 'email'],
            [['is_superadmin', 'is_accountant'], 'boolean'],
        ];
    }
}
