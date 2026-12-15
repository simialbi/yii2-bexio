# Bexio Extension for Yii 2
This extension provides an interface to work with RESTful API from bexio to simplify procces.


[![Latest Stable Version](https://poser.pugx.org/simialbi/yii2-bexio/v/stable?format=flat-square)](https://packagist.org/packages/simialbi/yii2-bexio)
[![Total Downloads](https://poser.pugx.org/simialbi/yii2-bexio/downloads?format=flat-square)](https://packagist.org/packages/simialbi/yii2-bexio)
[![License](https://poser.pugx.org/simialbi/yii2-bexio/license?format=flat-square)](https://packagist.org/packages/simialbi/yii2-bexio)
![Build Status](https://github.com/simialbi/yii2-bexio/workflows/build/badge.svg)

## Resources
* [yii2-authclient](https://github.com/yiisoft/yii2-authclient)

## Installation
The preferred way to install this extension is through [composer](http://getcomposer.org/download/).

Either run

```
$ php composer.phar require --prefer-dist simialbi/yii2-bexio
```

or add

```
"simialbi/yii2-bexio": "*"
```

to the `require` section of your `composer.json`.

## Configuration

Register your application on https://developer.bexio.com/ and add `https://your-host/<module-id>/auth/callback`
(e.g. `/bexio/auth/callback`) as an allowed redirect URL. Then configure the module:

```php
'modules' => [
    'bexio' => [
        'class' => 'simialbi\bexio\Module',
        'clientId' => 'your-client-id',
        'clientSecret' => 'your-client-secret',
        'scopes' => ['openid', 'profile', 'offline_access', 'contact_show', 'contact_edit'], // what you need
    ],
],
```

See the [official documentation](https://docs.bexio.com/#section/Authentication/API-Scopes) for the available scopes.

For scripts/console jobs you can instead set a static token: `'accessToken' => 'your-personal-access-token'`
(`clientId`/`clientSecret` are then not needed).

## Usage

Add the [OidcBehavior](src/behaviors/OidcBehavior.php) to controllers that use the API. It redirects users without a
token to bexio's login and back. The token is stored in the session and refreshed automatically.

```php
public function behaviors(): array
{
    return ['oidc' => \simialbi\bexio\behaviors\OidcBehavior::class];
}
```

Models live in `simialbi\bexio\models`: `Contact`, `Quote`, `Order`, `Delivery`, `Invoice`, `Bill`, `Employee`,
`Project`, `Milestone`, `WorkPackage`, `Timesheet`, `BusinessActivity`, `Country`, `Language`, `Salutation`, `Title`
and `User`. (`Offer` is the deprecated old name of `Quote`.)

```php
use simialbi\bexio\models\Contact;

$contact = Contact::findOne(12);                       // null if not found
$page = Contact::findAll(limit: 100, offset: 200);
foreach (Contact::each() as $c) {}                     // iterates all pages
$hits = Contact::search(['name_1' => 'Muster'], 'like');

$new = new Contact(['name_1' => 'ACME', 'user_id' => 1, 'owner_id' => 1]);
if (!$new->save()) {
    var_dump($new->errors);                            // validation and API errors
}
$new->delete();
```

### Documents, bills, employees, projects

```php
// Quotes -> orders -> deliveries / invoices
$quote = Quote::findOne(4);
$quote->issue();                       // also: revertIssue, accept, reject, reissue, markAsSent, send(), pdf(), copy()
$order = $quote->createOrder();
$delivery = $order->createDelivery();  // Delivery can then be issued: $delivery->issue()
$invoice = $order->createInvoice();

// Bills (purchase): ids are UUIDs, no search endpoint, filter via the query
$bills = Bill::findAll(100, 0, ['status' => 'TODO']);   // paged by page: $offset must be a multiple of $limit
$bill->book();                         // also: markAsDraft(), duplicate()

// Employees (payroll): listed without paging, cannot be deleted
$employees = Employee::findAll();

// Projects
$project = Project::findOne(5);
$project->archive();
$project->unarchive();
$milestone = $project->createMilestone(['name' => 'Launch', 'end_date' => '2025-06-30']);
$milestone->save();
$project->milestones;                  // Milestone[]
$project->createWorkPackage(['name' => 'Design', 'pr_milestone_id' => $milestone->id])->save();
$project->workPackages;                // WorkPackage[]
Milestone::findOne(9, ['project_id' => 5]);   // nested resources need the project as scope
```

Action methods return whether bexio reported success; call `refresh()` afterwards to reload the status.

Read failures throw `simialbi\bexio\BexioException` (with `statusCode` and `responseData`). Not every endpoint supports
every operation (e.g. `Language` and `User` are read only in bexio); unsupported calls fail with an API error.

## Testing

```
composer install
vendor/bin/phpunit --testsuite unit
```

Unit tests mock the HTTP transport. Integration tests (`--testsuite integration`) use `BEXIO_CLIENT_ID` and
`BEXIO_CLIENT_SECRET` (and optionally `BEXIO_ACCESS_TOKEN` for a live API call) and are skipped when unset. In GitHub,
add them under *Settings → Secrets and variables → Actions*.

## License

**yii2-bexio** is released under MIT license. See bundled [LICENSE](LICENSE.md) for details.
