<div id="content" class="Forum_topic">
	<?php
		$catId = $categoryStream ? Q::ifset($categoryStream->getAllAttributes(), 'discourseId', 0) : 0;
		if (!$catId && $categoryStream) {
			$parts = explode('/', $categoryStream->name);
			$catId = end($parts);
		}
	?>
	<div class="Forum_header">
		<div class="Forum_breadcrumbs">
			<a href="<?php echo Q_Request::baseUrl() ?>/categories">Categories</a>
			<?php if ($categoryStream): ?>
			<span class="Forum_sep">/</span>
			<a href="<?php echo Q_Request::baseUrl() ?>/category/<?php echo $catId ?>">
				<?php echo Q_Html::text($categoryStream->title) ?>
			</a>
			<?php endif; ?>
		</div>
	</div>

	<div class="Forum_topicHeader">
		<h1><?php echo Q_Html::text($topic->title) ?></h1>
		<div class="Forum_topicMeta">
			<?php if (!empty($attrs['closed'])): ?>
			<span class="Forum_badge Forum_badge_closed">Closed</span>
			<?php endif; ?>
			<?php if (!empty($attrs['archived'])): ?>
			<span class="Forum_badge Forum_badge_archived">Archived</span>
			<?php endif; ?>
			<?php if (!empty($attrs['pinned'])): ?>
			<span class="Forum_badge Forum_badge_pinned">Pinned</span>
			<?php endif; ?>
			<?php if (!empty($tags)): ?>
			<div class="Forum_tagList">
				<?php foreach ($tags as $tag): ?>
				<span class="Forum_tag"><?php echo Q_Html::text($tag->title) ?></span>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
			<span class="Forum_views"><?php echo (int)Q::ifset($attrs, 'views', 0) ?> views</span>
			<?php if ($loggedIn): ?>
			<button class="Forum_btn Forum_btn_small Forum_subscribeBtn"
			        data-topic-id="<?php echo $topicId ?>" data-subscribed="0">🔔 Watch</button>
			<?php endif; ?>
		</div>
		<?php
			$isAdmin = $loggedIn && Users::roles(null, array("$communityId/admin"));
			$isMod = $loggedIn && Users::roles(null, array("$communityId/moderator"));
		?>
		<?php if ($isAdmin || $isMod): ?>
		<div class="Forum_modBar">
			<?php if (empty($attrs['closed'])): ?>
			<button class="Forum_btn Forum_btn_small Forum_modBtn" data-action="close" data-topic-id="<?php echo $topicId ?>">🔒 Close</button>
			<?php else: ?>
			<button class="Forum_btn Forum_btn_small Forum_modBtn" data-action="open" data-topic-id="<?php echo $topicId ?>">🔓 Open</button>
			<?php endif; ?>
			<?php if (empty($attrs['pinned'])): ?>
			<button class="Forum_btn Forum_btn_small Forum_modBtn" data-action="pin" data-topic-id="<?php echo $topicId ?>">📌 Pin</button>
			<?php else: ?>
			<button class="Forum_btn Forum_btn_small Forum_modBtn" data-action="unpin" data-topic-id="<?php echo $topicId ?>">📌 Unpin</button>
			<?php endif; ?>
			<?php if (empty($attrs['archived'])): ?>
			<button class="Forum_btn Forum_btn_small Forum_modBtn" data-action="archive" data-topic-id="<?php echo $topicId ?>">📦 Archive</button>
			<?php else: ?>
			<button class="Forum_btn Forum_btn_small Forum_modBtn" data-action="unarchive" data-topic-id="<?php echo $topicId ?>">📦 Unarchive</button>
			<?php endif; ?>
		</div>
		<?php endif; ?>
	</div>

	<div class="Forum_posts">
		<?php foreach ($messages as $msg):
			$instructions = $msg->getAllInstructions();
			$postNumber = Q::ifset($instructions, 'postNumber', $msg->ordinal);
			$replyTo = Q::ifset($instructions, 'replyTo', null);
			$likes = (int)Q::ifset($instructions, 'likes', 0);
			$authorId = $msg->byUserId;
			$author = Q::ifset($authors, $authorId, null);
			$authorName = $author ? ($author->username ?: $author->displayName()) : 'Unknown';
			$postDate = date('M j, Y g:i A', strtotime($msg->insertedTime));
			$isOP = ($postNumber <= 1);
		?>
		<div class="Forum_post <?php echo $isOP ? 'Forum_post_op' : '' ?>"
		     id="post-<?php echo $postNumber ?>"
		     data-post-number="<?php echo $postNumber ?>">
			<div class="Forum_postAside">
				<a href="<?php echo Q_Request::baseUrl() ?>/user/<?php echo urlencode($authorId) ?>">
					<div class="Forum_avatar" title="<?php echo Q_Html::text($authorName) ?>"
						 style="background:hsl(<?php echo abs(crc32($authorId)) % 360 ?>,55%,50%)">
						<?php echo strtoupper(substr($authorName, 0, 1)) ?>
					</div>
				</a>
			</div>
			<div class="Forum_postMain">
				<div class="Forum_postHeader">
					<span class="Forum_authorName"><a href="<?php echo Q_Request::baseUrl() ?>/user/<?php echo urlencode($authorId) ?>"><?php echo Q_Html::text($authorName) ?></a></span>
					<span class="Forum_postDate"><?php echo $postDate ?></span>
					<?php if ($replyTo): ?>
					<a href="#post-<?php echo $replyTo ?>" class="Forum_replyIndicator">
						↩ reply to #<?php echo $replyTo ?>
					</a>
					<?php endif; ?>
				</div>
				<div class="Forum_postContent">
					<?php echo Forum_Markdown::render($msg->content) ?>
				</div>
				<div class="Forum_postActions">
					<?php if ($loggedIn): ?>
					<button class="Forum_btn Forum_btn_small Forum_likeBtn"
					        data-topic-id="<?php echo $topicId ?>"
					        data-post-number="<?php echo $postNumber ?>">
						<?php
							$likedBy = Q::ifset($instructions, 'likedBy', array());
							$userLiked = in_array($loggedIn->id, $likedBy);
						?>
						<span class="Forum_likeIcon"><?php echo $userLiked ? '❤️' : '🤍' ?></span>
						<span class="Forum_likeCount"><?php echo $likes ?></span>
					</button>
					<?php elseif ($likes > 0): ?>
					<span class="Forum_likes">❤️ <?php echo $likes ?></span>
					<?php endif; ?>
					<?php if ($loggedIn && empty($attrs['closed'])): ?>
					<button class="Forum_btn Forum_btn_small Forum_replyBtn"
					        data-post-number="<?php echo $postNumber ?>">
						Reply
					</button>
					<?php endif; ?>
					<?php if ($loggedIn && ($loggedIn->id === $authorId || Users::roles(null, array("$communityId/admin")))): ?>
					<button class="Forum_btn Forum_btn_small Forum_editBtn"
					        data-topic-id="<?php echo $topicId ?>"
					        data-post-number="<?php echo $postNumber ?>">
						Edit
					</button>
					<?php endif; ?>
					<?php if ($loggedIn && ($loggedIn->id === $authorId || Users::roles(null, array("$communityId/admin", "$communityId/moderator")))): ?>
					<button class="Forum_btn Forum_btn_small Forum_deleteBtn"
					        data-topic-id="<?php echo $topicId ?>"
					        data-post-number="<?php echo $postNumber ?>">
						Delete
					</button>
					<?php endif; ?>
					<?php if (!empty($instructions['edited'])): ?>
					<span class="Forum_editedTag" title="Edited <?php echo Q_Html::text(Q::ifset($instructions, 'editedAt', '')) ?>">✏️ edited</span>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php endforeach; ?>
	</div>

	<?php if ($totalPages > 1): ?>
	<div class="Forum_pagination">
		<?php for ($i = 1; $i <= $totalPages; $i++): ?>
		<a href="?page=<?php echo $i ?>"
		   class="Forum_pageLink <?php echo $i === $page ? 'Forum_pageCurrent' : '' ?>">
			<?php echo $i ?>
		</a>
		<?php endfor; ?>
	</div>
	<?php endif; ?>

	<?php if ($loggedIn && empty($attrs['closed'])): ?>
	<div class="Forum_replyBox" id="Forum_replyBox">
		<h3>Reply</h3>
		<input type="hidden" id="Forum_replyTo" value="" />
		<div id="Forum_replyToIndicator" class="Forum_replyToIndicator" style="display:none">
			Replying to post <span id="Forum_replyToNum"></span>
			<button id="Forum_clearReplyTo" class="Forum_btn Forum_btn_small">✕</button>
		</div>
		<textarea id="Forum_replyContent" class="Forum_textarea" rows="6"
		          placeholder="Type your reply... (Markdown supported)"></textarea>
		<div class="Forum_replyActions">
			<label class="Forum_btn Forum_btn_small Forum_uploadBtn" title="Attach file">
				📎 Attach
				<input type="file" id="Forum_uploadFile" style="display:none"
				       accept="image/*,.pdf,.txt,.zip,.tar" />
			</label>
			<button id="Forum_submitReply" class="Forum_btn Forum_btn_primary"
			        data-topic-id="<?php echo $topicId ?>">
				Post Reply
			</button>
		</div>
		<div id="Forum_uploadStatus" class="Forum_uploadStatus" style="display:none"></div>
	</div>
	<?php elseif (!$loggedIn): ?>
	<div class="Forum_loginPrompt">
		<p>Log in to reply to this topic.</p>
	</div>
	<?php elseif (!empty($attrs['closed'])): ?>
	<div class="Forum_closedNotice">
		<p>This topic is closed and no longer accepts replies.</p>
	</div>
	<?php endif; ?>
</div>
