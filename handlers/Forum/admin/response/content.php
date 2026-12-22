<?php

function Forum_admin_response_content($params)
{
	$loggedIn = Users::loggedInUser(true);
	$communityId = Users::communityId();
	$isAdmin = Users::roles(null, array("$communityId/admin"));
	if (!$isAdmin) {
		throw new Users_Exception_NotAuthorized();
	}

	// Fetch all categories
	$rootName = Forum::rootName();
	$related = Streams::related(
		$communityId, $communityId, $rootName, true,
		array('type' => 'Forum/subcategory', 'skipAccess' => true)
	);
	$categories = !empty($related[1]) ? $related[1] : array();

	// Stats
	$totalTopics = Streams_Stream::select('COUNT(*) as c')
		->where(array('publisherId' => $communityId, 'type' => 'Forum/topic'))
		->fetchAll(PDO::FETCH_ASSOC);
	$totalTopics = (int)Q::ifset($totalTopics, '0', 'c', 0);

	$totalPosts = Streams_Message::select('COUNT(*) as c')
		->where(array('publisherId' => $communityId, 'type' => 'Forum/post'))
		->fetchAll(PDO::FETCH_ASSOC);
	$totalPosts = (int)Q::ifset($totalPosts, '0', 'c', 0);

	$totalUsers = Users_User::select('COUNT(*) as c')
		->fetchAll(PDO::FETCH_ASSOC);
	$totalUsers = (int)Q::ifset($totalUsers, '0', 'c', 0);

	Q_Response::addStylesheet('css/forum.css');
	Q_Response::addScript('js/pages/admin.js');
	Q_Response::setSlot('title', 'Admin — Forum');

	return Q::view('Forum/content/admin.php', compact(
		'categories', 'totalTopics', 'totalPosts', 'totalUsers', 'communityId'
	));
}
