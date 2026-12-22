<?php

/**
 * Create a new private message thread.
 * POST params: recipientId, title, content
 */
function Forum_messages_post($params)
{
	$loggedIn = Users::loggedInUser(true);
	Q_Request::requireFields(array('recipientId', 'title', 'content'), true);

	$communityId = Users::communityId();
	$recipientId = $_REQUEST['recipientId'];
	$title = trim($_REQUEST['title']);
	$content = trim($_REQUEST['content']);

	$recipient = Users_User::fetch($recipientId);
	if (!$recipient) {
		throw new Q_Exception_MissingRow(array(
			'table' => 'user', 'criteria' => "id=$recipientId"
		));
	}

	// Create a PM stream with a unique name
	$pmId = Forum::nextId($communityId, 'Forum/pm/');
	$pmName = "Forum/pm/$pmId";

	$stream = Streams_Stream::fetchOrCreate(
		$loggedIn->id, $communityId, $pmName,
		array(
			'type' => 'Forum/topic',
			'fields' => array(
				'title' => $title,
				'readLevel' => 0,
				'writeLevel' => 0,
				'attributes' => Q::json_encode(array(
					'private' => true,
					'participants' => array($loggedIn->id, $recipientId)
				))
			),
			'skipAccess' => true
		)
	);

	// Grant access to both participants
	foreach (array($loggedIn->id, $recipientId) as $uid) {
		$access = new Streams_Access();
		$access->publisherId = $communityId;
		$access->streamName = $pmName;
		$access->ofUserId = $uid;
		$access->readLevel = 40;
		$access->writeLevel = 23;
		$access->adminLevel = 0;
		$access->save(true);

		// Join as participant
		$stream->join(array('userId' => $uid, 'skipAccess' => true));
	}

	// Post the first message
	Streams_Message::post($loggedIn->id, $communityId, $pmName, array(
		'type' => 'Forum/post',
		'content' => $content,
		'instructions' => Q::json_encode(array(
			'postNumber' => 1,
			'replyTo' => null,
			'likes' => 0,
			'edited' => false
		))
	), true);

	Q_Response::setSlot('data', array(
		'pmId' => $pmId,
		'streamName' => $pmName
	));
}
