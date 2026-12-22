<?php

function Forum_import_response_content($params)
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

	Q_Response::addStylesheet('css/forum.css');
	Q_Response::setSlot('title', 'Import from Discourse');

	return Q::view('Forum/content/import.php', compact('communityId'));
}
