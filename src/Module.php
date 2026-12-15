<?php

namespace simialbi\bexio;

use simialbi\bexio\models\BusinessActivity;
use simialbi\bexio\models\Contact;
use simialbi\bexio\models\Country;
use simialbi\bexio\models\Invoice;
use simialbi\bexio\models\Language;
use simialbi\bexio\models\Model;
use simialbi\bexio\models\Offer;
use simialbi\bexio\models\Project;
use simialbi\bexio\models\Salutation;
use simialbi\bexio\models\Timesheet;
use simialbi\bexio\models\Title;
use simialbi\bexio\models\User;
use Yii;
use yii\authclient\Collection;
use yii\authclient\OpenIdConnect;
use yii\base\InvalidConfigException;
use yii\di\Instance;
use yii\helpers\Json;
use yii\helpers\StringHelper;
use yii\httpclient\Client;
use yii\httpclient\Exception;

class Module extends \yii\base\Module
{
    /**
     * @inheritdoc
     */
    public $controllerNamespace = 'simialbi\bexio\controllers';

    /**
     * @var string The bearer token
     */
    public string $accessToken;
    /**
     * @var string The base URL of the API.
     */
    public string $baseUrl = 'https://api.bexio.com';

    /**
     * @var string The issuer URL for OIDC authentication.
     */
    public string $issuerUrl = 'https://auth.bexio.com/realms/bexio';

    /**
     * @var string The client ID for OIDC authentication.
     */
    public string $clientId;
    /**
     * @var string The client secret for OIDC authentication.
     */
    public string $clientSecret;

    /**
     * @var string[] The scopes for OIDC authentication.
     */
    public array $scopes = [
        'openid',
        'profile',
        'offline_access'
    ];
    /**
     * @var Client The http client configuration.
     */
    private Client $_connection;

    /**
     * {@inheritDoc}
     *
     * @throws InvalidConfigException
     */
    public function init(): void
    {
        if (isset($this->clientId, $this->clientSecret)) {
            $this->setComponents([
                'authClientCollection' => [
                    'class' => Collection::class,
                    'clients' => [
                        'bexio' => [
                            'class' => OpenIdConnect::class,
                            'apiBaseUrl' => $this->baseUrl,
                            'clientId' => $this->clientId,
                            'clientSecret' => $this->clientSecret,
                            'issuerUrl' => $this->issuerUrl,
                            'scope' => implode(' ', $this->scopes)
                        ]
                    ]
                ]
            ]);
            if (Yii::$app->session->has('bexio_access_token')) {
                $this->get('authClientCollection')
                    ->getClient('bexio')
                    ->setAccessToken(Yii::$app->session->get('bexio_access_token'));
            }
        } elseif (isset($this->accessToken)) {
            $config = [
                'class' => Client::class,
                'baseUrl' => $this->baseUrl,
                'transport' => 'yii\httpclient\CurlTransport',
                'requestConfig' => [
                    'headers' => [
                        'Accept' => 'application/json'
                    ],
                    'format' => Client::FORMAT_JSON,
                    'options' => [
                        'timeout' => 10,
                        'ssl_verifypeer' => false,
                        'ssl_verifyhost' => false
                    ]
                ],
                'responseConfig' => [
                    'format' => Client::FORMAT_JSON
                ]
            ];
            $config['requestConfig']['headers']['Authorization'] = 'Bearer ' . $this->accessToken;
            $this->_connection = Instance::ensure($config, Client::class);
        }


        parent::init();
    }

    /**
     * Retrieves one or more model instances from the internal API endpoint for the specified model class.
     *
     * @param string $modelClass The fully qualified model class name used to determine the API table name and
     * instantiate results.
     * @param int|string|null $id The optional model identifier. If provided, a single model instance is retrieved.
     * @param int $limit The maximum number of records to retrieve when fetching multiple models.
     * @param int $offset The number of records to skip when fetching multiple models.
     *
     * @return Model|array|null A single model instance when an identifier is provided, an array of model instances when
     * retrieving a collection, or null if the request fails.
     */
    public function getInternal(string $modelClass, int|string|null $id = null, int $limit = 500, int $offset = 0): Model|array|null
    {
        /** @var Model $modelClass */
        try {
            if (isset($this->_connection)) {
                $request = $this->_connection->createRequest()
                    ->setUrl($modelClass::tableName() . ($id ? "/$id" : ''))
                    ->setMethod('get')
                    ->addData([
                        'limit' => $limit,
                        'offset' => $offset
                    ]);
                $response = $request->send();

                if ($response->isOk) {
                    if ($id) {
                        return new $modelClass($response->getData());
                    } else {
                        $models = [];
                        foreach ($response->getData() as $data) {
                            $models[] = new $modelClass($data);
                        }
                        return $models;
                    }
                }
            } else {
                /** @var \yii\authclient\OpenIdConnect $client */
                $client = $this->get('authClientCollection')->getClient('bexio');
                $response = $client->api(
                    $modelClass::tableName() . ($id ? "/$id" : ''),
                    'GET',
                    [
                        'limit' => $limit,
                        'offset' => $offset
                    ],
                    [
                        'Accept' => 'application/json',
                        'Content-Type' => 'application/json'
                    ]
                );
                Yii::$app->session->set('bexio_access_token', $client->getAccessToken());

                if ($id) {
                    $model = new $modelClass;
                    $model->setAttributes($response);
                    return $model;
                } else {
                    $models = [];
                    foreach ($response as $data) {
                        $model = new $modelClass;
                        $model->setAttributes($data);
                        $models[] = $model;
                    }
                    return $models;
                }
            }
        } catch (Exception|InvalidConfigException) {
        }

        return null;
    }

