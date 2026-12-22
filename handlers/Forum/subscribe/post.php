<?php

/**
 * Subscribe/unsubscribe to a topic for notifications.
 * POST params: topicId, subscribe (1 or 0)
 */
function Forum_subscribe_post($params)
{
	$loggedIn = Users::loggedInUser(true);
	Q_Request::requireFields(array('topicId'), true);

	$communityId = Users::communityId();
	$topicId = (int)$_REQUEST['topicId'];
	$subscribe = !empty($_REQUEST['subscribe']);
	$name = Forum::topicName($topicId);

	$stream = Streams_Stream::fetch($communityId, $communityId, $name);
	if (!$stream) {
		throw new Q_Exception_MissingRow(array(
			'table' => 'topic', 'criteria' => "id=$topicId"
		));
	}

	if ($subscribe) {
		$stream->subscribe(array('userId' => $loggedIn->id, 'skipAccess' => true));
		$action = 'subscribed';
	} else {
		$stream->unsubscribe(array('userId' => $loggedIn->id, 'skipAccess' => true));
		$action = 'unsubscribed';
	}

	Q_Response::setSlot('data', array('action' => $action));
}
