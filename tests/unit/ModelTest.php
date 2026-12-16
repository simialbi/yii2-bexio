<?php

namespace simialbi\bexio\tests\unit;

use simialbi\bexio\BexioException;
use simialbi\bexio\models\Contact;
use simialbi\bexio\models\Invoice;
use simialbi\bexio\models\Offer;
use simialbi\bexio\models\Quote;
use simialbi\bexio\models\User;
use simialbi\bexio\tests\TestCase;
use yii\base\ModelEvent;

class ModelTest extends TestCase
{
    public function testFindOne(): void
    {
        $this->transport->enqueue(200, ['id' => 7, 'name_1' => 'ACME', 'unknown_field' => 'x']);
        $contact = Contact::findOne(7);

        $this->assertInstanceOf(Contact::class, $contact);
        $this->assertSame(7, $contact->id);
        $this->assertSame('ACME', $contact->name_1);
        $this->assertStringEndsWith('/2.0/contact/7', $this->transport->last()->getFullUrl());
    }

    public function testFindOneReturnsNullOn404AndThrowsOtherwise(): void
    {
        $this->transport->enqueue(404, ['message' => 'not found'])->enqueue(500, 'boom');
        $this->assertNull(Contact::findOne(1));
        $this->expectException(BexioException::class);
        Contact::findOne(2);
    }

    public function testFindAllPaginates(): void
    {
        $this->transport->enqueue(200, [['id' => 1], ['id' => 2]]);
        $models = Contact::findAll(2, 4);

        $this->assertCount(2, $models);
        $this->assertContainsOnlyInstancesOf(Contact::class, $models);
        $this->assertStringContainsString('limit=2&offset=4', $this->transport->last()->getFullUrl());
    }

    public function testEachFetchesUntilShortPage(): void
    {
        $this->transport->enqueue(200, [['id' => 1], ['id' => 2]])->enqueue(200, [['id' => 3]]);
        $ids = array_map(fn($m) => $m->id, iterator_to_array(Contact::each(2), false));

        $this->assertSame([1, 2, 3], $ids);
        $this->assertCount(2, $this->transport->requests);
    }

    public function testSearchShorthandAndRawCriteria(): void
    {
        $this->transport->enqueue(200, [['id' => 1]])->enqueue(200, []);
        Contact::search(['name_1' => 'Muster'], 'like');
        $this->assertSame(
            '[{"field":"name_1","value":"Muster","criteria":"like"}]',
            $this->transport->last()->getContent()
        );
        $this->assertStringEndsWith('/2.0/contact/search?limit=500&offset=0', $this->transport->last()->getFullUrl());

        $raw = ['field' => 'id', 'value' => 5, 'criteria' => '>'];
        Contact::search([$raw]);
        $this->assertSame(json_encode([$raw]), $this->transport->last()->getContent());
    }

    public function testSaveCreatesThenUpdates(): void
    {
        $contact = new Contact(['name_1' => 'ACME', 'user_id' => 1, 'owner_id' => 1]);
        $this->transport->enqueue(201, ['id' => 9, 'name_1' => 'ACME', 'nr' => '42', 'updated_at' => '2025-01-01 00:00:00']);

        $this->assertTrue($contact->save());
        $create = $this->transport->last();
        $this->assertSame('POST', $create->getMethod());
        $this->assertStringEndsWith('/2.0/contact', $create->getFullUrl());
        $payload = json_decode($create->getContent(), true);
        $this->assertArrayNotHasKey('id', $payload);
        $this->assertArrayNotHasKey('mail', $payload, 'null attributes are omitted');
        $this->assertSame(9, $contact->id);
        $this->assertSame('42', $contact->nr);

        $this->transport->enqueue(200, ['id' => 9, 'name_1' => 'New']);
        $contact->name_1 = 'New';
        $this->assertTrue($contact->save());
        $update = $this->transport->last();
        $this->assertStringEndsWith('/2.0/contact/9', $update->getFullUrl());
        $this->assertArrayNotHasKey('updated_at', json_decode($update->getContent(), true));
    }

