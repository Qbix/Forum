<?php

function Forum_user_response_content($params)
{
	$communityId = Users::communityId();
	$userId = Q_Dispatcher::uri()->userId;
	if (!$userId) {
		throw new Q_Exception_MissingParam(array('param' => 'userId'));
	}

	$user = Users_User::fetch($userId);
	if (!$user) {
		throw new Q_Exception_MissingRow(array(
			'table' => 'user', 'criteria' => "id=$userId"
		));
	}

	$postCount = Streams_Message::select('COUNT(*) as c')
		->where(array(
			'publisherId' => $communityId,
			'byUserId' => $userId,
			'type' => 'Forum/post'
		))->fetchAll(PDO::FETCH_ASSOC);
	$postCount = !empty($postCount[0]['c']) ? (int)$postCount[0]['c'] : 0;

	$recentPosts = Streams_Message::select()
		->where(array(
			'publisherId' => $communityId,
			'byUserId' => $userId,
			'type' => 'Forum/post'
		))
		->orderBy('insertedTime', false)
		->limit(10)
		->fetchDbRows();

	$topicStreams = array();
	foreach ($recentPosts as $msg) {
		if (!isset($topicStreams[$msg->streamName])) {
			$topicStreams[$msg->streamName] = Streams_Stream::fetch(
				$communityId, $communityId, $msg->streamName
			);
		}
	}

	$discourseInfo = null;
	$extRows = Users_ExternalTo::select()
		->where(array('userId' => $userId, 'platform' => 'discourse'))
		->limit(1)
		->fetchDbRows();
	if ($extRows) {
		$first = reset($extRows);
		$discourseInfo = $first->getAllExtras();
	}

	$loggedIn = Users::loggedInUser();
	$displayName = $user->username ?: $user->displayName();

	Q_Response::addStylesheet('css/forum.css');
	Q_Response::setSlot('title', $displayName . ' — Forum');

	return Q::view('Forum/content/user.php', compact(
		'user', 'postCount', 'recentPosts', 'topicStreams',
		'discourseInfo', 'communityId', 'loggedIn', 'displayName', 'userId'
	));
}
