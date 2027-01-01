<?php declare(strict_types = 1);

use App\Bootstrap;
use Nette\Application\Application;

// Prevent worker script termination when a client connection is interrupted
ignore_user_abort(true);

require __DIR__ . '/../vendor/autoload.php';

// Boot outside the loop, compiled container class is loaded only once
$configurator = Bootstrap::boot();

// Called when a request is received, superglobals, php://input and the like are reset.
// Services such as request, response, session or application keep state of the request,
// so each request needs its own container.
$handler = static function () use ($configurator): void {
	$configurator
		->createContainer()
		->getByType(Application::class)
		->run();
};

// Tracy keeps references to services of every container, so restart the worker regularly to release memory (0 = never)
$maxRequests = (int) ($_SERVER['MAX_REQUESTS'] ?? 500);
for ($nbRequests = 0; !$maxRequests || $nbRequests < $maxRequests; ++$nbRequests) {
	$keepRunning = \frankenphp_handle_request($handler);

	// Do something after sending the HTTP response
	// $myApp->terminate();

	// Call the garbage collector to reduce the chances of it being triggered in the middle of a page generation
	gc_collect_cycles();

	// If we are not supposed to keep running, break the loop
	if (!$keepRunning) {
		break;
	}
}

// Cleanup
// $container->shutdown();
