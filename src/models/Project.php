<?php

namespace simialbi\bexio\models;

/**
 * A project (`pr_project`).
 */
class Project extends Model
{
    public $uuid;
    public $nr;
    public $name;
    public $start_date;
    public $end_date;
    public $comment;
    public $pr_state_id;
    public $pr_project_type_id;
    public $contact_id;
    public $contact_sub_id;
    public $pr_invoice_type_id;
    public $pr_invoice_type_amount;
    public $pr_budget_type_id;
    public $pr_budget_type_amount;
    public $user_id;

    /**
     * {@inheritDoc}
     */
    public static function endpoint(): string
    {
        return '/2.0/pr_project';
    }

    /**
     * {@inheritDoc}
     */
    public static function readOnlyAttributes(): array
    {
        return array_merge(parent::readOnlyAttributes(), ['uuid', 'nr']);
    }

    /**
     * {@inheritDoc}
     */
    public function rules(): array
    {
        return [
            [['id', 'pr_state_id', 'pr_project_type_id', 'contact_id', 'contact_sub_id', 'pr_invoice_type_id',
                'pr_budget_type_id', 'user_id'], 'integer'],
            [['name', 'comment'], 'string'],
            [['pr_invoice_type_amount', 'pr_budget_type_amount'], 'number'],
            [['start_date', 'end_date'], 'date', 'format' => 'php:Y-m-d'],
            [['name', 'contact_id', 'pr_state_id', 'pr_project_type_id', 'user_id'], 'required'],
        ];
    }
}
