<?php

namespace simialbi\bexio\models;

class Country extends Model
{
    public $name;
    public $name_short;
    public $iso3166_alpha2;

    /**
     * {@inheritDoc}
     */
    public static function endpoint(array $scope = []): string
    {
        return '/2.0/country';
    }

    /**
     * {@inheritDoc}
     */
    public function rules(): array
    {
        return [
            ['id', 'integer'],
            ['name', 'string', 'max' => 255],
            [['name_short', 'iso3166_alpha2'], 'string', 'max' => 2],
            [['name', 'name_short', 'iso3166_alpha2'], 'required'],
        ];
    }
}