    /**
     * Generic SEARCH request for models.
     *
     * @param string $modelClass The FQN of the model class.
     * @param array $criteria Search criteria.
     *
     * @return array An array of model objects.
     */
    public function searchInternal(string $modelClass, array $criteria): array
    {
        /** @var Model $modelClass */
        try {
            if (isset($this->_connection)) {
                $request = $this->_connection->createRequest()
                    ->setUrl($modelClass::tableName() . '/search')
                    ->setMethod('post')
                    ->setContent(Json::encode($criteria));
                $response = $request->send();

                if ($response->isOk) {
                    return array_map(function (array $data) use ($modelClass) {
                        return new $modelClass($data);
                    }, $response->getData());
                }
            } else {
                /** @var \yii\authclient\OpenIdConnect $client */
                $client = $this->get('authClientCollection')->getClient('bexio');
                $response = $client->api(
                    $modelClass::tableName() . '/search',
                    'POST',
                    Json::encode($criteria),
                    [
                        'Accept' => 'application/json',
                        'Content-Type' => 'application/json'
                    ]
                );
                Yii::$app->session->set('bexio_access_token', $client->getAccessToken());

                return array_map(function (array $data) use ($modelClass) {
                    return new $modelClass($data);
                }, $response);
            }
        } catch (Exception|InvalidConfigException $e) {
            var_dump($e->getMessage());
            exit;
        }

        return [];
    }

    /**
     * Generic CREATE request for a model.
     *
     * @param Model $model The model object to create.
     *
     * @return Model The created model object.
     * @throws BexioException If the creation fails.
     */
    public function createInternal(Model $model): Model
    {
        $modelClass = get_class($model);
        try {
            if (isset($this->_connection)) {
                $request = $this->_connection->createRequest()
                    ->setUrl($modelClass::tableName())
                    ->addHeaders(['Content-Type' => 'application/json'])
                    ->setMethod('post')
                    ->setContent(Json::encode(array_filter($model->toArray(), function (mixed $value) {
                        return $value !== null;
                    })));
                $response = $request->send();

                if ($response->isOk) {
                    $model = new $modelClass();
                    $model->setAttributes($response->getData());
                    return $model;
                }
            } else {
                /** @var \yii\authclient\OpenIdConnect $client */
                $client = $this->get('authClientCollection')->getClient('bexio');
                $response = $client->api(
                    $modelClass::tableName(),
                    'POST',
                    Json::encode(array_filter($model->toArray(), function (mixed $value) {
                        return $value !== null;
                    })),
                    [
                        'Accept' => 'application/json',
                        'Content-Type' => 'application/json'
                    ]
                );
                Yii::$app->session->set('bexio_access_token', $client->getAccessToken());

                $model = new $modelClass;
                $model->setAttributes($response);
                return $model;
            }
        } catch (Exception|InvalidConfigException $e) {
            throw new BexioException("Failed to create " . StringHelper::basename($modelClass) . ": {$e->getMessage()}");
        }

        throw new BexioException("Failed to create " . StringHelper::basename($modelClass) . ": " . ($response->getData()['message'] ?? $response->getData()['error']['message'] ?? 'Unknown error'));
    }

    /**
     * Generic UPDATE request for a model.
     *
     * @param Model $model The model object to update.
     *
     * @return Model The updated model object.
     * @throws BexioException If the update fails.
     */
    public function updateInternal(Model $model): Model
    {
        $modelClass = get_class($model);
        try {
            if (isset($this->_connection)) {
                $request = $this->_connection->createRequest()
                    ->setUrl($modelClass::tableName() . '/' . $model->id)
                    ->addHeaders(['Content-Type' => 'application/json'])
                    ->setMethod('post')
                    ->setContent(Json::encode(array_filter($model->toArray(), function (mixed $value) {
                        return $value !== null;
                    })));
                $response = $request->send();

                if ($response->isOk) {
                    $model = new $modelClass();
                    $model->setAttributes($response->getData());
                    return $model;
                }
            } else {
                /** @var \yii\authclient\OpenIdConnect $client */
                $client = $this->get('authClientCollection')->getClient('bexio');
                $response = $client->api(
                    $modelClass::tableName() . '/' . $model->id,
                    'POST',
                    Json::encode(array_filter($model->toArray(), function (mixed $value) {
                        return $value !== null;
                    })),
                    [
                        'Accept' => 'application/json',
                        'Content-Type' => 'application/json'
                    ]
                );
                Yii::$app->session->set('bexio_access_token', $client->getAccessToken());

                $model = new $modelClass;
                $model->setAttributes($response);
                return $model;
            }
        } catch (Exception|InvalidConfigException $e) {
            throw new BexioException("Failed to update " . StringHelper::basename($modelClass) . ": {$e->getMessage()}");
        }

        throw new BexioException("Failed to update " . StringHelper::basename($modelClass) . ": " . ($response->getData()['message'] ?? 'Unknown error'));
    }

