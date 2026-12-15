<?php

namespace simialbi\bexio\models;

use yii\base\InvalidArgumentException;

/**
 * A milestone of a project. Always needs the project: `Milestone::findAll(scope: ['project_id' => 5])` or
 * [[Project::getMilestones()]].
 */
class Milestone extends Model
{
    public $project_id;
    public $name;
    public $end_date;
    public $comment;
    public $parent_milestone_id;

    /**
     * {@inheritDoc}
     */
    public static function endpoint(array $scope = []): string
    {
        $projectId = $scope['project_id'] ?? throw new InvalidArgumentException('A project_id is required.');

        return "/3.0/projects/$projectId/milestones";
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
            [['id', 'project_id', 'parent_milestone_id'], 'integer'],
            [['name', 'comment'], 'string'],
            ['end_date', 'date', 'format' => 'php:Y-m-d'],
            [['project_id', 'name'], 'required'],
        ];
    }

    public function getProject(): ?Project
    {
        return $this->project_id ? Project::findOne($this->project_id) : null;
    }
}
