<?php

namespace simialbi\bexio\models;

use simialbi\bexio\BexioException;
use simialbi\bexio\Module;
use Yii;
use yii\base\InvalidArgumentException;
use yii\base\InvalidConfigException;
use yii\base\ModelEvent;
use yii\httpclient\Exception;

/**
 * Base class for bexio resources.
 *
 * ```php
 * $contact = Contact::findOne(12);
 * $contacts = Contact::search(['name_1' => 'Muster'], 'like');
 *
 * $new = new Contact(['name_1' => 'ACME', 'user_id' => 1, 'owner_id' => 1]);
 * $new->save();
 * ```
 *
 * Resources which live below a parent (e.g. a project's milestones) take a *scope*, an array holding the parent
 * keys: `Milestone::findAll(scope: ['project_id' => 5])`. Instances remember their scope in the matching attribute.
 *
 * Properties are intentionally declared untyped: the API returns numbers as strings or ints inconsistently, and
 * unset properties must not throw on access.
 *
 * @property int|string|null $id
 * @property-read bool $isNewRecord
 */
abstract class Model extends \yii\base\Model
{
    /**
     * @event ModelEvent triggered before deleting; set [[ModelEvent::isValid]] to `false` to cancel.
     */
    public const EVENT_BEFORE_DELETE = 'beforeDelete';
    /**
     * @event \yii\base\Event triggered after deleting.
     */
    public const EVENT_AFTER_DELETE = 'afterDelete';

    /**
     * @var int|string|null Primary key
     */
    public $id;

    /**
     * Endpoint relative to the API base url, e.g. `/2.0/contact`.
     *
     * @param array $scope Parent keys for nested resources
     */
    abstract public static function endpoint(array $scope = []): string;

    /**
     * Names of attributes which identify the parent of a nested resource (e.g. `project_id`). They are part of the
     * URL, not of the payload.
     *
     * @return string[]
     */
    public static function scopeAttributes(): array
    {
        return [];
    }

    /**
     * Attributes which are returned by the API but must not be sent back on save.
     *
     * @return string[]
     */
    public static function readOnlyAttributes(): array
    {
        return ['id', 'updated_at'];
    }

    /**
     * HTTP method used to update an existing record.
     */
    public static function updateMethod(): string
    {
        return 'POST';
    }

    /**
     * Whether the list endpoint can be paged. If not, [[findAll()]] returns everything.
     */
    public static function isPaginated(): bool
    {
        return true;
    }

    /**
     * Query parameters selecting a page of a list.
     */
    protected static function pagingQuery(int $limit, int $offset): array
    {
        return ['limit' => $limit, 'offset' => $offset];
    }

    /**
     * Extracts the records from a list response (some APIs wrap them in a `data` envelope).
     */
    protected static function extractList(array $response): array
    {
        return $response;
    }

    /**
     * @throws InvalidConfigException
     */
    public static function getModule(): Module
    {
        $module = Module::getInstance() ?? Yii::$app->getModule('bexio');
        if (!$module instanceof Module) {
            throw new InvalidConfigException('The "bexio" module is not configured.');
        }

        return $module;
    }

    /**
     * Create a populated instance from an API payload.
     *
     * @param array $data API data
     * @param array $scope Parent keys to store on the instance
     */
    public static function populate(array $data, array $scope = []): static
    {
        $model = new static();
        $model->setAttributes($data + $scope, false);

        return $model;
    }

    /**
     * Find a single record.
     *
     * @return static|null `null` if bexio answers 404
     * @throws BexioException on any other failure
     */
    public static function findOne(int|string $id, array $scope = []): ?static
    {
        try {
            return static::populate(static::getModule()->request('GET', static::endpoint($scope) . "/$id"), $scope);
        } catch (BexioException $e) {
            if ($e->statusCode === 404) {
                return null;
            }
            throw $e;
        }
    }

    /**
     * List records.
     *
     * @param int $limit Page size
     * @param int $offset Records to skip
     * @param array $query Additional query parameters (e.g. `order_by`, or filters where the API has them)
     * @param array $scope Parent keys for nested resources
     *
     * @return static[]
     * @throws BexioException
     */
    public static function findAll(int $limit = 500, int $offset = 0, array $query = [], array $scope = []): array
    {
        $paging = static::isPaginated() ? static::pagingQuery($limit, $offset) : [];
        $data = static::extractList(
            static::getModule()->request('GET', static::endpoint($scope), null, $paging + $query)
        );

        return array_map(static fn(array $item) => static::populate($item, $scope), $data);
    }

    /**
     * Iterate over all records, fetching page by page.
     *
     * @return \Generator<static>
     * @throws BexioException
     */
    public static function each(int $pageSize = 500, array $scope = [], array $query = []): \Generator
    {
        if (!static::isPaginated()) {
            yield from static::findAll($pageSize, 0, $query, $scope);

            return;
        }

        $offset = 0;
        do {
            $page = static::findAll($pageSize, $offset, $query, $scope);
            yield from $page;
            $offset += $pageSize;
        } while (count($page) === $pageSize);
    }