    public function testSaveValidates(): void
    {
        $contact = new Contact();
        $this->assertFalse($contact->save());
        $this->assertArrayHasKey('name_1', $contact->errors);
        $this->assertCount(0, $this->transport->requests);
    }

    public function testSaveApiErrorAddsModelError(): void
    {
        $this->transport->enqueue(422, ['message' => 'invalid']);
        $contact = new Contact(['name_1' => 'ACME', 'user_id' => 1, 'owner_id' => 1]);

        $this->assertFalse($contact->save());
        $this->assertStringContainsString('invalid', $contact->getFirstError('id'));
    }

    public function testDelete(): void
    {
        $contact = new Contact(['id' => 5]);
        $events = [];
        $contact->on(Contact::EVENT_AFTER_DELETE, function () use (&$events) {
            $events[] = 'after';
        });
        $this->transport->enqueue(200, 'true');

        $this->assertTrue($contact->delete());
        $this->assertSame('DELETE', $this->transport->last()->getMethod());
        $this->assertSame(['after'], $events);
    }

    public function testDeleteCanBeCancelledAndNewRecordsAreNotDeleted(): void
    {
        $contact = new Contact(['id' => 5]);
        $contact->on(Contact::EVENT_BEFORE_DELETE, fn(ModelEvent $e) => $e->isValid = false);
        $this->assertFalse($contact->delete());
        $this->assertFalse((new Contact())->delete());
        $this->assertCount(0, $this->transport->requests);
    }

    public function testDocumentEndpointsAndReadOnlyFields(): void
    {
        $this->assertSame('/2.0/kb_offer', Quote::endpoint());
        $this->assertSame('/2.0/kb_offer', Offer::endpoint(), 'Offer is the deprecated alias of Quote');
        $this->assertSame('/2.0/kb_invoice', Invoice::endpoint());

        $payload = (new Quote(['title' => 'T', 'project_id' => 3, 'pr_project_id' => 4, 'total' => '10']))->payload;
        $this->assertSame(['title' => 'T', 'pr_project_id' => 4], $payload);
    }

    public function testOfferValidationAndPositions(): void
    {
        $offer = new Quote([
            'contact_id' => 1, 'user_id' => 1, 'mwst_type' => 0, 'mwst_is_net' => true,
            'is_valid_from' => '2025-01-31', 'positions' => [['type' => 'KbPositionText', 'text' => 'Hi']],
        ]);
        $this->assertTrue($offer->validate(), json_encode($offer->errors));
        $this->assertArrayHasKey('positions', $offer->payload);

        $offer->is_valid_from = 'not a date';
        $this->assertFalse($offer->validate(['is_valid_from']));
    }

    public function testRelationsLoadViaApi(): void
    {
        $this->transport->enqueue(200, [['id' => 1, 'contact_id' => 3]]);
        $offers = (new Contact(['id' => 3]))->offers;
        $this->assertInstanceOf(Offer::class, $offers[0]);
        $this->assertSame('[{"field":"contact_id","value":3,"criteria":"="}]', $this->transport->last()->getContent());
    }

    public function testUserMe(): void
    {
        $this->transport->enqueue(200, ['id' => 2, 'email' => 'a@b.ch']);
        $this->assertSame('a@b.ch', User::me()->email);
        $this->assertStringEndsWith('/3.0/users/me', $this->transport->last()->getFullUrl());
    }

    public function testPhoneNormalization(): void
    {
        \Yii::$app->language = 'de-CH';
        $contact = new Contact(['name_1' => 'x', 'user_id' => 1, 'owner_id' => 1, 'phone_mobile' => '079 123 45 67']);
        $contact->validate();
        $this->assertSame('+41 79 123 45 67', $contact->phone_mobile);
    }
}
