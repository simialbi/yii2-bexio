<?php

namespace simialbi\bexio\models;

/**
 * Shared base of sales documents (quotes, orders, deliveries, invoices).
 *
 * Fields the API doesn't know for a given document type simply stay `null` and are not sent.
 *
 * @property-read Contact|null $contact
 * @property-read User|null $user
 */
abstract class Document extends Model
{
    public const MWST_INCLUDING = 0;
    public const MWST_EXCLUDING = 1;
    public const MWST_EXEMPT = 2;

    public const ADDRESS_INVOICE = 0;
    public const ADDRESS_CUSTOM = 1;

    public $document_nr;
    public $title;
    public $contact_id;
    public $contact_sub_id;
    public $user_id;
    /** @var int|null Read only; use [[pr_project_id]] to assign a project */
    public $project_id;
    public $pr_project_id;
    public $logopaper_id;
    public $language_id;
    public $bank_account_id;
    public $currency_id;
    public $payment_type_id;
    public $header;
    public $footer;
    public $total_gross;
    public $total_net;
    public $total_taxes;
    public $total;
    public $total_rounding_difference;
    public $mwst_type;
    public $mwst_is_net;
    public $show_position_taxes;
    public $is_valid_from;
    public $contact_address;
    public $contact_address_manual;
    public $delivery_address_type;
    public $delivery_address;
    public $delivery_address_manual;
    public $kb_item_status_id;
    public $api_reference;
    public $viewed_by_client_at;
    public $template_slug;
    public $taxs;
    public $network_link;
    /** @var array[]|null Line items. Only sent on create. */
    public $positions;
    public $updated_at;

    /**
     * {@inheritDoc}
     */
    public static function readOnlyAttributes(): array
    {
        return [
            'id', 'updated_at', 'project_id', 'total_gross', 'total_net', 'total_taxes', 'total',
            'total_rounding_difference', 'contact_address', 'delivery_address', 'kb_item_status_id',
            'viewed_by_client_at', 'taxs', 'network_link', 'is_recurring', 'show_total',
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function getPayload(): array
    {
        $payload = parent::getPayload();
        if (!$this->getIsNewRecord()) {
            // positions can only be set on creation
            unset($payload['positions']);
        }

        return $payload;
    }

    /**
     * {@inheritDoc}
     */
    public function rules(): array
    {
        return [
            [['id', 'contact_id', 'contact_sub_id', 'user_id', 'pr_project_id', 'logopaper_id', 'language_id',
                'bank_account_id', 'currency_id', 'payment_type_id'], 'integer'],
            ['mwst_type', 'in', 'range' => [self::MWST_INCLUDING, self::MWST_EXCLUDING, self::MWST_EXEMPT]],
            ['delivery_address_type', 'in', 'range' => [self::ADDRESS_INVOICE, self::ADDRESS_CUSTOM]],
            [['document_nr', 'title', 'header', 'footer', 'api_reference', 'template_slug', 'contact_address_manual',
                'delivery_address_manual'], 'string'],
            [['mwst_is_net', 'show_position_taxes'], 'boolean'],
            ['is_valid_from', 'date', 'format' => 'php:Y-m-d'],
            ['positions', 'safe'],
        ];
    }

    public function getContact(): ?Contact
    {
        return $this->contact_id ? Contact::findOne($this->contact_id) : null;
    }

    public function getUser(): ?User
    {
        return $this->user_id ? User::findOne($this->user_id) : null;
    }
}
