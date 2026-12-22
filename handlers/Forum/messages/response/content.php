<?php

/**
 * Private messages inbox.
 */
function Forum_messages_response_content($params)
{
	$loggedIn = Users::loggedInUser(true);
	$communityId = Users::communityId();

	// Private messages are topics with the "private" attribute
	// that the user has access to (participated in)
	$participating = Streams_Participant::select()
		->where(array(
			'userId' => $loggedIn->id,
			'publisherId' => $communityId,
			'state' => 'participating'
		))
		->where("streamName LIKE 'Forum/pm/%'")
		->orderBy('updatedTime', false)
		->limit(50)
		->fetchDbRows();

	$threads = array();
	foreach ($participating as $p) {
		$stream = Streams_Stream::fetch($communityId, $communityId, $p->streamName);
		if ($stream) {
			$threads[] = $stream;
		}
	}

	Q_Response::addStylesheet('css/forum.css');
	Q_Response::addScript('js/pages/messages.js');
	Q_Response::setSlot('title', 'Messages — Forum');

	return Q::view('Forum/content/messages.php', compact(
		'threads', 'communityId', 'loggedIn'
	));
}