    /**
     * Generic DELETE request for a model.
     *
     * @param Model $model The model object to delete.
     *
     * @return bool True if successful.
     * @throws BexioException If the deletion fails.
     */
    public function deleteInternal(Model $model): bool
    {
        $modelClass = get_class($model);
        try {
            if (isset($this->_connection)) {
                $request = $this->_connection->createRequest()
                    ->setUrl($modelClass::tableName() . '/' . $model->id)
                    ->addHeaders(['Content-Type' => 'application/json'])
                    ->setMethod('delete');
                $response = $request->send();

                if ($response->isOk) {
                    return true;
                }
            } else {
                /** @var \yii\authclient\OpenIdConnect $client */
                $client = $this->get('authClientCollection')->getClient('bexio');
                $client->api(
                    $modelClass::tableName() . '/' . $model->id,
                    'DELETE',
                    [],
                    [
                        'Accept' => 'application/json',
                        'Content-Type' => 'application/json'
                    ]
                );
                Yii::$app->session->set('bexio_access_token', $client->getAccessToken());

                return true;
            }
        } catch (Exception|InvalidConfigException $e) {
            throw new BexioException("Failed to delete " . StringHelper::basename($modelClass) . ": {$e->getMessage()}");
        }

        throw new BexioException("Failed to delete " . StringHelper::basename($modelClass) . ": " . ($response->getData()['message'] ?? 'Unknown error'));
    }

    /**
     * Retrieves all active users.
     *
     * @return User[] An array of User objects.
     */
    public function getUsers(): array
    {
        return $this->searchInternal(User::class, []);
    }

    /**
     * Retrieves the user corresponding to the given ID.
     *
     * @param int $id The identifier of the user to retrieve.
     *
     * @return ?User The user object if found, or null if unavailable.
     */
    public function getUser(int $id): ?User
    {
        /** @noinspection PhpIncompatibleReturnTypeInspection */
        return $this->getInternal(User::class, $id);
    }

    /**
     * Retrieves the currently authenticated user.
     *
     * @return ?User The user object if found, or null if unavailable.
     */
    public function getMe(): ?User
    {
        /** @noinspection PhpIncompatibleReturnTypeInspection */
        return $this->getInternal(User::class, 'me');
    }

    /**
     * Searches for business activities based on the provided criteria.
     *
     * @param int|null $id The ID of the business activity.
     * @param string|null $name The name of the business activity.
     *
     * @return BusinessActivity[] An array of BusinessActivity objects that match the search criteria.
     */
    public function searchBusinessActivity(
        ?int    $id = null,
        ?string $name = null
    ): array
    {
        $b = new BusinessActivity();
        $criteria = [];
        foreach ($b->attributes() as $key) {
            if (isset($$key) && $$key !== null) {
                $criteria[] = [
                    'field' => $key,
                    'value' => $$key,
                    'criteria' => ($key === 'id') ? '=' : 'like'
                ];
            }
        }

        return $this->searchInternal(BusinessActivity::class, $criteria);
    }

    /**
     * Retrieves a list of business activities.
     *
     * @param int $limit The maximum number of business activities to retrieve (default is 500).
     * @param int $offset The offset for pagination (default is 0).
     *
     * @return array The business activities.
     */
    public function getBusinessActivities(int $limit = 500, int $offset = 0): array
    {
        return $this->getInternal(BusinessActivity::class, null, $limit, $offset);
    }

    /**
     * Creates a new business activity using the provided data.
     *
     * @param BusinessActivity $activity The business activity object containing the details to be created.
     *
     * @return BusinessActivity The created business activity object if successful.
     *
     * @throws BexioException If the creation fails.
     */
    public function createBusinessActivity(BusinessActivity $activity): BusinessActivity
    {
        /** @noinspection PhpIncompatibleReturnTypeInspection */
        return $this->createInternal($activity);
    }

    /**
     * Searches for timesheets based on the provided criteria.
     *
     * @param int|null $id The ID of the timesheet.
     * @param int|null $client_service_id The ID of the client service.
     * @param int|null $contact_id The ID of the contact.
     * @param int|null $user_id The ID of the user.
     * @param int|null $pr_project_id The ID of the project.
     * @param int|null $status_id The ID of the status.
     *
     * @return Timesheet[] An array of Timesheet objects that match the search criteria.
     */
    public function searchTimesheet(
        ?int $id = null,
        ?int $client_service_id = null,
        ?int $contact_id = null,
        ?int $user_id = null,
        ?int $pr_project_id = null,
        ?int $status_id = null
    ): array
    {
        $t = new Timesheet();
        $criteria = [];
        foreach ($t->attributes() as $key) {
            if (isset($$key) && $$key !== null) {
                $criteria[] = [
                    'field' => $key,
                    'value' => $$key,
                    'criteria' => '='
                ];
            }
        }

        return $this->searchInternal(Timesheet::class, $criteria);
    }