    /**
     * Search records via `<endpoint>/search` (not available for every resource).
     *
     * @param array $criteria Either `['field' => 'value']` (all combined with `$operator`) or a ready list of
     * `['field' => ..., 'value' => ..., 'criteria' => ...]` items.
     * @param string $operator Operator for the shorthand form, e.g. `=`, `like`, `>`, `in`.
     * @param int $limit Maximum number of records to return.
     * @param int $offset Offset for the first record to return.
     *
     * @return static[]
     * @throws BexioException|Exception|InvalidConfigException
     */
    public static function search(array $criteria, string $operator = 'like', int $limit = 500, int $offset = 0): array
    {
        $payload = [];
        foreach ($criteria as $field => $value) {
            $payload[] = is_array($value) && isset($value['field'])
                ? $value
                : ['field' => $field, 'value' => $value, 'criteria' => $operator];
        }
        $data = static::getModule()->request(
            'POST',
            static::endpoint() . '/search',
            $payload,
            ['limit' => $limit, 'offset' => $offset]
        );

        return array_map([static::class, 'populate'], $data);
    }

    /**
     * Indicates whether this record is new and has not been assigned an identifier.
     *
     * @return bool True if the record is new, false otherwise.
     */
    public function getIsNewRecord(): bool
    {
        return empty($this->id);
    }

    /**
     * Parent keys of this record (see [[scopeAttributes()]]).
     *
     * @return array Parent keys of this record.
     */
    public function getScope(): array
    {
        $scope = [];
        foreach (static::scopeAttributes() as $name) {
            $scope[$name] = $this->$name;
        }

        return $scope;
    }

    /**
     * URL of this record. Requires a saved record.
     *
     * @return string URL of this record.
     * @throws InvalidArgumentException If the record has not been saved yet.
     */
    public function getUrl(): string
    {
        if ($this->getIsNewRecord()) {
            throw new InvalidArgumentException('The record has not been saved yet.');
        }

        return static::endpoint($this->getScope()) . "/$this->id";
    }

    /**
     * Payload sent on create/update: non-null attributes without read only and scope attributes.
     *
     * @return array Payload sent on create/update.
     */
    public function getPayload(): array
    {
        $exclude = array_flip(array_merge(static::readOnlyAttributes(), static::scopeAttributes()));
        $data = array_diff_key($this->getAttributes(), $exclude);

        return array_filter($data, static fn($value) => $value !== null);
    }

    /**
     * Validates and creates or updates the record. On API errors the message is added to the model errors.
     *
     * @param bool $runValidation Whether to run validation before saving.
     *
     * @return bool True if the record was successfully saved, false otherwise.
     * @throws InvalidConfigException|Exception|InvalidArgumentException If the record has not been saved yet.
     */
    public function save(bool $runValidation = true): bool
    {
        if ($runValidation && !$this->validate()) {
            return false;
        }

        try {
            $module = static::getModule();
            $data = $this->getIsNewRecord()
                ? $module->request('POST', static::endpoint($this->getScope()), $this->getPayload())
                : $module->request(static::updateMethod(), $this->getUrl(), $this->getPayload());
        } catch (BexioException $e) {
            Yii::warning($e->getMessage(), __METHOD__);
            $this->addError('id', $e->getMessage());

            return false;
        }
        $this->setAttributes($data, false);

        return true;
    }

    /**
     * Reloads the attributes from the API (e.g. to get the new status after an action).
     *
     * @throws BexioException
     */
    public function refresh(): bool
    {
        $data = static::getModule()->request('GET', $this->getUrl());
        $this->setAttributes($data, false);

        return true;
    }

    /**
     * Calls a sub-resource of this record, e.g. `$this->action('POST', 'issue')`.
     *
     * @param string $method HTTP method
     * @param string $path Path below the record URL
     * @param array|null $data JSON body
     *
     * @return array Response data
     * @throws BexioException
     */
    protected function action(string $method, string $path, ?array $data = null): array
    {
        return static::getModule()->request($method, $this->getUrl() . "/$path", $data);
    }

    /**
     * Calls an action endpoint which answers `{"success": bool}`.
     *
     * @throws BexioException
     */
    protected function successAction(string $path, ?array $data = null): bool
    {
        return (bool)($this->action('POST', $path, $data)['success'] ?? false);
    }

    /**
     * Deletes the record.
     *
     * @return bool Whether the record was deleted successfully.
     * @throws Exception|InvalidConfigException
     */
    public function delete(): bool
    {
        if ($this->getIsNewRecord() || !$this->beforeDelete()) {
            return false;
        }

        try {
            static::getModule()->request('DELETE', $this->getUrl());
        } catch (BexioException $e) {
            Yii::warning($e->getMessage(), __METHOD__);
            $this->addError('id', $e->getMessage());

            return false;
        }
        $this->afterDelete();

        return true;
    }

    /**
     * Performs actions before the model is deleted.
     *
     * Triggers the before-delete event and returns whether the deletion should continue.
     *
     * @return bool Whether the deletion is allowed to proceed.
     */
    public function beforeDelete(): bool
    {
        $event = new ModelEvent();
        $this->trigger(self::EVENT_BEFORE_DELETE, $event);

        return $event->isValid;
    }

    /**
     * Performs post-deletion processing by triggering the after-delete event.
     *
     * @return void
     */
    public function afterDelete(): void
    {
        $this->trigger(self::EVENT_AFTER_DELETE);
    }
}
