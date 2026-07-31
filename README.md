# Bexio Extension for Yii 2
This extension provides an interface to work with RESTful API from bexio to simplify procces.


[![Latest Stable Version](https://poser.pugx.org/simialbi/yii2-bexio/v/stable?format=flat-square)](https://packagist.org/packages/simialbi/yii2-bexio)
[![Total Downloads](https://poser.pugx.org/simialbi/yii2-bexio/downloads?format=flat-square)](https://packagist.org/packages/simialbi/yii2-bexio)
[![License](https://poser.pugx.org/simialbi/yii2-bexio/license?format=flat-square)](https://packagist.org/packages/simialbi/yii2-bexio)
![Build Status](https://github.com/simialbi/yii2-bexio/workflows/build/badge.svg)

## Resources
* [yii2-restclient](https://github.com/simialbi/yii2-rest-client)
* [\yii\db\ActiveRecord](http://www.yiiframework.com/doc-2.0/guide-db-active-record.html)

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

To use this module, configure the module in your application config:
```php
    'modules' => [
        'bexio' => [
            'class' => 'simialbi\yii2\bexio\Module',
            'clientId' => 'your-client-id', // get on https://developer.bexio.com/
            'clientSecret' => 'your-client-secret',
            'scopes' => ['openid', 'profile', 'offline_access', ...] // add application scopes you need here
        ]
    ]
```

See [official documentation](https://docs.bexio.com/#section/Authentication/API-Scopes) for additional application scopes.

Be sure you registered your application on https://developer.bexio.com/ and added the `[[module_id]]/auth/callback` route
as an allowed redirect URL.

## Usage

In your controller where you want to use the Bexio API, include the [OidcBehavior](src/behaviors/OidcBehavior.php). This
behavior ensures that a user possesses a valid Bexio access token in the session prior to executing a controller action.
If the access token is missing, the behavior intercepts the request and redirects the user to an authentication page.

## License

**yii2-bexio** is released under MIT license. See bundled [LICENSE](LICENSE.md) for details.
