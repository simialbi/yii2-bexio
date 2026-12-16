<?php

namespace simialbi\bexio\models;

/**
 * An employee (`/4.0/payroll/employees`).
 *
 * The API lists the active employees without paging, has no delete and its update (PATCH) answers with no content.
 * Ids are UUIDs.
 */
class Employee extends Model
{
    public $first_name;
    public $last_name;
    public $date_of_birth;
    public $ahv_number;
    public $gender;
    public $nationality;
    public $stay_permit_category;
    public $language;
    public $marital_status;
    public $email;
    public $phone_number;
    public $personal_number;
    public $iban;
    /** @var array|null `street_name`, `house_number`, `zip_code`, `city`, `country` (ISO alpha-2), ... */
    public $address;
    /** @var int|null Write only: the yearly vacation days. Read the value back as [[annual_vacation_days_total]]. */
    public $annual_vacation_days;
    public $annual_vacation_days_total;
    public $annual_vacation_days_used;
    public $annual_vacation_days_left;
    public $hours_per_week;
    public $employment_level;
    public $effective_working_hours_per_week;

    /**
     * {@inheritDoc}
     */
    public static function endpoint(array $scope = []): string
    {
        return '/4.0/payroll/employees';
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
    public static function isPaginated(): bool
    {
        return false;
    }

    /**
     * {@inheritDoc}
     */
    protected static function extractList(array $response): array
    {
        return $response['data'] ?? [];
    }

    /**
     * {@inheritDoc}
     */
    public static function readOnlyAttributes(): array
    {
        return [
            'id', 'stay_permit_category', 'annual_vacation_days_total', 'annual_vacation_days_used',
            'annual_vacation_days_left', 'hours_per_week', 'employment_level', 'effective_working_hours_per_week',
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function rules(): array
    {
        return [
            [['first_name', 'last_name', 'ahv_number', 'nationality', 'personal_number', 'iban', 'phone_number'],
                'string'],
            ['email', 'email'],
            ['date_of_birth', 'date', 'format' => 'php:Y-m-d'],
            ['gender', 'in', 'range' => ['male', 'female']],
            ['language', 'in', 'range' => ['de', 'it', 'fr', 'en']],
            ['marital_status', 'in', 'range' => [
                'unknown', 'single', 'married', 'separated', 'registered_partnership', 'partnership_dissolved_by_law',
                'partnership_dissolved_by_death', 'partnership_dissolved_by_declaration_of_lost', 'widowed', 'divorced',
            ]],
            ['annual_vacation_days', 'integer'],
            ['address', 'safe'],
            ['ahv_number', 'required'],
        ];
    }

    /**
     * Employees can't be deleted via the API.
     */
    public function delete(): bool
    {
        $this->addError('id', 'bexio does not support deleting employees.');

        return false;
    }

    public function getFullName(): string
    {
        return trim("$this->first_name $this->last_name");
    }
}
