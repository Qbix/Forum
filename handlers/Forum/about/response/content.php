<?php
	
function Forum_about_response_content()
{
	$communityId = Users::currentCommunityId(true);
	Q_Response::addStylesheet("css/pages/about.css");
	return Q::view('Forum/content/about.php', compact("communityId"));
}