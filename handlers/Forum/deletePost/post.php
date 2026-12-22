<?php

function Forum_deletePost_post($params)
{
	$loggedIn = Users::loggedInUser(true);
	Q_Request::requireFields(array('topicId', 'postNumber'), true);
	
	$communityId = Users::communityId();
	$topicId = (int)$_REQUEST['topicId'];
	$postNumber = (int)$_REQUEST['postNumber'];
	$name = Forum::topicName($topicId);
	
	$messages = Streams_Message::select()
		->where(array(
			'publisherId' => $communityId,
			'streamName' => $name,
			'type' => 'Forum/post'
		))->fetchDbRows();
	
	$target = null;
	foreach ($messages as $msg) {
		$instr = $msg->getAllInstructions();
		if ((int)Q::ifset($instr, 'postNumber', 0) === $postNumber) {
			$target = $msg;
			break;
		}
	}
	
	if (!$target) {
		throw new Q_Exception_MissingRow(array(
			'table' => 'message', 'criteria' => "postNumber=$postNumber"
		));
	}
	
	$isAdmin = Users::roles(null, array("$communityId/admin"));
	$isMod = Users::roles(null, array("$communityId/moderator"));
	if ($target->byUserId !== $loggedIn->id && !$isAdmin && !$isMod) {
		throw new Users_Exception_NotAuthorized();
	}
	
	// Soft delete: mark as deleted in instructions, replace content
	$instr = $target->getAllInstructions();
	$instr['deleted'] = true;
	$instr['deletedAt'] = date('Y-m-d H:i:s');
	$instr['deletedBy'] = $loggedIn->id;
	$instr['originalContent'] = $target->content;
	$target->content = '[This post has been deleted]';
	$target->instructions = Q::json_encode($instr);
	$target->save();
	
	Q_Response::setSlot('data', array('deleted' => true));
}
