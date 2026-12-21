<?php
/**
 * @copyright Copyright (c) PutYourLightsOn
 */

// Copy to config/craft/datastar.php to override the default Datastar settings.
return [
    /**
     * Whether to register the Datastar script on the frontend.
     */
    'registerScript' => true,

    /**
     * Whether the session should be closed when the event stream begins.
     * This is useful to allow other requests to be processed while the event stream is being sent.
     */
    'shouldCloseSession' => true,

    /**
     * The name of the signals variable that will be injected into Datastar templates.
     */
    'signalsVariableName' => 'signals',

    /**
     * The event options to override the Datastar defaults. Null values will be ignored.
     */
    'defaultEventOptions' => [
        'retryDuration' => null,
    ],

    /**
     * The element options to override the Datastar defaults. Null values will be ignored.
     */
    'defaultElementOptions' => [
        'useViewTransition' => null,
    ],

    /**
     * The signal options to override the Datastar defaults. Null values will be ignored.
     */
    'defaultSignalOptions' => [
        'onlyIfMissing' => null,
    ],

    /**
     * The execute script options to override the Datastar defaults. Null values will be ignored.
     */
    'defaultExecuteScriptOptions' => [
        'autoRemove' => null,
        'attributes' => null,
    ],
];
