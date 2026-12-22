<?php

function Forum_import_post($params)
{
	// Require logged-in user with owners or admins role
	$user = Users::loggedInUser(true);
	$communityId = Users::communityId();
	$roles = Users::roles($communityId, null, array(), $user->id);
	$allowed = false;
	foreach ($roles as $r) {
		if (in_array($r->name, array('Users/owners', 'Users/admins'))) {
			$allowed = true;
			break;
		}
	}
	if (!$allowed) {
		throw new Users_Exception_NotAuthorized();
	}

	Q_Request::requireFields(array('dbHost', 'dbName', 'dbUser'), true);

	$host = trim($_REQUEST['dbHost']);
	$dbName = trim($_REQUEST['dbName']);
	$dbUser = trim($_REQUEST['dbUser']);
	$dbPassword = isset($_REQUEST['dbPassword']) ? $_REQUEST['dbPassword'] : '';
	$port = !empty($_REQUEST['dbPort']) ? (int)$_REQUEST['dbPort'] : 5432;
	$sourceId = !empty($_REQUEST['sourceId']) ? trim($_REQUEST['sourceId']) : 'discourse';
	$importEmails = !empty($_REQUEST['importEmails']);
	$includePMs = !empty($_REQUEST['includePMs']);
	$includeWhispers = !empty($_REQUEST['includeWhispers']);
	$limitTopics = !empty($_REQUEST['limitTopics']) ? (int)$_REQUEST['limitTopics'] : 0;
	$dryRun = !empty($_REQUEST['dryRun']);

	$dsn = "pgsql:host=$host;port=$port;dbname=$dbName";

	try {
		$pdo = new PDO($dsn, $dbUser, $dbPassword);
		$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
	} catch (PDOException $e) {
		throw new Q_Exception("Database connection failed: " . $e->getMessage());
	}

	$log = array();
	$import = new Forum_Import_Discourse($pdo, array(
		'sourceId' => $sourceId,
		'dryRun' => $dryRun,
		'importEmails' => $importEmails,
		'includePrivateMessages' => $includePMs,
		'includeWhispers' => $includeWhispers,
		'limitTopics' => $limitTopics,
		'log' => function ($m) use (&$log) {
			$log[] = $m;
		}
	));

	$stats = $import->run();

	Q_Response::setSlot('data', array(
		'stats' => $stats,
		'log' => $log,
		'dryRun' => $dryRun
	));
}
