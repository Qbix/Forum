<?php

/**
 * Upload a file attachment for a forum post.
 * Returns the URL of the uploaded file, which can be inserted as a markdown image or link.
 * POST params: file (uploaded file)
 */
function Forum_upload_post($params)
{
	$loggedIn = Users::loggedInUser(true);
	$communityId = Users::communityId();

	if (empty($_FILES['file'])) {
		throw new Q_Exception_MissingParam(array('param' => 'file'));
	}

	$file = $_FILES['file'];
	if ($file['error'] !== UPLOAD_ERR_OK) {
		throw new Q_Exception(array('message' => 'Upload failed with error code ' . $file['error']));
	}

	// Size limit: 10MB
	$maxSize = Q_Config::get('Forum', 'upload', 'maxSize', 10 * 1024 * 1024);
	if ($file['size'] > $maxSize) {
		throw new Q_Exception_WrongValue(array(
			'field' => 'file',
			'range' => 'under ' . round($maxSize / 1024 / 1024) . 'MB'
		));
	}

	// Allowed types
	$allowed = Q_Config::get('Forum', 'upload', 'allowedTypes', array(
		'image/jpeg', 'image/png', 'image/gif', 'image/webp',
		'application/pdf', 'text/plain',
		'application/zip', 'application/x-tar'
	));
	$finfo = finfo_open(FILEINFO_MIME_TYPE);
	$mime = finfo_file($finfo, $file['tmp_name']);
	finfo_close($finfo);

	if (!in_array($mime, $allowed)) {
		throw new Q_Exception_WrongValue(array(
			'field' => 'file type',
			'range' => implode(', ', $allowed)
		));
	}

	// Save to files directory
	$app = Q::app();
	$uploadDir = APP_FILES_DIR . DS . $app . DS . 'uploads' . DS . 'Forum' . DS . 'attachments';
	if (!is_dir($uploadDir)) {
		mkdir($uploadDir, 0775, true);
	}

	$ext = pathinfo($file['name'], PATHINFO_EXTENSION);
	$safeName = Q_Utils::normalize(pathinfo($file['name'], PATHINFO_FILENAME));
	$uniqueName = $safeName . '_' . substr(md5(uniqid()), 0, 8) . '.' . $ext;
	$dest = $uploadDir . DS . $uniqueName;

	move_uploaded_file($file['tmp_name'], $dest);

	$url = Q_Request::baseUrl() . '/Q/uploads/Forum/attachments/' . $uniqueName;

	// Is it an image?
	$isImage = strpos($mime, 'image/') === 0;
	$markdown = $isImage
		? '![' . $file['name'] . '](' . $url . ')'
		: '[' . $file['name'] . '](' . $url . ')';

	Q_Response::setSlot('data', array(
		'url' => $url,
		'markdown' => $markdown,
		'filename' => $uniqueName,
		'isImage' => $isImage
	));
}
