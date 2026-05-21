<?php

namespace simialbi\bexio\models;

use simialbi\bexio\Module;

/**
 * @property-read Contact $contact
 * @property-read User $user
 * @property-read Timesheet[] $timesheets
 */
class Project extends Model
{
    /**
     * {@inheritDoc}
     */
    public static function tableName(): string
    {
        return '/2.0/pr_project';
    }

    public ?int $id;
    public ?string $uuid;
    public ?string $nr;
    public string $name;
    public ?string $start_date;
    public ?string $end_date;
    public ?string $comment;
    public ?int $pr_state_id;
    public ?int $pr_project_type_id;
    public ?int $contact_id;
    public ?int $contact_sub_id;
    public ?int $pr_invoice_type_id;
    public ?string $pr_invoice_type_amount;
    public ?int $pr_budget_type_id;
    public ?string $pr_budget_type_amount;
    public int $user_id;

    /**
     * {@inheritDoc}
     */
    public function rules(): array
    {
        return [
            [['id', 'pr_state_id', 'pr_project_type_id', 'contact_id', 'contact_sub_id', 'pr_invoice_type_id', 'pr_budget_type_id', 'user_id'], 'integer'],
            [['uuid', 'nr', 'name', 'start_date', 'end_date', 'comment', 'pr_invoice_type_amount', 'pr_budget_type_amount'], 'string'],

            [['name', 'user_id'], 'required']
        ];
    }

    /**
     * Get associated contact
     *
     * @return ?Contact
     */
    public function getContact(): ?Contact
    {
        if ($this->contact_id === null) {
            return null;
        }
        return Module::getInstance()->getContact($this->contact_id);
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
     * Get associated timesheets
     *
     * @return Timesheet[]
     */
    public function getTimesheets(): array
    {
        return Module::getInstance()->searchTimesheet(null, null, null, null, $this->id);
    }
}