    /**
     * Retrieves a list of timesheets with optional pagination.
     *
     * @param int $limit The maximum number of timesheets to retrieve.
     * @param int $offset The number of timesheets to skip before starting retrieval.
     *
     * @return array The retrieved timesheets.
     *
     * @throws BexioException If the retrieval fails.
     */
    public function getTimesheets(int $limit = 500, int $offset = 0): array
    {
        return $this->getInternal(Timesheet::class, null, $limit, $offset);
    }


    /**
     * Retrieves the timesheet corresponding to the given ID.
     *
     * @param int $id The identifier of the timesheet to retrieve.
     *
     * @return ?Timesheet The timesheet object if found, or null if unavailable.
     */
    public function getTimesheet(int $id): ?Timesheet
    {
        /** @noinspection PhpIncompatibleReturnTypeInspection */
        return $this->getInternal(Timesheet::class, $id);
    }

    /**
     * Creates a new timesheet using the provided data.
     *
     * @param Timesheet $timesheet The timesheet object containing the details to be created.
     *
     * @return Timesheet The created timesheet object if successful.
     *
     * @throws BexioException If the creation fails.
     */
    public function createTimesheet(Timesheet $timesheet): Timesheet
    {
        /** @noinspection PhpIncompatibleReturnTypeInspection */
        return $this->createInternal($timesheet);
    }

    /**
     * Updates the specified timesheet with the given details.
     *
     * @param Timesheet $timesheet The timesheet object containing updated information.
     *
     * @return Timesheet The updated timesheet object if the operation is successful.
     *
     * @throws BexioException If the update request fails.
     */
    public function updateTimesheet(Timesheet $timesheet): Timesheet
    {
        /** @noinspection PhpIncompatibleReturnTypeInspection */
        return $this->updateInternal($timesheet);
    }

    /**
     * Deletes the specified timesheet from the system.
     *
     * @param Timesheet $timesheet The timesheet object to delete.
     *
     * @return bool True if the timesheet was successfully deleted.
     *
     * @throws BexioException If the deletion fails.
     */
    public function deleteTimesheet(Timesheet $timesheet): bool
    {
        return $this->deleteInternal($timesheet);
    }

    /**
     * Searches for projects based on the provided criteria.
     *
     * @param string|null $name The name of the project.
     * @param int|null $contact_id The ID of the contact.
     * @param int|null $pr_state_id The ID of the project state.
     *
     * @return Project[] An array of Project objects that match the search criteria.
     */
    public function searchProject(
        ?string $name = null,
        ?int    $contact_id = null,
        ?int    $pr_state_id = null
    ): array
    {
        $p = new Project();
        $criteria = [];
        foreach ($p->attributes() as $key) {
            if (isset($$key) && $$key !== null) {
                $criteria[] = [
                    'field' => $key,
                    'value' => $$key,
                    'criteria' => ($key === 'name') ? 'like' : '='
                ];
            }
        }

        return $this->searchInternal(Project::class, $criteria);
    }

    /**
     * Retrieves a list of projects.
     *
     * @param int $limit The maximum number of projects to retrieve (default is 500).
     * @param int $offset The starting index for retrieving projects (default is 0).
     *
     * @return array The projects.
     */
    public function getProjects(int $limit = 500, int $offset = 0): array
    {
        return $this->getInternal(Project::class, null, $limit, $offset);
    }

    /**
     * Retrieves the project corresponding to the given ID.
     *
     * @param int $id The identifier of the project to retrieve.
     *
     * @return ?Project The project object if found, or null if unavailable.
     */
    public function getProject(int $id): ?Project
    {
        /** @noinspection PhpIncompatibleReturnTypeInspection */
        return $this->getInternal(Project::class, $id);
    }

    /**
     * Creates a new project using the provided data.
     *
     * @param Project $project The project object containing the details to be created.
     *
     * @return Project The created project object if successful.
     *
     * @throws BexioException If the creation fails.
     */
    public function createProject(Project $project): Project
    {
        /** @noinspection PhpIncompatibleReturnTypeInspection */
        return $this->createInternal($project);
    }

    /**
     * Updates the specified project with the given details.
     *
     * @param Project $project The project object containing updated information.
     *
     * @return Project The updated project object if the operation is successful.
     *
     * @throws BexioException If the update request fails.
     */
    public function updateProject(Project $project): Project
    {
        /** @noinspection PhpIncompatibleReturnTypeInspection */
        return $this->updateInternal($project);
    }

