<?php

namespace simialbi\bexio\models;

/**
 * @property-read string $name
 */
class User extends Model
{
    /**
     * {@inheritDoc}
     */
    public static function tableName(): string
    {
        return '/3.0/users';
    }

    public ?int $id;
    public ?string $email;
    public ?string $firstname;
    public ?string $lastname;
    public ?bool $is_active;

    /**
     * {@inheritDoc}
     */
    public function rules(): array
    {
        return [
            [['id'], 'integer'],
            [['email', 'firstname', 'lastname'], 'string'],
            [['is_active'], 'boolean'],

            [['email', 'firstname', 'lastname'], 'required']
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
