<?php
/**
 * @copyright Copyright (c) PutYourLightsOn
 */

namespace PutYourLightsOn\Datastar\Data;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use JsonException;
use PutYourLightsOn\Datastar\Settings;
use Twig\Error\SyntaxError;

readonly class ActionConfig
{
    public function __construct(
        public int $siteId,
        public string $route,
        public array $params = [],
    ) {
    }

    public static function decode(string $value, Settings $settings): ?self
    {
        try {
            $data = json_decode(Crypt::decryptString($value), true, flags: JSON_THROW_ON_ERROR);
            if (
                ($data['type'] ?? null) !== 'datastar-action' ||
                !is_int($data['siteId'] ?? null) ||
                !is_string($data['route'] ?? null) ||
                !is_array($data['params'] ?? null)
            ) {
                return null;
            }

            $config = new self($data['siteId'], $data['route'], $data['params']);
            $config->validate($settings);
            return $config;
        } catch (DecryptException | JsonException | SyntaxError) {
            return null;
        }
    }

    public function encode(Settings $settings): string
    {
        $this->validate($settings);

        return Crypt::encryptString(json_encode([
            'type' => 'datastar-action',
            'siteId' => $this->siteId,
            'route' => $this->route,
            'params' => $this->params,
        ], JSON_THROW_ON_ERROR));
    }

    private function validate(Settings $settings): void
    {
        if ($this->siteId <= 0 || trim($this->route) === '') {
            throw new SyntaxError('A Datastar action requires a site and a route.');
        }

        $this->validateParams($this->params, $settings->signalsVariableName);
    }

    private function validateParams(array $params, string $signalsVariableName): void
    {
        foreach ($params as $key => $value) {
            if ($key === $signalsVariableName) {
                throw new SyntaxError('Param `' . $signalsVariableName . '` is reserved. Use a different name or modify the name of the signals variable using the `signalsVariableName` config setting.');
            }

            if (is_array($value)) {
                $this->validateParams($value, $signalsVariableName);
            } elseif ($value !== null && !is_scalar($value)) {
                throw new SyntaxError('Param `' . $key . '` must contain only scalar values or arrays in a Datastar request.');
            }
        }
    }
}
