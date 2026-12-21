# Test specification

The [Craft 6 integration suite](Feature/DatastarTest.php) covers:

- Datastar action URLs for GET, QUERY, POST, PUT, PATCH, and DELETE, including CSRF headers and action options.
- Action configuration round trips and validation of reserved names and unsupported values.
- The published site and control panel bundles.
- Twig output, explicit patch tags, signal decoding, and Craft template rendering events.
- Action dispatch through Laravel route middleware, including signed parameters.
- Rejection of invalid action configuration and unauthenticated control panel requests.

See [Testing](README.md) for the commands.