    /**
     * Deletes the specified project from the system.
     *
     * @param Project $project The project object to delete.
     *
     * @return bool True if the project was successfully deleted.
     *
     * @throws BexioException If the deletion fails.
     */
    public function deleteProject(Project $project): bool
    {
        return $this->deleteInternal($project);
    }

    /**
     * Searches for invoices based on the provided criteria.
     *
     * @param int|null $id The ID of the invoice.
     * @param string|null $nr The invoice number.
     * @param int|null $contact_id The contact ID associated with the invoice.
     * @param int|null $user_id The user ID associated with the invoice.
     * @param int|null $project_id The project ID associated with the invoice.
     * @param string|null $title The title of the invoice.
     * @param int|null $api_reference The API reference.
     * @param string|null $updated_at The last updated timestamp.
     *
     * @return Invoice[] An array of Invoice objects that match the search criteria.
     */
    public function searchInvoice(
        ?int    $id = null,
        ?string $nr = null,
        ?int    $contact_id = null,
        ?int    $user_id = null,
        ?int    $project_id = null,
        ?string $title = null,
        ?int    $api_reference = null,
        ?string $updated_at = null
    ): array
    {
        $i = new Invoice();
        $criteria = [];
        foreach ($i->attributes() as $key) {
            if (isset($$key) && $$key !== null) {
                $criteria[] = [
                    'field' => $key,
                    'value' => $$key,
                    'criteria' => ($key === 'id' || str_ends_with($key, '_id')) ? '=' : 'like'
                ];
            }
        }

        return $this->searchInternal(Invoice::class, $criteria);
    }

    /**
     * Retrieves a list of invoices.
     *
     * @param int $limit The maximum number of invoices to retrieve (default is 500).
     * @param int $offset The offset for pagination (default is 0).
     *
     * @return array The invoices.
     */
    public function getInvoices(int $limit = 500, int $offset = 0): array
    {
        return $this->getInternal(Invoice::class, null, $limit, $offset);
    }

    /**
     * Retrieves the invoice corresponding to the given ID.
     *
     * @param int $id The identifier of the invoice to retrieve.
     *
     * @return ?Invoice The invoice object if found, or null if unavailable.
     */
    public function getInvoice(int $id): ?Invoice
    {
        /** @noinspection PhpIncompatibleReturnTypeInspection */
        return $this->getInternal(Invoice::class, $id);
    }

    /**
     * Creates a new invoice using the provided invoice data.
     *
     * @param Invoice $invoice The invoice object containing the details to be created.
     *
     * @return Invoice The created invoice object if successful, or null if the operation fails.
     *
     * @throws BexioException
     */
    public function createInvoice(Invoice $invoice): Invoice
    {
        /** @noinspection PhpIncompatibleReturnTypeInspection */
        return $this->createInternal($invoice);
    }

    /**
     * Updates the specified invoice with the given details.
     *
     * @param Invoice $invoice The invoice object containing updated information.
     *
     * @return Invoice The updated invoice object if the operation is successful.
     *
     * @throws BexioException If the update request fails.
     */
    public function updateInvoice(Invoice $invoice): Invoice
    {
        /** @noinspection PhpIncompatibleReturnTypeInspection */
        return $this->updateInternal($invoice);
    }

    /**
     * Deletes the specified invoice from the system.
     *
     * @param Invoice $invoice The invoice object to delete.
     *
     * @return bool True if the invoice was successfully deleted.
     *
     * @throws BexioException If the deletion fails.
     */
    public function deleteInvoice(Invoice $invoice): bool
    {
        return $this->deleteInternal($invoice);
    }

    /**
     * Searches for offers based on the provided criteria.
     *
     * @param int|null $id The ID of the offer.
     * @param int|null $kb_item_status_id The status ID of the offer.
     * @param string|null $document_nr The offer number.
     * @param string|null $title The title of the offer.
     * @param int|null $contact_id The contact ID associated with the offer.
     * @param int|null $contact_sub_id The contact sub ID associated with the offer.
     * @param int|null $user_id The user ID associated with the offer.
     * @param int|null $currency_id The currency ID.
     * @param string|null $total_gross The total gross amount.
     * @param string|null $total_net The total net amount.
     * @param string|null $total The total amount.
     * @param string|null $is_valid_from The valid from date.
     * @param string|null $is_valid_to The valid to date.
     * @param string|null $is_valid_until The valid until date.
     * @param string|null $updated_at The last updated timestamp.
     *
     * @return Offer[] An array of Offer objects that match the search criteria.
     */
    public function searchOffer(
        ?int    $id = null,
        ?int    $kb_item_status_id = null,
        ?string $document_nr = null,
        ?string $title = null,
        ?int    $contact_id = null,
        ?int    $contact_sub_id = null,
        ?int    $user_id = null,
        ?int    $currency_id = null,
        ?string $total_gross = null,
        ?string $total_net = null,
        ?string $total = null,
        ?string $is_valid_from = null,
        ?string $is_valid_to = null,
        ?string $is_valid_until = null,
        ?string $updated_at = null
    ): array
    {
        $o = new Offer();
        $criteria = [];
        foreach ($o->attributes() as $key) {
            if (isset($$key) && $$key !== null) {
                $criteria[] = [
                    'field' => $key,
                    'value' => $$key,
                    'criteria' => ($key === 'id' || str_ends_with($key, '_id')) ? '=' : 'like'
                ];
            }
        }

        return $this->searchInternal(Offer::class, $criteria);
    }

