<?php

namespace simialbi\bexio\tests\unit;

use simialbi\bexio\models\Bill;
use simialbi\bexio\models\Delivery;
use simialbi\bexio\models\Employee;
use simialbi\bexio\models\Invoice;
use simialbi\bexio\models\Milestone;
use simialbi\bexio\models\Order;
use simialbi\bexio\models\Project;
use simialbi\bexio\models\Quote;
use simialbi\bexio\models\WorkPackage;
use simialbi\bexio\tests\TestCase;
use yii\base\InvalidArgumentException;

class ResourceTest extends TestCase
{
    private function lastBody(): array
    {
        return json_decode($this->transport->last()->getContent(), true);
    }

    private function lastUrl(): string
    {
        return $this->transport->last()->getFullUrl();
    }

    // Quotes -----------------------------------------------------------------------------------------------------

    public function testQuoteStatusActions(): void
    {
        $quote = new Quote(['id' => 4]);
        $actions = [
            'issue' => 'issue', 'revertIssue' => 'revertIssue', 'accept' => 'accept', 'reject' => 'reject',
            'reissue' => 'reissue', 'markAsSent' => 'mark_as_sent',
        ];
        foreach ($actions as $method => $path) {
            $this->transport->enqueue(200, ['success' => true]);
            $this->assertTrue($quote->$method(), $method);
            $this->assertSame('POST', $this->transport->last()->getMethod());
            $this->assertStringEndsWith("/2.0/kb_offer/4/$path", $this->lastUrl());
        }

        $this->transport->enqueue(200, ['success' => false]);
        $this->assertFalse($quote->issue());
    }

    public function testQuoteSend(): void
    {
        $this->transport->enqueue(200, ['success' => true]);
        (new Quote(['id' => 4]))->send('a@b.ch', 'Subject', 'Body', true);

        $this->assertStringEndsWith('/2.0/kb_offer/4/send', $this->lastUrl());
        $this->assertSame(
            ['recipient_email' => 'a@b.ch', 'subject' => 'Subject', 'message' => 'Body', 'mark_as_open' => true, 'attach_pdf' => true],
            $this->lastBody()
        );
    }

    public function testQuoteConversions(): void
    {
        $quote = new Quote(['id' => 4]);

        $this->transport->enqueue(200, ['id' => 10, 'kb_item_status_id' => Order::STATUS_PENDING]);
        $order = $quote->createOrder();
        $this->assertInstanceOf(Order::class, $order);
        $this->assertSame(10, $order->id);
        $this->assertStringEndsWith('/2.0/kb_offer/4/order', $this->lastUrl());

        $this->transport->enqueue(200, ['id' => 11]);
        $invoice = $quote->createInvoice([['id' => 1, 'amount' => 2]]);
        $this->assertInstanceOf(Invoice::class, $invoice);
        $this->assertSame(['positions' => [['id' => 1, 'amount' => 2]]], $this->lastBody());

        $this->transport->enqueue(200, ['id' => 12, 'contact_id' => 9]);
        $copy = $quote->copy(9, ['title' => 'Copy']);
        $this->assertInstanceOf(Quote::class, $copy);
        $this->assertSame(['contact_id' => 9, 'title' => 'Copy'], $this->lastBody());
    }

    public function testQuotePdfAndRefresh(): void
    {
        $quote = new Quote(['id' => 4]);
        $this->transport->enqueue(200, ['name' => 'q.pdf', 'content' => 'abc']);
        $this->assertSame('q.pdf', $quote->pdf()['name']);
        $this->assertSame('GET', $this->transport->last()->getMethod());

        $this->transport->enqueue(200, ['id' => 4, 'kb_item_status_id' => Quote::STATUS_PENDING]);
        $quote->refresh();
        $this->assertSame(Quote::STATUS_PENDING, $quote->kb_item_status_id);
    }

