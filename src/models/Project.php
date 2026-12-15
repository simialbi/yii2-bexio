<?php

namespace simialbi\bexio\models;

use simialbi\bexio\BexioException;

/**
 * A project (`pr_project`).
 *
 * @property-read Milestone[] $milestones
 * @property-read WorkPackage[] $workPackages
 */
class Project extends Model
{
    public $uuid;
    public $nr;
    public $document_nr;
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
    public static function endpoint(array $scope = []): string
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
            [['name', 'comment', 'document_nr'], 'string'],
            [['pr_invoice_type_amount', 'pr_budget_type_amount'], 'number'],
            [['start_date', 'end_date'], 'date', 'format' => 'php:Y-m-d'],
            [['name', 'contact_id', 'pr_state_id', 'pr_project_type_id', 'user_id'], 'required'],
        ];
    }

    /**
     * Archive the project.
     *
     * @throws BexioException
     */
    public function archive(): bool
    {
        return $this->successAction('archive');
    }

    /**
     * Unarchive (reactivate) the project.
     *
     * @throws BexioException
     */
    public function unarchive(): bool
    {
        return $this->successAction('reactivate');
    }

    /**
     * @return Milestone[]
     * @throws BexioException
     */
    public function getMilestones(): array
    {
        return iterator_to_array(Milestone::each(scope: ['project_id' => $this->id]), false);
    }

    /**
     * @return WorkPackage[]
     * @throws BexioException
     */
    public function getWorkPackages(): array
    {
        return iterator_to_array(WorkPackage::each(scope: ['project_id' => $this->id]), false);
    }

    /**
     * Create a milestone in this project (not saved).
     */
    public function createMilestone(array $attributes = []): Milestone
    {
        return new Milestone(['project_id' => $this->id] + $attributes);
    }

    /**
     * Create a work package in this project (not saved).
     */
    public function createWorkPackage(array $attributes = []): WorkPackage
    {
        return new WorkPackage(['project_id' => $this->id] + $attributes);
    }
}
