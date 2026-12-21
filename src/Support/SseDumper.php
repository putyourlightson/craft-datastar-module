<?php
/**
 * @copyright Copyright (c) PutYourLightsOn
 */

namespace PutYourLightsOn\Datastar\Support;

use PutYourLightsOn\Datastar\Sse;
use Symfony\Component\VarDumper\Cloner\Data;
use Symfony\Component\VarDumper\Dumper\HtmlDumper;

class SseDumper extends HtmlDumper
{
    public function __construct(private readonly Sse $sse)
    {
        parent::__construct();
    }

    public function dump(Data $data, $output = null, array $extraDisplayOptions = []): ?string
    {
        $result = parent::dump($data, true, $extraDisplayOptions);

        $this->sse->dump($result);

        return $result;
    }
}
