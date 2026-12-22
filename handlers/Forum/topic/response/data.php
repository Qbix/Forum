<?php

function Forum_topic_response_data($params)
{
	// Return topic data for AJAX refreshes
	$communityId = Users::communityId();
	$topicId = Q_Dispatcher::uri()->topicId;
	if (!$topicId) return null;
	
	$name = Forum::topicName($topicId);
	$topic = Streams_Stream::fetch($communityId, $communityId, $name);
	if (!$topic) return null;
	
	$messages = Streams_Message::select()
		->where(array(
			'publisherId' => $communityId,
			'streamName' => $name,
			'type' => 'Forum/post'
		))
		->orderBy('ordinal', true)
		->fetchDbRows();
	
	$posts = array();
	foreach ($messages as $msg) {
		$instr = $msg->getAllInstructions();
		$author = Users_User::fetch($msg->byUserId);
		$posts[] = array(
			'ordinal' => $msg->ordinal,
			'postNumber' => Q::ifset($instr, 'postNumber', $msg->ordinal),
			'content' => $msg->content,
			'authorId' => $msg->byUserId,
			'authorName' => $author ? ($author->username ?: $author->displayName()) : 'Unknown',
			'insertedTime' => $msg->insertedTime,
			'likes' => (int)Q::ifset($instr, 'likes', 0),
			'replyTo' => Q::ifset($instr, 'replyTo', null),
			'edited' => !empty($instr['edited']),
			'deleted' => !empty($instr['deleted'])
		);
	}
	
	return array(
		'title' => $topic->title,
		'messageCount' => (int)$topic->messageCount,
		'posts' => $posts
	);
}
