<?php

function Forum_before_Q_responseExtras()
{
	Q_Response::addStylesheet('css/Forum.css', '@end');
	Q_Response::addScript('js/Forum.js', 'Forum');
	if (Q_Request::isIE()) {
		header("X-UA-Compatible", "IE=edge");
	}
	header('Vary: User-Agent');
	Q_Response::addStylesheet('https://fonts.googleapis.com/css?family=Open+Sans:400italic,400,300,700', 'Forum');
}
