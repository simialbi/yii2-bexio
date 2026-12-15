<?php

namespace simialbi\bexio\models;

class Title extends Model
{
    public $name;

    /**
     * {@inheritDoc}
     */
    public static function endpoint(array $scope = []): string
    {
        return '/2.0/title';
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
