<?php

/**
 * Creates a new topic in the forum.
 * POST params: title, content, categoryId, tags (optional comma-separated)
 */
function Forum_topic_post($params)
{
	$loggedIn = Users::loggedInUser(true);
	Q_Request::requireFields(array('title', 'content', 'categoryId'), true);

	$communityId = Users::communityId();
	$title = trim($_REQUEST['title']);
	$content = trim($_REQUEST['content']);
	$categoryId = (int)$_REQUEST['categoryId'];
	$tags = trim(Q::ifset($_REQUEST, 'tags', ''));

	if (strlen($title) < 3) {
		throw new Q_Exception_WrongValue(array(
			'field' => 'title',
			'range' => 'at least 3 characters'
		));
	}

	$categoryName = Forum::categoryName($categoryId);
	$category = Streams_Stream::fetch($communityId, $communityId, $categoryName);
	if (!$category) {
		throw new Q_Exception_MissingRow(array(
			'table' => 'category',
			'criteria' => "id=$categoryId"
		));
	}

	// Allocate a numeric topic id
	$newTopicId = Forum::nextId($communityId, 'Forum/topic/');
	$topicStreamName = Forum::topicName($newTopicId);

	// Create the topic stream with a deterministic name
	$topicStream = Streams_Stream::fetchOrCreate(
		$loggedIn->id, $communityId, $topicStreamName,
		array(
			'type' => 'Forum/topic',
			'fields' => array(
				'title' => $title,
				'attributes' => Q::json_encode(array(
					'discourseId' => $newTopicId,
					'views' => 0,
					'closed' => false,
					'archived' => false,
					'pinned' => false,
					'visible' => true,
					'importedThrough' => 0
				))
			),
			'relate' => array(
				'publisherId' => $communityId,
				'streamName' => $categoryName,
				'type' => 'Forum/topic',
				'weight' => time()
			),
			'skipAccess' => true
		)
	);

	// Post the first message (the opening post)
	Streams_Message::post($loggedIn->id, $communityId, $topicStreamName, array(
		'type' => 'Forum/post',
		'content' => $content,
		'instructions' => Q::json_encode(array(
			'postNumber' => 1,
			'replyTo' => null,
			'likes' => 0,
			'edited' => false
		))
	), true);

	// Handle tags
	if ($tags) {
		$tagNames = array_filter(array_map('trim', explode(',', $tags)));
		foreach ($tagNames as $tagTitle) {
			$tagStreamName = Forum::tagName($tagTitle);
			Streams_Stream::fetchOrCreate(
				$communityId, $communityId, $tagStreamName,
				array('type' => 'Forum/tag', 'fields' => array('title' => $tagTitle))
			);
			Streams::relate(
				$communityId,
				$communityId, $tagStreamName,
				'Forum/topic',
				$communityId, $topicStreamName,
				array('skipAccess' => true, 'weight' => time())
			);
		}
	}

	Q_Response::setSlot('data', array(
		'topicId' => $newTopicId,
		'streamName' => $topicStreamName
	));
}
