<?php

namespace simialbi\bexio\models;

/**
 */
class Title extends Model
{
    /**
     * {@inheritDoc}
     */
    public static function tableName(): string
    {
        return '/2.0/title';
    }

    public ?int $id;
    public string $name;

    /**
     * {@inheritDoc}
     */
    public function rules(): array
    {
        return [
            ['id', 'integer'],
            ['name', 'string', 'max' => 255],

            ['name', 'required']
        ];
    }
}