    /**
     * Retrieves a list of offers.
     *
     * @param int $limit The maximum number of offers to retrieve (default is 500).
     * @param int $offset The offset for pagination (default is 0).
     *
     * @return array The offers.
     */
    public function getOffers(int $limit = 500, int $offset = 0): array
    {
        return $this->getInternal(Offer::class, null, $limit, $offset);
    }

    /**
     * Retrieves the offer corresponding to the given ID.
     *
     * @param int $id The identifier of the offer to retrieve.
     *
     * @return ?Offer The offer object if found, or null if unavailable.
     */
    public function getOffer(int $id): ?Offer
    {
        /** @noinspection PhpIncompatibleReturnTypeInspection */
        return $this->getInternal(Offer::class, $id);
    }

    /**
     * Creates a new offer using the provided offer data.
     *
     * @param Offer $offer The offer object containing the details to be created.
     *
     * @return Offer The created offer object if successful, or null if the operation fails.
     *
     * @throws BexioException
     */
    public function createOffer(Offer $offer): Offer
    {
        /** @noinspection PhpIncompatibleReturnTypeInspection */
        return $this->createInternal($offer);
    }

    /**
     * Updates the specified offer with the given details.
     *
     * @param Offer $offer The offer object containing updated information.
     *
     * @return Offer The updated offer object if the operation is successful.
     *
     * @throws BexioException If the update request fails.
     */
    public function updateOffer(Offer $offer): Offer
    {
        /** @noinspection PhpIncompatibleReturnTypeInspection */
        return $this->updateInternal($offer);
    }

    /**
     * Deletes the specified offer from the system.
     *
     * @param Offer $offer The offer object to delete.
     *
     * @return bool True if the offer was successfully deleted.
     *
     * @throws BexioException If the deletion fails.
     */
    public function deleteOffer(Offer $offer): bool
    {
        return $this->deleteInternal($offer);
    }

    /**
     * Searches for contacts based on the provided criteria.
     *
     * @param int|null $id The ID of the contact.
     * @param string|null $name_1 The first name of the contact.
     * @param string|null $name_2 The last name of the contact.
     * @param string|null $nr The contact number.
     * @param string|null $address The address of the contact.
     * @param string|null $mail The primary email of the contact.
     * @param string|null $mail_second The secondary email of the contact.
     * @param string|null $postcode The postcode of the contact's address.
     * @param string|null $city The city of the contact's address.
     * @param int|null $country_id The country ID associated with the contact.
     * @param string|null $contact_group_ids A string of contact group IDs.
     * @param string|null $contact_type_id The contact type ID.
     * @param string|null $updated_at The last updated timestamp.
     * @param int|null $user_id The user ID associated with the contact.
     * @param string|null $phone_fixed The fixed phone number of the contact.
     * @param string|null $phone_mobile The mobile phone number of the contact.
     * @param string|null $fax The fax number of the contact.
     *
     * @return array An array of Contact objects that match the search criteria.
     */
    public function searchContact(
        ?int    $id = null,
        ?string $name_1 = null,
        ?string $name_2 = null,
        ?string $nr = null,
        ?string $address = null,
        ?string $mail = null,
        ?string $mail_second = null,
        ?string $postcode = null,
        ?string $city = null,
        ?int    $country_id = null,
        ?string $contact_group_ids = null,
        ?string $contact_type_id = null,
        ?string $updated_at = null,
        ?int    $user_id = null,
        ?string $phone_fixed = null,
        ?string $phone_mobile = null,
        ?string $fax = null
    ): array
    {
        $c = new Contact();
        $criteria = [];
        foreach ($c->attributes() as $key) {
            if (isset($$key) && $$key !== null) {
                $criteria[] = [
                    'field' => $key,
                    'value' => $$key,
                    'criteria' => ($key === 'id' || str_ends_with($key, '_id')) ? '=' : 'like'
                ];
            }
        }

        return $this->searchInternal(Contact::class, $criteria);
    }

    /**
     * Retrieves a list of contacts.
     *
     * @param int $limit The maximum number of contacts to retrieve (default is 500).
     * @param int $offset The starting index for retrieving contacts (default is 0).
     *
     * @return array The contacts.
     */
    public function getContacts(int $limit = 500, int $offset = 0): array
    {
        return $this->getInternal(Contact::class, null, $limit, $offset);
    }

    /**
     * Retrieves the contact corresponding to the given ID.
     *
     * @param int $id The identifier of the contact to retrieve.
     *
     * @return ?Contact The contact object if found, or null if unavailable.
     */
    public function getContact(int $id): ?Contact
    {
        /** @noinspection PhpIncompatibleReturnTypeInspection */
        return $this->getInternal(Contact::class, $id);
    }

