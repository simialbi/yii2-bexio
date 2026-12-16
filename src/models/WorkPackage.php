<?php

namespace simialbi\bexio\models;

use yii\base\InvalidArgumentException;

/**
 * A work package of a project. Always needs the project: `WorkPackage::findAll(scope: ['project_id' => 5])` or
 * [[Project::getWorkPackages()]].
 */
class WorkPackage extends Model
{
    public $project_id;
    public $name;
    public $spent_time_in_hours;
    public $estimated_time_in_hours;
    public $comment;
    public $pr_milestone_id;

    /**
     * {@inheritDoc}
     */
    public static function endpoint(array $scope = []): string
    {
        $projectId = $scope['project_id'] ?? throw new InvalidArgumentException('A project_id is required.');

        return "/3.0/projects/$projectId/packages";
    }

    /**
     * {@inheritDoc}
     */
    public static function scopeAttributes(): array
    {
        return ['project_id'];
    }

    /**
     * {@inheritDoc}
     */
    public static function updateMethod(): string
    {
        return 'PATCH';
    }

    /**
     * {@inheritDoc}
     */
    public function rules(): array
    {
        return [
            [['id', 'project_id', 'pr_milestone_id'], 'integer'],
            [['name', 'comment'], 'string'],
            [['spent_time_in_hours', 'estimated_time_in_hours'], 'number'],
            [['project_id', 'name'], 'required'],
        ];
    }

    public function getProject(): ?Project
    {
        return $this->project_id ? Project::findOne($this->project_id) : null;
    }

    public function getMilestone(): ?Milestone
    {
        return $this->pr_milestone_id
            ? Milestone::findOne($this->pr_milestone_id, ['project_id' => $this->project_id])
            : null;
    }
}
