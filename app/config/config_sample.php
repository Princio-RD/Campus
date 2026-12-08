<?php
declare(strict_types=1);

$ds = DIRECTORY_SEPARATOR;

/* ------------------------------------------------------------------
 * Fichier .env (racine du projet)
 *   DB_FILE   : nom du fichier SQLite à lire (dans data/)
 *   DB_METHOD : development ou production
 * ------------------------------------------------------------------ */
$envFile = __DIR__ . $ds . '..' . $ds . '..' . $ds . '.env';
$env = is_file($envFile) ? parse_ini_file($envFile, false, INI_SCANNER_RAW) : [];
$env = is_array($env) ? $env : [];

$dbFile = isset($env['DB_FILE']) ? trim((string) $env['DB_FILE']) : '';
if ($dbFile === '') {
	$dbFile = 'boutique.db';
}
$dbFile = ltrim($dbFile, '/\\');

$dbMethod = isset($env['DB_METHOD']) ? strtolower(trim((string) $env['DB_METHOD'])) : 'development';
$debug = ($dbMethod === 'development');

/**********************************************
 *         Application Environment            *
 **********************************************/
// Set your timezone (e.g., 'America/New_York', 'UTC')
date_default_timezone_set('UTC');

// Error reporting level (E_ALL recommended for development)
error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0');

// Character encoding
if (function_exists('mb_internal_encoding') === true) {
	mb_internal_encoding('UTF-8');
}

// Default Locale Change as needed or feel free to remove.
if (function_exists('setlocale') === true) {
	setlocale(LC_ALL, 'fr_FR.UTF-8');
}

/**********************************************
 *           FlightPHP Core Settings          *
 **********************************************/

// Get the $app var to use below
if (empty($app) === true) {
	$app = Flight::app();
}

// This autoloads your code in the app directory so you don't have to require_once everything
// You'll need to namespace your classes with "app\folder\" to include them properly
$app->path(__DIR__ . $ds . '..' . $ds . '..');

// Core config variables
$app->set('flight.base_url', '/',);           // Base URL for your app. Change if app is in a subdirectory (e.g., '/myapp/')
$app->set('flight.case_sensitive', false);    // Set true for case sensitive routes. Default: false
$app->set('flight.log_errors', true);         // Log errors to file. Recommended: true in production
$app->set('flight.handle_errors', false);     // Let Tracy handle errors if false. Set true to use Flight's error handler
$app->set('flight.views.path', __DIR__ . $ds . '..' . $ds . 'views'); // Path to views/templates
$app->set('flight.views.extension', '.php');  // View file extension (e.g., '.php', '.latte')
$app->set('flight.content_length', false);    // Send content length header. Usually false unless required by proxy

// Generate a CSP nonce for each request and store in $app
$nonce = bin2hex(random_bytes(16));
$app->set('csp_nonce', $nonce);

/**********************************************
 *           User Configuration               *
 **********************************************/
return [
	/**************************************
	 *         Database Settings          *
	 **************************************/
	'database' => [
		// Chemin absolu du fichier SQLite lu, construit depuis DB_FILE.
		'file_path' => __DIR__ . $ds . '..' . $ds . '..' . $ds . 'data' . $ds . $dbFile,
		'method'    => $dbMethod,
	],
];
