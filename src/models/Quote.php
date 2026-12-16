<?php

namespace simialbi\bexio\models;

use simialbi\bexio\BexioException;

/**
 * A quote (`kb_offer`).
 *
 * Action methods return whether bexio reported success; call [[refresh()]] afterwards to see the new status.
 */
class Quote extends Document
{
    public const STATUS_DRAFT = 1;
    public const STATUS_PENDING = 2;
    public const STATUS_CONFIRMED = 3;
    public const STATUS_DECLINED = 4;

    public $is_valid_until;
    public $kb_terms_of_payment_template_id;
    public $show_total;

    /**
     * {@inheritDoc}
     */
    public static function endpoint(array $scope = []): string
    {
        return '/2.0/kb_offer';
    }

    /**
     * {@inheritDoc}
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            ['is_valid_until', 'date', 'format' => 'php:Y-m-d'],
            ['kb_terms_of_payment_template_id', 'integer'],
        ]);
    }

    /**
     * @throws BexioException
     */
    public function issue(): bool
    {
        return $this->successAction('issue');
    }

    /**
     * @throws BexioException
     */
    public function revertIssue(): bool
    {
        return $this->successAction('revertIssue');
    }

    /**
     * @throws BexioException
     */
    public function accept(): bool
    {
        return $this->successAction('accept');
    }

    /**
     * @throws BexioException
     */
    public function reject(): bool
    {
        return $this->successAction('reject');
    }

    /**
     * @throws BexioException
     */
    public function reissue(): bool
    {
        return $this->successAction('reissue');
    }

    /**
     * @throws BexioException
     */
    public function markAsSent(): bool
    {
        return $this->successAction('mark_as_sent');
    }

    /**
     * Send the quote by e-mail.
     *
     * @throws BexioException
     */
    public function send(string $recipientEmail, string $subject, string $message, bool $markAsOpen = false, bool $attachPdf = true): bool
    {
        return $this->successAction('send', [
            'recipient_email' => $recipientEmail,
            'subject' => $subject,
            'message' => $message,
            'mark_as_open' => $markAsOpen,
            'attach_pdf' => $attachPdf,
        ]);
    }

    /**
     * Get the PDF.
     *
     * @return array `name`, `size`, `mime` and base64 encoded `content`
     * @throws BexioException
     */
    public function pdf(): array
    {
        return $this->action('GET', 'pdf');
    }

    /**
     * Copy this quote.
     *
     * @param int $contactId Contact of the copy
     * @param array $options `contact_sub_id`, `is_valid_from`, `pr_project_id`, `title`
     *
     * @throws BexioException
     */
    public function copy(int $contactId, array $options = []): static
    {
        return static::populate($this->action('POST', 'copy', ['contact_id' => $contactId] + $options));
    }

    /**
     * Create an order from this quote.
     *
     * @param array|null $positions Positions to take over (all if omitted)
     *
     * @throws BexioException
     */
    public function createOrder(?array $positions = null): Order
    {
        return Order::populate($this->action('POST', 'order', $positions === null ? [] : ['positions' => $positions]));
    }

    /**
     * Create an invoice from this quote.
     *
     * @param array|null $positions Positions to take over (all if omitted)
     *
     * @throws BexioException
     */
    public function createInvoice(?array $positions = null): Invoice
    {
        return Invoice::populate($this->action('POST', 'invoice', $positions === null ? [] : ['positions' => $positions]));
    }
}
