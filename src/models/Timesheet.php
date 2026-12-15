<?php

namespace simialbi\bexio\models;

/**
 * A timesheet entry.
 */
class Timesheet extends Model
{
    public $user_id;
    public $status_id;
    public $client_service_id;
    public $text;
    public $allowable_bill;
    public $charge;
    public $contact_id;
    public $sub_contact_id;
    public $pr_project_id;
    public $pr_package_id;
    public $pr_milestone_id;
    public $travel_time;
    public $travel_charge;
    public $travel_distance;
    public $estimated_time;
    public $date;
    public $duration;
    public $running;
    /** @var array|null */
    public $tracking;

    /**
     * {@inheritDoc}
     */
    public static function endpoint(array $scope = []): string
    {
        return '/2.0/timesheet';
    }

    /**
     * {@inheritDoc}
     */
    public static function readOnlyAttributes(): array
    {
        return array_merge(parent::readOnlyAttributes(), ['running']);
    }

    /**
     * {@inheritDoc}
     */
    public function rules(): array
    {
        return [
            [['id', 'user_id', 'status_id', 'client_service_id', 'contact_id', 'sub_contact_id', 'pr_project_id',
                'pr_package_id', 'pr_milestone_id'], 'integer'],
            ['text', 'string'],
            [['allowable_bill'], 'boolean'],
            [['charge', 'travel_time', 'travel_charge', 'travel_distance'], 'number'],
            ['date', 'date', 'format' => 'php:Y-m-d'],
            ['tracking', 'safe'],
            [['user_id', 'client_service_id', 'allowable_bill'], 'required'],
        ];
    }
}
