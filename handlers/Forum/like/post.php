<?php

function Forum_like_post($params)
{
	$loggedIn = Users::loggedInUser(true);
	Q_Request::requireFields(array('topicId', 'postNumber'), true);
	
	$communityId = Users::communityId();
	$topicId = (int)$_REQUEST['topicId'];
	$postNumber = (int)$_REQUEST['postNumber'];
	$name = Forum::topicName($topicId);
	
	// Find the message by postNumber in its instructions
	$messages = Streams_Message::select()
		->where(array(
			'publisherId' => $communityId,
			'streamName' => $name,
			'type' => 'Forum/post'
		))
		->fetchDbRows();
	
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
	
	$instr = $target->getAllInstructions();
	$likedBy = Q::ifset($instr, 'likedBy', array());
	$action = 'liked';
	
	if (in_array($loggedIn->id, $likedBy)) {
		// Unlike
		$likedBy = array_values(array_diff($likedBy, array($loggedIn->id)));
		$action = 'unliked';
	} else {
		$likedBy[] = $loggedIn->id;
	}
	
	$instr['likedBy'] = $likedBy;
	$instr['likes'] = count($likedBy);
	$target->instructions = Q::json_encode($instr);
	$target->save();
	
	Q_Response::setSlot('data', array(
		'action' => $action,
		'likes' => count($likedBy)
	));
}
