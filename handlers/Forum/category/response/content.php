<?php

function Forum_category_response_content($params)
{
	$communityId = Users::communityId();
	$categoryId = Q_Dispatcher::uri()->categoryId;
	if (!$categoryId) {
		throw new Q_Exception_MissingParam(array('param' => 'categoryId'));
	}

	$name = Forum::categoryName($categoryId);
	$category = Streams_Stream::fetch($communityId, $communityId, $name);
	if (!$category) {
		throw new Q_Exception_MissingRow(array(
			'table' => 'stream',
			'criteria' => "name=$name"
		));
	}

	// Fetch topics related to this category, newest first
	$page = max(1, (int)Q::ifset($_REQUEST, 'page', 1));
	$perPage = 30;
	$offset = ($page - 1) * $perPage;

	$related = Streams::related(
		$communityId, $communityId, $name,
		true,
		array(
			'type' => 'Forum/topic',
			'skipAccess' => true,
			'ascending' => false,
			'offset' => $offset,
			'limit' => $perPage
		)
	);

	$topics = !empty($related[1]) ? $related[1] : array();
	$relations = !empty($related[0]) ? $related[0] : array();

	// Subcategories
	$subRelated = Streams::related(
		$communityId, $communityId, $name,
		true,
		array(
			'type' => 'Forum/subcategory',
			'skipAccess' => true
		)
	);
	$subcategories = !empty($subRelated[1]) ? $subRelated[1] : array();

	// Count total topics for pagination
	$totalTopics = Streams_RelatedTo::select('COUNT(*) as c')
		->where(array(
			'toPublisherId' => $communityId,
			'toStreamName' => $name,
			'type' => 'Forum/topic'
		))->fetchAll(PDO::FETCH_ASSOC);
	$totalTopics = !empty($totalTopics[0]['c']) ? (int)$totalTopics[0]['c'] : 0;
	$totalPages = max(1, ceil($totalTopics / $perPage));

	Q_Response::addScript('js/pages/category.js');
	Q_Response::addStylesheet('css/forum.css');

	$title = $category->title . ' — Forum';
	Q_Response::setSlot('title', $title);

	return Q::view('Forum/content/category.php', compact(
		'category', 'topics', 'relations', 'subcategories',
		'communityId', 'categoryId', 'page', 'totalPages', 'totalTopics'
	));
}
