<?php

function Forum_search_response_content($params)
{
	$communityId = Users::communityId();
	$q = trim(Q::ifset($_REQUEST, 'q', ''));
	$results = array('topics' => array(), 'posts' => array());

	if (strlen($q) >= 2) {
		// Search topics by title
		$topics = Streams_Stream::select()
			->where(array(
				'publisherId' => $communityId,
				'type' => 'Forum/topic',
				'title' => new Db_Range(null, true, false, null)
			))
			->where("title LIKE " . Streams_Stream::db()->quote("%$q%"))
			->limit(20)
			->fetchDbRows();
		$results['topics'] = $topics;

		// Search posts by content
		$posts = Streams_Message::select()
			->where(array(
				'publisherId' => $communityId,
				'type' => 'Forum/post'
			))
			->where("content LIKE " . Streams_Message::db()->quote("%$q%"))
			->limit(20)
			->fetchDbRows();

		// Get topic streams for each post
		$postTopics = array();
		foreach ($posts as $msg) {
			if (!isset($postTopics[$msg->streamName])) {
				$postTopics[$msg->streamName] = Streams_Stream::fetch(
					$communityId, $communityId, $msg->streamName
				);
			}
		}
		$results['posts'] = $posts;
		$results['postTopics'] = $postTopics;

		// Get authors
		$authors = array();
		foreach ($posts as $msg) {
			if (!isset($authors[$msg->byUserId])) {
				$authors[$msg->byUserId] = Users_User::fetch($msg->byUserId);
			}
		}
		$results['authors'] = $authors;
	}

	Q_Response::addStylesheet('css/forum.css');
	Q_Response::setSlot('title', ($q ? "Search: $q" : 'Search') . ' — Forum');

	return Q::view('Forum/content/search.php', compact('q', 'results', 'communityId'));
}
