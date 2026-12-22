<?php

/**
 * Admin actions: create/edit/delete categories.
 * POST params: action (createCategory|editCategory|deleteCategory), plus category fields
 */
function Forum_admin_post($params)
{
	$loggedIn = Users::loggedInUser(true);
	$communityId = Users::communityId();
	$isAdmin = Users::roles(null, array("$communityId/admin"));
	if (!$isAdmin) {
		throw new Users_Exception_NotAuthorized();
	}

	$action = Q::ifset($_REQUEST, 'action', '');

	switch ($action) {
		case 'createCategory':
			$title = trim(Q::ifset($_REQUEST, 'title', ''));
			$description = trim(Q::ifset($_REQUEST, 'description', ''));
			$color = trim(Q::ifset($_REQUEST, 'color', '0088CC'));
			$parentId = Q::ifset($_REQUEST, 'parentId', null);

			if (strlen($title) < 1) {
				throw new Q_Exception_WrongValue(array(
					'field' => 'title', 'range' => 'at least 1 character'
				));
			}

			$newId = Forum::nextId($communityId, 'Forum/category/');
			$catName = Forum::categoryName($newId);

			$stream = Streams_Stream::fetchOrCreate(
				$communityId, $communityId, $catName,
				array(
					'type' => 'Forum/category',
					'fields' => array(
						'title' => $title,
						'content' => $description,
						'attributes' => Q::json_encode(array(
							'discourseId' => $newId,
							'slug' => Q_Utils::normalize($title),
							'color' => $color,
							'readRestricted' => false
						))
					),
					'skipAccess' => true
				)
			);

			$parentName = $parentId
				? Forum::categoryName((int)$parentId)
				: Forum::rootName();
			Streams::relate(
				$communityId, $communityId, $parentName,
				'Forum/subcategory', $communityId, $catName,
				array('skipAccess' => true, 'weight' => time())
			);

			Q_Response::setSlot('data', array(
				'categoryId' => $newId, 'action' => 'created'
			));
			break;

		case 'editCategory':
			$categoryId = (int)Q::ifset($_REQUEST, 'categoryId', 0);
			if (!$categoryId) {
				throw new Q_Exception_MissingParam(array('param' => 'categoryId'));
			}
			$catName = Forum::categoryName($categoryId);
			$stream = Streams_Stream::fetch($communityId, $communityId, $catName);
			if (!$stream) {
				throw new Q_Exception_MissingRow(array(
					'table' => 'category', 'criteria' => "id=$categoryId"
				));
			}

			if (isset($_REQUEST['title'])) {
				$stream->title = trim($_REQUEST['title']);
			}
			if (isset($_REQUEST['description'])) {
				$stream->content = trim($_REQUEST['description']);
			}
			if (isset($_REQUEST['color'])) {
				$attrs = $stream->getAllAttributes();
				$attrs['color'] = trim($_REQUEST['color']);
				$stream->setAttribute($attrs);
			}
			if (isset($_REQUEST['readRestricted'])) {
				$attrs = $stream->getAllAttributes();
				$attrs['readRestricted'] = !empty($_REQUEST['readRestricted']);
				$stream->setAttribute($attrs);
				$stream->readLevel = !empty($_REQUEST['readRestricted']) ? 0 : 40;
			}
			$stream->changed();

			Q_Response::setSlot('data', array('action' => 'updated'));
			break;

		case 'deleteCategory':
			$categoryId = (int)Q::ifset($_REQUEST, 'categoryId', 0);
			if (!$categoryId) {
				throw new Q_Exception_MissingParam(array('param' => 'categoryId'));
			}
			$catName = Forum::categoryName($categoryId);

			// Check no topics in this category
			$topicCount = Streams_RelatedTo::select('COUNT(*) as c')
				->where(array(
					'toPublisherId' => $communityId,
					'toStreamName' => $catName,
					'type' => 'Forum/topic'
				))->fetchAll(PDO::FETCH_ASSOC);
			if (!empty($topicCount[0]['c']) && (int)$topicCount[0]['c'] > 0) {
				throw new Q_Exception(array(
					'message' => 'Cannot delete a category that contains topics. Move them first.'
				));
			}

			// Remove relations and delete the stream
			Streams_RelatedTo::delete()
				->where(array(
					'fromPublisherId' => $communityId,
					'fromStreamName' => $catName
				))->execute();
			Streams_RelatedTo::delete()
				->where(array(
					'toPublisherId' => $communityId,
					'toStreamName' => $catName
				))->execute();

			$stream = Streams_Stream::fetch($communityId, $communityId, $catName);
			if ($stream) {
				$stream->closedTime = date('Y-m-d H:i:s');
				$stream->save();
			}

			Q_Response::setSlot('data', array('action' => 'deleted'));
			break;

		default:
			throw new Q_Exception_WrongValue(array(
				'field' => 'action',
				'range' => 'createCategory, editCategory, deleteCategory'
			));
	}
}
