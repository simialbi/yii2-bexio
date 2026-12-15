<?php

namespace simialbi\bexio\models;

/**
 * A language. Read only in the bexio API (`save()`/`delete()` will fail).
 */
class Language extends Model
{
    public $name;
    public $decimal_point;
    public $thousands_separator;
    public $date_format_id;
    public $date_format;
    public $iso_639_1;

    /**
     * {@inheritDoc}
     */
    public static function endpoint(array $scope = []): string
    {
        return '/2.0/language';
    }

    /**
     * {@inheritDoc}
     */
    public function rules(): array
    {
        return [
            [['id', 'date_format_id'], 'integer'],
            [['name', 'decimal_point', 'thousands_separator', 'date_format', 'iso_639_1'], 'string'],
        ];
    }
}
