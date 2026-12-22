<?php

function Forum_topic_response_content($params)
{
	$communityId = Users::communityId();
	$topicId = Q_Dispatcher::uri()->topicId;
	if (!$topicId) {
		throw new Q_Exception_MissingParam(array('param' => 'topicId'));
	}

	$name = Forum::topicName($topicId);
	$topic = Streams_Stream::fetch($communityId, $communityId, $name);
	if (!$topic) {
		throw new Q_Exception_MissingRow(array(
			'table' => 'stream',
			'criteria' => "name=$name"
		));
	}

	// Fetch posts (messages) on this topic
	$page = max(1, (int)Q::ifset($_REQUEST, 'page', 1));
	$perPage = 20;
	$offset = ($page - 1) * $perPage;

	$messages = Streams_Message::select()
		->where(array(
			'publisherId' => $communityId,
			'streamName' => $name,
			'type' => 'Forum/post'
		))
		->orderBy('ordinal', true) // ascending
		->limit($perPage, $offset)
		->fetchDbRows();

	$totalPosts = (int)$topic->messageCount;
	$totalPages = max(1, ceil($totalPosts / $perPage));

	// Find which category this topic belongs to
	$categoryStream = null;
	$catRelation = Streams_RelatedTo::select()
		->where(array(
			'toPublisherId' => $communityId,
			'fromPublisherId' => $communityId,
			'fromStreamName' => $name,
			'type' => 'Forum/topic'
		))->fetchDbRow();
	if ($catRelation) {
		$categoryStream = Streams_Stream::fetch(
			$communityId, $communityId, $catRelation->toStreamName
		);
	}

	// Fetch tags
	$tagRelated = Streams::related(
		$communityId, $communityId, $name,
		false, // from this stream
		array(
			'type' => 'Forum/topic',
			'skipAccess' => true
		)
	);
	// Tags are streams that have this topic related TO them
	$tags = array();
	$tagRels = Streams_RelatedTo::select()
		->where(array(
			'fromPublisherId' => $communityId,
			'fromStreamName' => $name,
			'type' => 'Forum/topic'
		))->fetchDbRows();
	foreach ($tagRels as $rel) {
		$tagStream = Streams_Stream::fetch($communityId, $communityId, $rel->toStreamName);
		if ($tagStream && Q::startsWith($rel->toStreamName, 'Forum/tag/')) {
			$tags[] = $tagStream;
		}
	}

	// Collect author info for display
	$authorIds = array();
	foreach ($messages as $msg) {
		$authorIds[$msg->byUserId] = true;
	}
	$authors = array();
	foreach (array_keys($authorIds) as $uid) {
		$u = Users_User::fetch($uid);
		if ($u) $authors[$uid] = $u;
	}

	// Get topic attributes
	$attrs = $topic->getAllAttributes();

	$loggedIn = Users::loggedInUser();

	Q_Response::addScript('js/pages/topic.js');
	Q_Response::addStylesheet('css/forum.css');

	$title = $topic->title . ' — Forum';
	Q_Response::setSlot('title', $title);

	return Q::view('Forum/content/topic.php', compact(
		'topic', 'messages', 'authors', 'categoryStream', 'tags',
		'communityId', 'topicId', 'page', 'totalPages', 'totalPosts',
		'attrs', 'loggedIn', 'name'
	));
}
