<?php

namespace simialbi\bexio\models;

use simialbi\bexio\BexioException;
use simialbi\bexio\Module;
use Yii;
use yii\base\InvalidConfigException;
use yii\base\ModelEvent;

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
 * Properties are intentionally declared untyped: the API returns numbers as strings or ints inconsistently, and
 * unset properties must not throw on access.
 *
 * @property int|null $id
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
     * @var int|null Primary key
     */
    public $id;

    /**
     * Endpoint relative to the API base url, e.g. `/2.0/contact`.
     */
    abstract public static function endpoint(): string;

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
     */
    public static function populate(array $data): static
    {
        $model = new static();
        $model->setAttributes($data, false);

        return $model;
    }

    /**
     * Find a single record.
     *
     * @return static|null `null` if bexio answers 404
     * @throws BexioException on any other failure
     */
    public static function findOne(int|string $id): ?static
    {
        try {
            return static::populate(static::getModule()->request('GET', static::endpoint() . "/$id"));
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
     * @param int $limit Page size (bexio allows up to 2000)
     * @param int $offset
     * @param array $query Additional query parameters (e.g. `order_by`)
     *
     * @return static[]
     * @throws BexioException
     */
    public static function findAll(int $limit = 500, int $offset = 0, array $query = []): array
    {
        $data = static::getModule()->request(
            'GET',
            static::endpoint(),
            null,
            ['limit' => $limit, 'offset' => $offset] + $query
        );

        return array_map([static::class, 'populate'], $data);
    }

    /**
     * Iterate over all records, fetching page by page.
     *
     * @return \Generator<static>
     * @throws BexioException
     */
    public static function each(int $pageSize = 500): \Generator
    {
        $offset = 0;
        do {
            $page = static::findAll($pageSize, $offset);
            yield from $page;
            $offset += $pageSize;
        } while (count($page) === $pageSize);
    }

    /**
     * Search records via `<endpoint>/search`.
     *
     * @param array $criteria Either `['field' => 'value']` (all combined with `$operator`) or a ready list of
     * `['field' => ..., 'value' => ..., 'criteria' => ...]` items.
     * @param string $operator Operator for the shorthand form, e.g. `=`, `like`, `>`, `in`.
     *
     * @return static[]
     * @throws BexioException
     */
    public static function search(array $criteria, string $operator = '=', int $limit = 500, int $offset = 0): array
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

    public function getIsNewRecord(): bool
    {
        return empty($this->id);
    }

    /**
     * Payload sent on create/update: non-null, non-read-only attributes.
     */
    public function getPayload(): array
    {
        $data = array_diff_key($this->getAttributes(), array_flip(static::readOnlyAttributes()));

        return array_filter($data, static fn($value) => $value !== null);
    }

    /**
     * Validates and creates or updates the record. On API errors the message is added to the model errors.
     */
    public function save(bool $runValidation = true): bool
    {
        if ($runValidation && !$this->validate()) {
            return false;
        }

        try {
            $module = static::getModule();
            $data = $this->getIsNewRecord()
                ? $module->request('POST', static::endpoint(), $this->getPayload())
                : $module->request(static::updateMethod(), static::endpoint() . "/$this->id", $this->getPayload());
        } catch (BexioException $e) {
            Yii::warning($e->getMessage(), __METHOD__);
            $this->addError('id', $e->getMessage());

            return false;
        }
        $this->setAttributes($data, false);

        return true;
    }

    /**
     * Deletes the record.
     */
    public function delete(): bool
    {
        if ($this->getIsNewRecord() || !$this->beforeDelete()) {
            return false;
        }

        try {
            static::getModule()->request('DELETE', static::endpoint() . "/$this->id");
        } catch (BexioException $e) {
            Yii::warning($e->getMessage(), __METHOD__);
            $this->addError('id', $e->getMessage());

            return false;
        }
        $this->afterDelete();

        return true;
    }

    public function beforeDelete(): bool
    {
        $event = new ModelEvent();
        $this->trigger(self::EVENT_BEFORE_DELETE, $event);

        return $event->isValid;
    }

    public function afterDelete(): void
    {
        $this->trigger(self::EVENT_AFTER_DELETE);
    }
}
