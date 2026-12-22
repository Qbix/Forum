<?php

function Forum_newTopic_response_content($params)
{
	$communityId = Users::communityId();
	$loggedIn = Users::loggedInUser(true); // require login

	$categoryId = Q::ifset($_REQUEST, 'categoryId', null);
	$category = null;
	if ($categoryId) {
		$category = Streams_Stream::fetch(
			$communityId, $communityId, Forum::categoryName($categoryId)
		);
	}

	// Fetch all categories for the dropdown
	$rootName = Forum::rootName();
	$related = Streams::related(
		$communityId, $communityId, $rootName,
		true,
		array(
			'type' => 'Forum/subcategory',
			'skipAccess' => true
		)
	);
	$allCategories = !empty($related[1]) ? $related[1] : array();

	// Also get subcategories
	$subCats = array();
	foreach ($allCategories as $catName => $catStream) {
		$sub = Streams::related(
			$communityId, $communityId, $catName,
			true,
			array('type' => 'Forum/subcategory', 'skipAccess' => true)
		);
		if (!empty($sub[1])) {
			foreach ($sub[1] as $subName => $subStream) {
				$subCats[$subName] = $subStream;
			}
		}
	}
	$allCategories = array_merge($allCategories, $subCats);

	Q_Response::addScript('js/pages/newTopic.js');
	Q_Response::addStylesheet('css/forum.css');

	$title = 'New Topic — Forum';
	Q_Response::setSlot('title', $title);

	return Q::view('Forum/content/newTopic.php', compact(
		'allCategories', 'category', 'categoryId', 'communityId', 'loggedIn'
	));
}
