<?php

namespace simialbi\bexio\models;

/**
 * @property-read string $name
 */
class User extends Model
{
    public ?int $id;
    public ?string $salutation_type;
    public ?string $email;
    public ?string $firstname;
    public ?string $lastname;
    public bool $is_superadmin = false;
    public bool $is_accountant = false;

    /**
     * {@inheritDoc}
     */
    public static function tableName(): string
    {
        return '/3.0/users';
    }

    /**
     * {@inheritDoc}
     */
    public function rules(): array
    {
        return [
            [['id'], 'integer'],
            [['firstname', 'lastname', 'salutation_type'], 'string'],
            ['email', 'email', 'enableIDN' => function_exists('idn_to_ascii')],
            [['is_accountant', 'is_superadmin'], 'boolean'],
            ['is_accountant', 'default', 'value' => false],
            ['is_superadmin', 'default', 'value' => false],

            [['email', 'firstname', 'lastname', 'is_accountant', 'is_superadmin'], 'required']
        ];
    }

    /**
     * Get full name
     *
     * @return string
     */
    public function getName(): string
    {
        return trim($this->firstname . ' ' . $this->lastname);
    }
}
