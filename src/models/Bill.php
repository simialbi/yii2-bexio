<?php

namespace simialbi\bexio\models;

use simialbi\bexio\BexioException;
use yii\base\InvalidArgumentException;

/**
 * A purchase bill (`/4.0/purchase/bills`).
 *
 * Differences to the older endpoints: ids are UUIDs, lists are paged by page (so `$offset` must be a multiple of
 * `$limit`), updates use PUT and there is no search endpoint. Use filters of the list endpoint instead:
 *
 * ```php
 * Bill::findAll(100, 0, ['status' => 'TODO', 'supplier_id' => 12]);
 * ```
 */
class Bill extends Model
{
    public const STATUS_DRAFT = 'DRAFT';
    public const STATUS_BOOKED = 'BOOKED';
    public const STATUS_PAID = 'PAID';

    public $document_no;
    public $title;
    public $status;
    public $firstname_suffix;
    public $lastname_company;
    public $vendor;
    public $created_at;
    public $supplier_id;
    public $vendor_ref;
    public $pending_amount;
    public $amount_man;
    public $amount_calc;
    public $net;
    public $gross;
    public $manual_amount = false;
    public $contact_partner_id;
    public $bill_date;
    public $due_date;
    public $currency_code;
    public $exchange_rate;
    public $base_currency_code;
    public $base_currency_amount;
    public $item_net;
    public $split_into_line_items;
    public $purchase_order_id;
    public $overdue;
    public $qr_bill_information;
    public $average_exchange_rate_enabled;
    public $booking_account_ids;
    /** @var array|null `lastname_company` and `type` are required; see the bexio docs for the other keys */
    public $address;
    /** @var array[]|null `position` and `amount` are required per line */
    public $line_items;
    /** @var array[] */
    public $discounts = [];
    /** @var array|null */
    public $payment;
    /** @var string[] */
    public $attachment_ids = [];

    /**
     * {@inheritDoc}
     */
    public static function endpoint(array $scope = []): string
    {
        return '/4.0/purchase/bills';
    }

    /**
     * {@inheritDoc}
     */
    public static function updateMethod(): string
    {
        return 'PUT';
    }

    /**
     * {@inheritDoc}
     */
    public static function readOnlyAttributes(): array
    {
        return [
            'id', 'status', 'firstname_suffix', 'lastname_company', 'vendor', 'created_at', 'pending_amount', 'net',
            'gross', 'base_currency_code', 'overdue', 'average_exchange_rate_enabled', 'booking_account_ids',
        ];
    }

    /**
     * {@inheritDoc}
     */
    protected static function pagingQuery(int $limit, int $offset): array
    {
        if ($offset % $limit !== 0) {
            throw new InvalidArgumentException('Bills are paged by page: $offset must be a multiple of $limit.');
        }

        return ['limit' => $limit, 'page' => intdiv($offset, $limit) + 1];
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
    public function getPayload(): array
    {
        $payload = parent::getPayload();
        // The create and update bodies differ in these fields
        $exclude = $this->getIsNewRecord()
            ? ['document_no', 'split_into_line_items']
            : ['purchase_order_id', 'qr_bill_information'];

        return array_diff_key($payload, array_flip($exclude));
    }

    /**
     * {@inheritDoc}
     */
    public function rules(): array
    {
        return [
            [['supplier_id', 'contact_partner_id', 'purchase_order_id'], 'integer'],
            [['document_no', 'title', 'vendor_ref', 'currency_code', 'qr_bill_information'], 'string'],
            [['amount_man', 'amount_calc', 'exchange_rate', 'base_currency_amount'], 'number'],
            [['manual_amount', 'item_net', 'split_into_line_items'], 'boolean'],
            [['bill_date', 'due_date'], 'date', 'format' => 'php:Y-m-d'],
            [['address', 'line_items', 'discounts', 'payment', 'attachment_ids'], 'safe'],
            [['supplier_id', 'contact_partner_id', 'currency_code', 'address', 'bill_date', 'due_date',
                'manual_amount', 'item_net', 'line_items'], 'required'],
        ];
    }

    /**
     * Book the bill.
     *
     * @throws BexioException
     */
    public function book(): bool
    {
        return $this->changeStatus(self::STATUS_BOOKED);
    }

    /**
     * Turn a booked bill back into a draft.
     *
     * @throws BexioException
     */
    public function markAsDraft(): bool
    {
        return $this->changeStatus(self::STATUS_DRAFT);
    }

    /**
     * Duplicate the bill (the copy is returned, not saved locally).
     *
     * @throws BexioException
     */
    public function duplicate(): static
    {
        return static::populate($this->action('POST', 'actions', ['action' => 'DUPLICATE']));
    }

    /**
     * @throws BexioException
     */
    private function changeStatus(string $status): bool
    {
        $this->setAttributes($this->action('PUT', "bookings/$status"), false);

        return true;
    }
}
