<?php

function Forum_editPost_post($params)
{
	$loggedIn = Users::loggedInUser(true);
	Q_Request::requireFields(array('topicId', 'postNumber', 'content'), true);
	
	$communityId = Users::communityId();
	$topicId = (int)$_REQUEST['topicId'];
	$postNumber = (int)$_REQUEST['postNumber'];
	$content = trim($_REQUEST['content']);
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
	
	// Only the author or an admin can edit
	$isAdmin = Users::roles(null, array("$communityId/admin"));
	if ($target->byUserId !== $loggedIn->id && !$isAdmin) {
		throw new Users_Exception_NotAuthorized();
	}
	
	$target->content = $content;
	$instr = $target->getAllInstructions();
	$instr['edited'] = true;
	$instr['editedAt'] = date('Y-m-d H:i:s');
	$instr['editedBy'] = $loggedIn->id;
	$target->instructions = Q::json_encode($instr);
	$target->save();
	
	Q_Response::setSlot('data', array('edited' => true));
}
