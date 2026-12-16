<?php

namespace simialbi\bexio\models;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;
use simialbi\bexio\BexioException;
use Yii;

/**
 * A contact (company or person).
 *
 * @property-read Salutation|null $salutation
 * @property-read Title|null $title
 * @property-read Country|null $country
 * @property-read Language|null $language
 * @property-read User|null $user
 * @property-read User|null $owner
 * @property-read Offer[] $offers
 * @property-read Invoice[] $invoices
 * @property-read Project[] $projects
 */
class Contact extends Model
{
    public const TYPE_COMPANY = 1;
    public const TYPE_PERSON = 2;

    public $nr;
    public $contact_type_id = self::TYPE_COMPANY;
    public $name_1;
    public $name_2;
    public $salutation_id;
    public $salutation_form;
    public $title_id;
    public $address;
    public $birthday;
    public $street_name;
    public $house_number;
    public $address_addition;
    public $postcode;
    public $city;
    public $country_id;
    public $mail;
    public $mail_second;
    public $phone_fixed;
    public $phone_fixed_second;
    public $phone_mobile;
    public $fax;
    public $url;
    public $skype_name;
    public $remarks;
    public $language_id;
    public $contact_group_ids;
    public $contact_branch_ids;
    public $user_id;
    public $owner_id;
    public $updated_at;

    /**
     * {@inheritDoc}
     */
    public static function endpoint(array $scope = []): string
    {
        return '/2.0/contact';
    }

    /**
     * {@inheritDoc}
     */
    public static function readOnlyAttributes(): array
    {
        return array_merge(parent::readOnlyAttributes(), ['address', 'profile_image']);
    }

    /**
     * {@inheritDoc}
     */
    public function rules(): array
    {
        return [
            [['id', 'salutation_id', 'title_id', 'country_id', 'language_id', 'user_id', 'owner_id'], 'integer'],
            ['contact_type_id', 'in', 'range' => [self::TYPE_COMPANY, self::TYPE_PERSON]],
            [['nr', 'name_1', 'name_2', 'salutation_form', 'street_name', 'house_number', 'address_addition',
                'postcode', 'city', 'url', 'skype_name', 'remarks', 'contact_group_ids', 'contact_branch_ids'],
                'string'],
            ['birthday', 'date', 'format' => 'php:Y-m-d'],
            [['mail', 'mail_second'], 'email'],
            [['phone_fixed', 'phone_fixed_second', 'phone_mobile', 'fax'], 'filter', 'skipOnEmpty' => true,
                'filter' => [$this, 'normalizePhone']],
            [['name_1', 'contact_type_id', 'user_id', 'owner_id'], 'required'],
        ];
    }

    /**
     * Format a phone number internationally, based on the application language's region. Unparseable values are
     * returned unchanged.
     */
    public function normalizePhone(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            $parts = explode('-', Yii::$app->language);
            $region = count($parts) > 1 ? $parts[1] : strtoupper($parts[0]);
            $util = PhoneNumberUtil::getInstance();

            return $util->format($util->parse($value, $region), PhoneNumberFormat::INTERNATIONAL);
        } catch (NumberParseException) {
            return $value;
        }
    }

    public function getSalutation(): ?Salutation
    {
        return $this->salutation_id ? Salutation::findOne($this->salutation_id) : null;
    }

    public function getTitle(): ?Title
    {
        return $this->title_id ? Title::findOne($this->title_id) : null;
    }

    public function getCountry(): ?Country
    {
        return $this->country_id ? Country::findOne($this->country_id) : null;
    }

    public function getLanguage(): ?Language
    {
        return $this->language_id ? Language::findOne($this->language_id) : null;
    }

    public function getUser(): ?User
    {
        return $this->user_id ? User::findOne($this->user_id) : null;
    }

    public function getOwner(): ?User
    {
        return $this->owner_id ? User::findOne($this->owner_id) : null;
    }

    /**
     * @return Offer[]
     * @throws BexioException
     */
    public function getOffers(): array
    {
        return Offer::search(['contact_id' => $this->id]);
    }

    /**
     * @return Invoice[]
     * @throws BexioException
     */
    public function getInvoices(): array
    {
        return Invoice::search(['contact_id' => $this->id]);
    }

    /**
     * @return Project[]
     * @throws BexioException
     */
    public function getProjects(): array
    {
        return Project::search(['contact_id' => $this->id]);
    }
}
