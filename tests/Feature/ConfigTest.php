<?php

/**
 * Tests the Datastar config model.
 */

use craft\helpers\Json;
use putyourlightson\datastar\Datastar;
use putyourlightson\datastar\models\Config;
use yii\web\BadRequestHttpException;

test('Datastar configuration round-trips with its own signature', function() {
    $attributes = ['siteId' => 1, 'route' => 'test', 'params' => ['search' => 'bicycles']];
    $config = new Config($attributes);

    expect(Config::fromHashed($config->getHashed())?->getAttributes())->toBe($attributes);
});

test('Datastar rejects legacy configuration signatures', function() {
    $legacyConfig = Craft::$app->getSecurity()->hashData(Json::encode([
        'siteId' => 1,
        'route' => 'test',
        'params' => ['search' => 'bicycles'],
    ]));

    expect(Config::fromHashed($legacyConfig))->toBeNull();
});

test('Craft rejects Datastar configuration as a signed redirect', function() {
    $config = new Config(['siteId' => 1, 'route' => 'test', 'params' => ['search' => 'bicycles']]);
    $request = Craft::$app->getRequest();
    $bodyParams = $request->getBodyParams();

    try {
        $redirect = 'entries/123';
        $request->setBodyParams(['redirect' => Craft::$app->getSecurity()->hashData($redirect)]);
        expect($request->getValidatedBodyParam('redirect'))->toBe($redirect);

        $request->setBodyParams(['redirect' => $config->getHashed()]);
        expect(fn() => $request->getValidatedBodyParam('redirect'))
            ->toThrow(BadRequestHttpException::class);
    } finally {
        $request->setBodyParams($bodyParams);
    }
});

test('Test that creating a config model containing the signals variable name is invalid', function() {
    $config = new Config([
        'route' => 'test',
        'params' => [Datastar::getInstance()->settings->signalsVariableName => 1],
    ]);

    expect($config->validateParams())
        ->toBeFalse();
});

test('Test that creating a config model containing an object param is invalid', function() {
    $config = new Config([
        'route' => 'test',
        'params' => ['object' => new stdClass()],
    ]);

    expect($config->validateParams())
        ->toBeFalse();
});
