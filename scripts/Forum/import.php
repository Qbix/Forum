<?php

/**
 * Imports a Discourse forum from its Postgres database into Streams.
 * Run it through the app: php scripts/Forum/import.php --dsn ...
 */

$help = <<<EOT
Usage: php scripts/Forum/import.php --dsn DSN [options]

  --dsn DSN             PDO DSN of the Discourse database, e.g. pgsql:host=localhost;dbname=discourse
  --user NAME           Database user (a read-only role is recommended)
  --password PASS       Database password, or set DISCOURSE_DB_PASSWORD
  --source-id ID        Name of this forum in Users_ExternalTo.appId (default: discourse)
  --import-emails       Create users from their primary email addresses
  --include-pms         Include private messages
  --include-whispers    Include staff whispers
  --limit-topics N      Stop after N topics (trial run)
  --dry-run             Read and count only; write nothing

EOT;

$opts = getopt('', array(
	'dsn:', 'user:', 'password:', 'source-id:', 'import-emails', 'include-pms',
	'include-whispers', 'limit-topics:', 'dry-run', 'help'
));
if (isset($opts['help']) or empty($opts['dsn'])) {
	die($help);
}
$password = isset($opts['password']) ? $opts['password'] : getenv('DISCOURSE_DB_PASSWORD');
$pdo = new PDO($opts['dsn'], Q::ifset($opts, 'user', null), $password ?: null);

$import = new Forum_Import_Discourse($pdo, array(
	'sourceId' => Q::ifset($opts, 'source-id', 'discourse'),
	'dryRun' => isset($opts['dry-run']),
	'importEmails' => isset($opts['import-emails']),
	'includePrivateMessages' => isset($opts['include-pms']),
	'includeWhispers' => isset($opts['include-whispers']),
	'limitTopics' => (int)Q::ifset($opts, 'limit-topics', 0),
	'log' => function ($m) { echo $m . PHP_EOL; }
));
$stats = $import->run();
echo json_encode($stats) . PHP_EOL;