    /**
     * Creates a new contact using the provided contact data.
     *
     * @param Contact $contact The contact object containing the details to be created.
     *
     * @return Contact The created contact object if successful, or null if the operation fails.
     *
     * @throws BexioException
     */
    public function createContact(Contact $contact): Contact
    {
        /** @noinspection PhpIncompatibleReturnTypeInspection */
        return $this->createInternal($contact);
    }

    /**
     * Updates the specified contact with the given details.
     *
     * @param Contact $contact The contact object containing updated information.
     *
     * @return Contact The updated contact object if the operation is successful.
     *
     * @throws BexioException If the update request fails.
     */
    public function updateContact(Contact $contact): Contact
    {
        /** @noinspection PhpIncompatibleReturnTypeInspection */
        return $this->updateInternal($contact);
    }

    /**
     * Deletes the specified contact from the system.
     *
     * @param Contact $contact The contact object to delete.
     *
     * @return bool True if the contact was successfully deleted.
     *
     * @throws BexioException If the deletion fails.
     */
    public function deleteContact(Contact $contact): bool
    {
        return $this->deleteInternal($contact);
    }

    /**
     * Searches for salutations based on the provided name.
     *
     * @param string|null $name The name or part of the name to search for. Can be null to apply no name filtering.
     *
     * @return Salutation[] An array of salutation objects matching the search criteria, or an empty array if no matches
     * are found.
     */
    public function searchSalutation(?string $name = null): array
    {
        $s = new Salutation();
        $criteria = [];
        foreach ($s->attributes() as $key) {
            if (isset($$key) && $$key !== null) {
                $criteria[] = [
                    'field' => $key,
                    'value' => $$key,
                    'criteria' => ($key === 'id' || str_ends_with($key, '_id')) ? '=' : 'like'
                ];
            }
        }

        return $this->searchInternal(Salutation::class, $criteria);
    }

    /**
     * Retrieves a list of salutations.
     *
     * @param int $limit The maximum number of salutations to retrieve (default is 500).
     * @param int $offset The offset for pagination (default is 0).
     *
     * @return array The salutations.
     */
    public function getSalutations(int $limit = 500, int $offset = 0): array
    {
        return $this->getInternal(Salutation::class, null, $limit, $offset);
    }

    /**
     * Retrieves the salutation corresponding to the given ID.
     *
     * @param int $id The identifier of the salutation to retrieve.
     *
     * @return Salutation|null The salutation object if found, or null if unavailable.
     */
    public function getSalutation(int $id): ?Salutation
    {
        /** @noinspection PhpIncompatibleReturnTypeInspection */
        return $this->getInternal(Salutation::class, $id);
    }

    /**
     * Creates a new salutation with the given data.
     *
     * @param Salutation $salutation The salutation object containing the data to be created.
     *
     * @return Salutation The created salutation object.
     *
     * @throws BexioException If the creation request fails.
     */
    public function createSalutation(Salutation $salutation): Salutation
    {
        /** @noinspection PhpIncompatibleReturnTypeInspection */
        return $this->createInternal($salutation);
    }

    /**
     * Updates the specified salutation with the given details.
     *
     * @param Salutation $salutation The salutation object containing updated information.
     *
     * @return Salutation The updated salutation object if the operation is successful.
     *
     * @throws BexioException If the update request fails.
     */
    public function updateSalutation(Salutation $salutation): Salutation
    {
        /** @noinspection PhpIncompatibleReturnTypeInspection */
        return $this->updateInternal($salutation);
    }

    /**
     * Deletes the specified salutation from the system.
     *
     * @param Salutation $salutation The salutation object to delete.
     *
     * @return bool True if the salutation was successfully deleted.
     *
     * @throws BexioException If the deletion fails.
     */
    public function deleteSalutation(Salutation $salutation): bool
    {
        return $this->deleteInternal($salutation);
    }

    /**
     * Searches for titles based on the provided name.
     *
     * @param string|null $name The name or part of the name to search for. Can be null to apply no name filtering.
     *
     * @return Title[] An array of title objects matching the search criteria, or an empty array if no matches
     * are found.
     */
    public function searchTitle(?string $name = null): array
    {
        $t = new Title();
        $criteria = [];
        foreach ($t->attributes() as $key) {
            if (isset($$key) && $$key !== null) {
                $criteria[] = [
                    'field' => $key,
                    'value' => $$key,
                    'criteria' => ($key === 'id' || str_ends_with($key, '_id')) ? '=' : 'like'
                ];
            }
        }

        return $this->searchInternal(Title::class, $criteria);
    }

    /**
     * Retrieves a list of titles.
     *
     * @param int $limit The maximum number of titles to retrieve (default is 500).
     * @param int $offset The offset for pagination (default is 0).
     *
     * @return array The titles.
     */
    public function getTitles(int $limit = 500, int $offset = 0): array
    {
        return $this->getInternal(Title::class, null, $limit, $offset);
    }

