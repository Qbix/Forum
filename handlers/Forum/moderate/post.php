<?php

/**
 * Moderation actions on topics: close, pin, archive, move.
 * POST params: topicId, action (close|open|pin|unpin|archive|unarchive|move), categoryId (for move)
 */
function Forum_moderate_post($params)
{
	$loggedIn = Users::loggedInUser(true);
	Q_Request::requireFields(array('topicId', 'action'), true);

	$communityId = Users::communityId();
	$isAdmin = Users::roles(null, array("$communityId/admin"));
	$isMod = Users::roles(null, array("$communityId/moderator"));
	if (!$isAdmin && !$isMod) {
		throw new Users_Exception_NotAuthorized();
	}

	$topicId = (int)$_REQUEST['topicId'];
	$action = $_REQUEST['action'];
	$name = Forum::topicName($topicId);

	$stream = Streams_Stream::fetch($communityId, $communityId, $name);
	if (!$stream) {
		throw new Q_Exception_MissingRow(array(
			'table' => 'topic', 'criteria' => "id=$topicId"
		));
	}

	$attrs = $stream->getAllAttributes();

	switch ($action) {
		case 'close':
			$attrs['closed'] = true;
			break;
		case 'open':
			$attrs['closed'] = false;
			break;
		case 'pin':
			$attrs['pinned'] = true;
			break;
		case 'unpin':
			$attrs['pinned'] = false;
			break;
		case 'archive':
			$attrs['archived'] = true;
			break;
		case 'unarchive':
			$attrs['archived'] = false;
			break;
		case 'move':
			$newCategoryId = (int)Q::ifset($_REQUEST, 'categoryId', 0);
			if (!$newCategoryId) {
				throw new Q_Exception_MissingParam(array('param' => 'categoryId'));
			}
			// Remove from old category
			$oldRel = Streams_RelatedTo::select()
				->where(array(
					'fromPublisherId' => $communityId,
					'fromStreamName' => $name,
					'type' => 'Forum/topic'
				))->fetchDbRow();
			if ($oldRel) {
				Streams::unrelate(
					$communityId, $communityId, $oldRel->toStreamName,
					'Forum/topic', $communityId, $name,
					array('skipAccess' => true)
				);
			}
			// Add to new category
			$newCatName = Forum::categoryName($newCategoryId);
			Streams::relate(
				$communityId, $communityId, $newCatName,
				'Forum/topic', $communityId, $name,
				array('skipAccess' => true, 'weight' => time())
			);
			break;
		default:
			throw new Q_Exception_WrongValue(array(
				'field' => 'action', 'range' => 'close, open, pin, unpin, archive, unarchive, move'
			));
	}

	$stream->setAttribute($attrs);
	$stream->changed();

	// Post a system message about the moderation action
	Streams_Message::post($loggedIn->id, $communityId, $name, array(
		'type' => 'Streams/changed',
		'content' => '',
		'instructions' => Q::json_encode(array(
			'moderationAction' => $action,
			'moderator' => $loggedIn->id
		))
	), true);

	Q_Response::setSlot('data', array('action' => $action));
}
