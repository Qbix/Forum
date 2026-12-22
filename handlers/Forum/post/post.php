<?php

/**
 * Posts a reply to a topic.
 * POST params: topicId, content, replyToPostNumber (optional)
 */
function Forum_post_post($params)
{
	$loggedIn = Users::loggedInUser(true);
	Q_Request::requireFields(array('topicId', 'content'), true);

	$communityId = Users::communityId();
	$topicId = (int)$_REQUEST['topicId'];
	$content = trim($_REQUEST['content']);
	$replyTo = Q::ifset($_REQUEST, 'replyToPostNumber', null);
	if ($replyTo !== null) $replyTo = (int)$replyTo;

	if (strlen($content) < 1) {
		throw new Q_Exception_WrongValue(array(
			'field' => 'content',
			'range' => 'at least 1 character'
		));
	}

	$name = Forum::topicName($topicId);
	$topic = Streams_Stream::fetch($communityId, $communityId, $name);
	if (!$topic) {
		throw new Q_Exception_MissingRow(array(
			'table' => 'topic',
			'criteria' => "id=$topicId"
		));
	}

	$attrs = $topic->getAllAttributes();
	if (!empty($attrs['closed'])) {
		throw new Q_Exception(array(
			'message' => 'This topic is closed'
		));
	}

	$postNumber = (int)$topic->messageCount + 1;

	$message = Streams_Message::post($loggedIn->id, $communityId, $name, array(
		'type' => 'Forum/post',
		'content' => $content,
		'instructions' => Q::json_encode(array(
			'postNumber' => $postNumber,
			'replyTo' => $replyTo,
			'likes' => 0,
			'edited' => false
		))
	), true);

	// Update the bumped weight in the category relation
	$catRel = Streams_RelatedTo::select()
		->where(array(
			'fromPublisherId' => $communityId,
			'fromStreamName' => $name,
			'type' => 'Forum/topic'
		))->fetchDbRow();
	if ($catRel) {
		$catRel->weight = time();
		$catRel->save();
	}

	Q_Response::setSlot('data', array(
		'postNumber' => $postNumber,
		'ordinal' => $message[0][$communityId][$name]->ordinal
	));
}
