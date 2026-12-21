<?php
/**
 * @copyright Copyright (c) PutYourLightsOn
 */

namespace PutYourLightsOn\Datastar\Support;

use PutYourLightsOn\Datastar\Sse;

trait InteractsWithSse
{
    protected function sse(): Sse
    {
        return app(Sse::class);
    }
}