    public function testActionOnUnsavedRecordFails(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new Quote())->issue();
    }

    // Orders & deliveries ----------------------------------------------------------------------------------------

    public function testOrderCrudAndConversions(): void
    {
        $this->assertSame('/2.0/kb_order', Order::endpoint());

        $this->transport->enqueue(201, ['id' => 3, 'title' => 'O']);
        $order = new Order(['title' => 'O', 'contact_id' => 1, 'user_id' => 1]);
        $this->assertTrue($order->save());
        $this->assertStringEndsWith('/2.0/kb_order', $this->lastUrl());

        $this->transport->enqueue(200, ['id' => 20]);
        $delivery = $order->createDelivery();
        $this->assertInstanceOf(Delivery::class, $delivery);
        $this->assertStringEndsWith('/2.0/kb_order/3/delivery', $this->lastUrl());

        $this->transport->enqueue(200, ['id' => 21]);
        $this->assertInstanceOf(Invoice::class, $order->createInvoice());
        $this->assertStringEndsWith('/2.0/kb_order/3/invoice', $this->lastUrl());
    }

    public function testDeliveryIssueAndList(): void
    {
        $this->transport->enqueue(200, [['id' => 1, 'kb_item_status_id' => Delivery::STATUS_DRAFT]]);
        $deliveries = Delivery::findAll(10);
        $this->assertInstanceOf(Delivery::class, $deliveries[0]);
        $this->assertStringEndsWith('/2.0/kb_delivery?limit=10&offset=0', $this->lastUrl());

        $this->transport->enqueue(200, ['success' => true]);
        $this->assertTrue($deliveries[0]->issue());
        $this->assertStringEndsWith('/2.0/kb_delivery/1/issue', $this->lastUrl());
    }

    // Bills ------------------------------------------------------------------------------------------------------

    public function testBillListUsesPagesAndEnvelope(): void
    {
        $this->transport->enqueue(200, ['data' => [['id' => 'uuid-1', 'status' => 'DRAFT']], 'paging' => ['page' => 3]]);
        $bills = Bill::findAll(50, 100, ['status' => 'TODO']);

        $this->assertCount(1, $bills);
        $this->assertSame('uuid-1', $bills[0]->id);
        $this->assertStringContainsString('limit=50&page=3&status=TODO', $this->lastUrl());
    }

    public function testBillOffsetMustAlignWithPages(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Bill::findAll(50, 20);
    }

    public function testBillCreateAndUpdatePayloads(): void
    {
        $bill = new Bill([
            'supplier_id' => 1, 'contact_partner_id' => 2, 'currency_code' => 'CHF', 'item_net' => true,
            'bill_date' => '2025-01-01', 'due_date' => '2025-01-31',
            'address' => ['type' => 'COMPANY', 'lastname_company' => 'ACME'],
            'line_items' => [['position' => 1, 'amount' => 10.0]],
            'document_no' => 'ignored on create', 'status' => 'DRAFT',
        ]);
        $this->transport->enqueue(201, ['id' => 'uuid-1', 'status' => 'DRAFT', 'document_no' => 'DC-1']);
        $this->assertTrue($bill->save(), json_encode($bill->errors));

        $body = $this->lastBody();
        $this->assertSame('POST', $this->transport->last()->getMethod());
        $this->assertArrayNotHasKey('document_no', $body);
        $this->assertArrayNotHasKey('status', $body);
        $this->assertSame([], $body['discounts']);
        $this->assertSame([], $body['attachment_ids']);
        $this->assertFalse($body['manual_amount']);
        $this->assertSame('DC-1', $bill->document_no);

        $this->transport->enqueue(200, ['id' => 'uuid-1']);
        $this->assertTrue($bill->save());
        $this->assertSame('PUT', $this->transport->last()->getMethod());
        $this->assertStringEndsWith('/4.0/purchase/bills/uuid-1', $this->lastUrl());
        $this->assertSame('DC-1', $this->lastBody()['document_no']);
    }

    public function testBillValidationRequiresLineItems(): void
    {
        $bill = new Bill();
        $this->assertFalse($bill->validate());
        $this->assertArrayHasKey('line_items', $bill->errors);
    }

    public function testBillStatusAndDuplicate(): void
    {
        $bill = new Bill(['id' => 'uuid-1']);
        $this->transport->enqueue(200, ['id' => 'uuid-1', 'status' => 'BOOKED']);
        $this->assertTrue($bill->book());
        $this->assertSame('PUT', $this->transport->last()->getMethod());
        $this->assertStringEndsWith('/4.0/purchase/bills/uuid-1/bookings/BOOKED', $this->lastUrl());
        $this->assertSame('BOOKED', $bill->status);

        $this->transport->enqueue(200, ['id' => 'uuid-1', 'status' => 'DRAFT']);
        $bill->markAsDraft();
        $this->assertStringEndsWith('/bookings/DRAFT', $this->lastUrl());

        $this->transport->enqueue(200, ['id' => 'uuid-2']);
        $copy = $bill->duplicate();
        $this->assertSame('uuid-2', $copy->id);
        $this->assertSame(['action' => 'DUPLICATE'], $this->lastBody());
    }

    // Employees --------------------------------------------------------------------------------------------------

    public function testEmployeesAreListedWithoutPaging(): void
    {
        $this->transport->enqueue(200, ['data' => [['id' => 'e1', 'first_name' => 'Anna', 'last_name' => 'Muster']]]);
        $employees = iterator_to_array(Employee::each(), false);

        $this->assertCount(1, $employees);
        $this->assertSame('Anna Muster', $employees[0]->fullName);
        $this->assertStringEndsWith('/4.0/payroll/employees', $this->lastUrl());
        $this->assertCount(1, $this->transport->requests, 'unpaged lists are fetched once');
    }

    public function testEmployeeUpdateHandlesNoContent(): void
    {
        $employee = new Employee(['id' => 'e1', 'ahv_number' => '756.1234.5678.97', 'first_name' => 'Anna', 'hours_per_week' => 40]);
        $this->transport->enqueue(204, '');

        $this->assertTrue($employee->save());
        $this->assertSame('PATCH', $this->transport->last()->getMethod());
        $this->assertStringEndsWith('/4.0/payroll/employees/e1', $this->lastUrl());
        $this->assertArrayNotHasKey('id', $this->lastBody());
        $this->assertArrayNotHasKey('hours_per_week', $this->lastBody());
        $this->assertSame('Anna', $employee->first_name);
    }

    public function testEmployeeCannotBeDeleted(): void
    {
        $employee = new Employee(['id' => 'e1']);
        $this->assertFalse($employee->delete());
        $this->assertCount(0, $this->transport->requests);
        $this->assertTrue($employee->hasErrors('id'));
    }

    // Projects, milestones, work packages ------------------------------------------------------------------------

    public function testProjectArchiveAndUnarchive(): void
    {
        $project = new Project(['id' => 5]);
        $this->transport->enqueue(200, ['success' => true]);
        $this->assertTrue($project->archive());
        $this->assertSame('POST', $this->transport->last()->getMethod());
        $this->assertStringEndsWith('/2.0/pr_project/5/archive', $this->lastUrl());

        $this->transport->enqueue(200, ['success' => true]);
        $this->assertTrue($project->unarchive());
        $this->assertStringEndsWith('/2.0/pr_project/5/reactivate', $this->lastUrl());
    }

    public function testProjectMilestonesAndWorkPackages(): void
    {
        $project = new Project(['id' => 5]);

        $this->transport->enqueue(200, [['id' => 1, 'name' => 'M1'], ['id' => 2, 'name' => 'M2']]);
        $milestones = $project->milestones;
        $this->assertContainsOnlyInstancesOf(Milestone::class, $milestones);
        $this->assertSame(5, $milestones[0]->project_id, 'scope is carried over to the instances');
        $this->assertStringContainsString('/3.0/projects/5/milestones?limit=500&offset=0', $this->lastUrl());

        $this->transport->enqueue(200, [['id' => 7, 'name' => 'WP', 'pr_milestone_id' => 1]]);
        $packages = $project->workPackages;
        $this->assertInstanceOf(WorkPackage::class, $packages[0]);
        $this->assertStringContainsString('/3.0/projects/5/packages', $this->lastUrl());
    }

    public function testMilestoneCrud(): void
    {
        $project = new Project(['id' => 5]);
        $milestone = $project->createMilestone(['name' => 'Launch', 'end_date' => '2025-06-30']);

        $this->transport->enqueue(201, ['id' => 9, 'name' => 'Launch']);
        $this->assertTrue($milestone->save(), json_encode($milestone->errors));
        $this->assertSame('POST', $this->transport->last()->getMethod());
        $this->assertStringEndsWith('/3.0/projects/5/milestones', $this->lastUrl());
        $this->assertSame(['name' => 'Launch', 'end_date' => '2025-06-30'], $this->lastBody(), 'project_id is not in the body');
        $this->assertSame(5, $milestone->project_id);

        $this->transport->enqueue(200, ['id' => 9, 'name' => 'Go-live']);
        $milestone->name = 'Go-live';
        $this->assertTrue($milestone->save());
        $this->assertSame('PATCH', $this->transport->last()->getMethod());
        $this->assertStringEndsWith('/3.0/projects/5/milestones/9', $this->lastUrl());

        $this->transport->enqueue(204, '');
        $this->assertTrue($milestone->delete());
        $this->assertSame('DELETE', $this->transport->last()->getMethod());
        $this->assertStringEndsWith('/3.0/projects/5/milestones/9', $this->lastUrl());
    }

    public function testWorkPackageCreateAndFind(): void
    {
        $package = (new Project(['id' => 5]))->createWorkPackage(['name' => 'Design', 'estimated_time_in_hours' => 8, 'pr_milestone_id' => 9]);
        $this->transport->enqueue(201, ['id' => 3]);
        $this->assertTrue($package->save());
        $this->assertStringEndsWith('/3.0/projects/5/packages', $this->lastUrl());

        $this->transport->enqueue(200, ['id' => 3, 'name' => 'Design']);
        $found = WorkPackage::findOne(3, ['project_id' => 5]);
        $this->assertSame(5, $found->project_id);
        $this->assertStringEndsWith('/3.0/projects/5/packages/3', $this->lastUrl());
    }

    public function testNestedResourceNeedsProject(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Milestone::findAll();
    }

    public function testNestedResourceRequiresProjectOnSave(): void
    {
        $milestone = new Milestone(['name' => 'x']);
        $this->assertFalse($milestone->save());
        $this->assertArrayHasKey('project_id', $milestone->errors);
    }
}
