# Datastar Module for Craft CMS

This package provides the core functionality for the [Datastar plugin](https://github.com/putyourlightson/craft-datastar). You can also use it in the control panel independently of the plugin.

## Installation

Requires Craft CMS 6 and PHP 8.5 or later.

```shell
composer require putyourlightson/craft-datastar-module:^2.0.0
```

Add the Datastar provider to your application’s `bootstrap/providers.php`.

```php
return [
    // …
    PutYourLightsOn\Datastar\DatastarServiceProvider::class,
];
```

Publish the assets and the optional configuration file.

```shell
php artisan vendor:publish --tag=datastar
```

Use Datastar’s `data-star-*` attributes in control-panel templates to avoid conflicts with Craft’s own `data-*` attributes.

```twig
<button data-star-on:click="{{ datastar.get('_datastar/search') }}">Search</button>
```

Read the [Datastar documentation](https://putyourlightson.com/plugins/datastar) for details and the [upgrade guide](https://github.com/putyourlightson/craft-datastar/blob/2.x/UPGRADE.md) when upgrading from Datastar 1.

Report issues in the [Datastar plugin repository](https://github.com/putyourlightson/craft-datastar/issues).

Licensed under the MIT License. Created by [PutYourLightsOn](https://putyourlightson.com/).
