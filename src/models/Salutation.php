<?php

namespace simialbi\bexio\models;

class Salutation extends Model
{
    public $name;

    /**
     * {@inheritDoc}
     */
    public static function endpoint(): string
    {
        return '/2.0/salutation';
    }

    /**
     * {@inheritDoc}
     */
    public function rules(): array
    {
        return [
            ['id', 'integer'],
            ['name', 'string', 'max' => 255],
            ['name', 'required'],
        ];
    }
}
