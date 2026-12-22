<?php

function Forum_categories_response_content($params)
{
	$communityId = Users::communityId();
	$rootName = Forum::rootName();

	// Fetch the root category stream
	$root = Streams_Stream::fetch($communityId, $communityId, $rootName);

	// Fetch all subcategories related to root
	$categories = array();
	if ($root) {
		$related = Streams::related(
			$communityId, $communityId, $rootName,
			true, // isCategory
			array(
				'type' => 'Forum/subcategory',
				'skipAccess' => true
			)
		);
		if (!empty($related[1])) {
			$categories = $related[1]; // the streams
		}
	}

	// For each category, count topics
	$topicCounts = array();
	foreach ($categories as $name => $stream) {
		$topicCounts[$name] = Streams_RelatedTo::select('COUNT(*) as c')
			->where(array(
				'toPublisherId' => $communityId,
				'toStreamName' => $name,
				'type' => 'Forum/topic'
			))->fetchAll(PDO::FETCH_ASSOC);
		$topicCounts[$name] = !empty($topicCounts[$name][0]['c'])
			? (int)$topicCounts[$name][0]['c'] : 0;
	}

	// Also fetch subcategories for each category
	$subcategories = array();
	foreach ($categories as $name => $stream) {
		$sub = Streams::related(
			$communityId, $communityId, $name,
			true,
			array(
				'type' => 'Forum/subcategory',
				'skipAccess' => true
			)
		);
		if (!empty($sub[1])) {
			$subcategories[$name] = $sub[1];
		}
	}

	Q_Response::addScript('js/pages/categories.js');
	Q_Response::addStylesheet('css/forum.css');

	$title = 'Categories';
	Q_Response::setSlot('title', $title);

	return Q::view('Forum/content/categories.php', compact(
		'categories', 'topicCounts', 'subcategories', 'communityId'
	));
}
