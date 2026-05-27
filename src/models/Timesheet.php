<?php

namespace simialbi\bexio\models;

use simialbi\bexio\Module;

/**
 * @property-read User $user
 * @property-read Contact $contact
 */
class Timesheet extends Model
{
    public ?int $id;
    public int $user_id;
    public ?int $status_id;
    public int $client_service_id;
    public ?string $text;
    public ?bool $allowable_bill;
    public ?float $charge;
    public ?int $contact_id;
    public ?int $sub_contact_id;
    public ?int $pr_project_id;
    public ?int $pr_package_id;
    public ?int $pr_milestone_id;
    public ?float $travel_time;
    public ?float $travel_charge;
    public ?float $travel_distance;
    public ?string $estimated_time;
    public string $date;
    public ?string $duration;
    public ?bool $running;
    public ?array $tracking;
    private Contact $_contact;

    /**
     * {@inheritDoc}
     */
    public static function tableName(): string
    {
        return '/2.0/timesheet';
    }

    /**
     * {@inheritDoc}
     */
    public function rules(): array
    {
        return [
            [['id', 'user_id', 'status_id', 'client_service_id', 'contact_id', 'sub_contact_id', 'pr_project_id', 'pr_package_id', 'pr_milestone_id'], 'integer'],
            [['text', 'estimated_time', 'date', 'duration'], 'string'],
            [['allowable_bill', 'running'], 'boolean'],
            [['charge', 'travel_time', 'travel_charge', 'travel_distance'], 'number'],
            ['tracking', 'safe'],

            [['user_id', 'client_service_id', 'date'], 'required']
        ];
    }

    /**
     * Get associated user
     *
     * @return ?User
     */
    public function getUser(): ?User
    {
        return Module::getInstance()->getUser($this->user_id);
    }

    /**
     * Get associated contact
     *
     * @return ?Contact
     */
    public function getContact(): ?Contact
    {
        if (isset($this->_contact)) {
            return $this->_contact;
        }
        if ($this->contact_id === null) {
            return null;
        }
        // TODO: Handle archived contacts
        $this->_contact = Module::getInstance()->getContact($this->contact_id);

        return $this->_contact;
    }
}
