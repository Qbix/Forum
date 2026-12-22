<?php

function Q_response_dashboard()
{	
	$app = Q::app();
	$slogan = "Powered by Qbix.";
	$user = Users::loggedInUser(false, false);
	$text = Q_Text::get("Forum/content");
	$isMobile = Q_Request::isMobile();

	if ($user) {
		$tabs = array('home' => $text['dashboard']["Home"]);
	} else {
		$tabs = array('welcome' => $text['dashboard']["Welcome"]);
	}
	$tabs = array_merge($tabs, array(
		'about' => $text['dashboard']["About"]
	));
	$urls = array(
		'welcome' => 'Forum/welcome',
		'home' => 'Forum/home',
		'about' => 'Forum/about'
	);
	return Q::view("$app/dashboard.php", @compact('slogan', 'user', 'tabs', 'urls', 'text', 'isMobile'));
}
