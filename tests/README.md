# Testing

Run the integration tests from a Craft 6 project with this module, the Datastar plugin, and PHPUnit 12 installed. Use a disposable database with Craft and Datastar installed. Plugin installation publishes the assets checked by the suite.

```shell
APP_ENV=testing php vendor/bin/phpunit -c vendor/putyourlightson/craft-datastar-module/phpunit.xml --fail-on-risky
```

To run PHPUnit from the module checkout, set `DATASTAR_TEST_PROJECT` to the Craft project’s absolute path.

```shell
composer phpstan
composer check-cs
```