    /**
     * Retrieves the title corresponding to the given ID.
     *
     * @param int $id The identifier of the title to retrieve.
     *
     * @return Title|null The title object if found, or null if unavailable.
     */
    public function getTitle(int $id): ?Title
    {
        /** @noinspection PhpIncompatibleReturnTypeInspection */
        return $this->getInternal(Title::class, $id);
    }

    /**
     * Creates a new title with the given data.
     *
     * @param Title $title The title object containing the data to be created.
     *
     * @return Title The created title object.
     *
     * @throws BexioException If the creation request fails.
     */
    public function createTitle(Title $title): Title
    {
        /** @noinspection PhpIncompatibleReturnTypeInspection */
        return $this->createInternal($title);
    }

    /**
     * Updates the specified title with the given details.
     *
     * @param Title $title The title object containing updated information.
     *
     * @return Title The updated title object if the operation is successful.
     *
     * @throws BexioException If the update request fails.
     */
    public function updateTitle(Title $title): Title
    {
        /** @noinspection PhpIncompatibleReturnTypeInspection */
        return $this->updateInternal($title);
    }

    /**
     * Deletes the specified title from the system.
     *
     * @param Title $title The title object to delete.
     *
     * @return bool True if the title was successfully deleted.
     *
     * @throws BexioException If the deletion fails.
     */
    public function deleteTitle(Title $title): bool
    {
        return $this->deleteInternal($title);
    }

    /**
     * Searches for countries based on the provided parameters.
     *
     * @param string|null $name The name of the country.
     * @param string|null $name_short The short name of the country.
     * @param string|null $iso3166_alpha2 The ISO 3166-1 alpha-2 code of the country.
     *
     * @return Country[] An array of country objects matching the search criteria.
     */
    public function searchCountry(
        ?string $name = null,
        ?string $name_short = null,
        ?string $iso3166_alpha2 = null
    ): array
    {
        $c = new Country();
        $criteria = [];
        foreach ($c->attributes() as $key) {
            if (isset($$key) && $$key !== null) {
                $criteria[] = [
                    'field' => $key,
                    'value' => $$key,
                    'criteria' => ($key === 'id' || str_ends_with($key, '_id')) ? '=' : 'like'
                ];
            }
        }

        return $this->searchInternal(Country::class, $criteria);
    }

    /**
     * Retrieves a list of countries.
     *
     * @param int $limit The maximum number of countries to retrieve (default is 500).
     * @param int $offset The offset for pagination (default is 0).
     *
     * @return Country[] An array of country objects.
     */
    public function getCountries(int $limit = 500, int $offset = 0): array
    {
        return $this->getInternal(Country::class, null, $limit, $offset);
    }

    /**
     * Retrieves the country corresponding to the given ID.
     *
     * @param int $id The identifier of the country to retrieve.
     *
     * @return Country|null The country object if found, or null if unavailable.
     */
    public function getCountry(int $id): ?Country
    {
        /** @noinspection PhpIncompatibleReturnTypeInspection */
        return $this->getInternal(Country::class, $id);
    }

    /**
     * Creates a new country.
     *
     * @param Country $country The country object to create.
     *
     * @return Country The created country object.
     *
     * @throws BexioException If the creation fails.
     */
    public function createCountry(Country $country): Country
    {
        /** @noinspection PhpIncompatibleReturnTypeInspection */
        return $this->createInternal($country);
    }

    /**
     * Updates an existing country.
     *
     * @param Country $country The country object to update.
     *
     * @return Country The updated country object.
     *
     * @throws BexioException If the update fails.
     */
    public function updateCountry(Country $country): Country
    {
        /** @noinspection PhpIncompatibleReturnTypeInspection */
        return $this->updateInternal($country);
    }

    /**
     * Deletes a country.
     *
     * @param Country $country The country object to delete.
     *
     * @return bool True if the deletion was successful.
     *
     * @throws BexioException If the deletion fails.
     */
    public function deleteCountry(Country $country): bool
    {
        return $this->deleteInternal($country);
    }

    /**
     * Searches for languages based on the provided parameters.
     *
     * @param string|null $name The name of the language.
     * @param string|null $iso_639_1 The ISO 639-1 code of the language.
     *
     * @return Language[] An array of language objects matching the search criteria.
     */
    public function searchLanguage(?string $name = null, ?string $iso_639_1 = null): array
    {
        $l = new Language();
        $criteria = [];
        foreach ($l->attributes() as $key) {
            if (isset($$key) && $$key !== null) {
                $criteria[] = [
                    'field' => $key,
                    'value' => $$key,
                    'criteria' => ($key === 'id' || str_ends_with($key, '_id')) ? '=' : 'like'
                ];
            }
        }

        return $this->searchInternal(Language::class, $criteria);
    }

    /**
     * Retrieves a list of languages.
     *
     * @param int $limit The maximum number of languages to retrieve (default is 500).
     * @param int $offset The offset for pagination (default is 0).
     *
     * @return Language[] An array of language objects.
     */
    public function getLanguages(int $limit = 500, int $offset = 0): array
    {
        return $this->getInternal(Language::class, null, $limit, $offset);
    }
}
