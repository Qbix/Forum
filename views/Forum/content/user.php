<div id="content" class="Forum_user">
	<div class="Forum_header">
		<div class="Forum_breadcrumbs">
			<a href="<?php echo Q_Request::baseUrl() ?>/categories">Categories</a>
			<span class="Forum_sep">/</span>
			<span>User Profile</span>
		</div>
	</div>

	<div class="Forum_profileCard">
		<div class="Forum_profileAvatar">
			<div class="Forum_avatar Forum_avatar_large" title="<?php echo Q_Html::text($displayName) ?>">
				<?php echo strtoupper(substr($displayName, 0, 1)) ?>
			</div>
		</div>
		<div class="Forum_profileInfo">
			<h1><?php echo Q_Html::text($displayName) ?></h1>
			<?php if ($discourseInfo): ?>
			<div class="Forum_profileMeta">
				<?php if (!empty($discourseInfo['trustLevel'])): ?>
				<span class="Forum_badge">Trust Level <?php echo (int)$discourseInfo['trustLevel'] ?></span>
				<?php endif; ?>
				<?php if (!empty($discourseInfo['admin'])): ?>
				<span class="Forum_badge Forum_badge_admin">Admin</span>
				<?php endif; ?>
				<?php if (!empty($discourseInfo['moderator'])): ?>
				<span class="Forum_badge Forum_badge_mod">Moderator</span>
				<?php endif; ?>
			</div>
			<?php endif; ?>
			<div class="Forum_profileStats">
				<span><?php echo $postCount ?> post<?php echo $postCount !== 1 ? 's' : '' ?></span>
				<span>Joined <?php echo date('M Y', strtotime($user->insertedTime ?: 'now')) ?></span>
			</div>
			<?php if ($loggedIn && $loggedIn->id !== $userId): ?>
			<a href="<?php echo Q_Request::baseUrl() ?>/messages?to=<?php echo urlencode($userId) ?>"
			   class="Forum_btn Forum_btn_small">Message</a>
			<?php endif; ?>
		</div>
	</div>

	<?php if (!empty($recentPosts)): ?>
	<h2>Recent Activity</h2>
	<div class="Forum_activityList">
		<?php foreach ($recentPosts as $msg):
			$topic = Q::ifset($topicStreams, $msg->streamName, null);
			if (!$topic) continue;
			$topicParts = explode('/', $msg->streamName);
			$topicId = end($topicParts);
			$instr = $msg->getAllInstructions();
			$postNum = Q::ifset($instr, 'postNumber', 1);
			$deleted = !empty($instr['deleted']);
		?>
		<div class="Forum_activityItem <?php echo $deleted ? 'Forum_deleted' : '' ?>">
			<a href="<?php echo Q_Request::baseUrl() ?>/topic/<?php echo $topicId ?>#post-<?php echo $postNum ?>">
				<?php echo Q_Html::text($topic->title) ?>
			</a>
			<span class="Forum_activityDate"><?php echo date('M j, Y', strtotime($msg->insertedTime)) ?></span>
			<p class="Forum_activityPreview"><?php echo Q_Html::text(substr($msg->content, 0, 150)) ?><?php echo strlen($msg->content) > 150 ? '...' : '' ?></p>
		</div>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>
</div>
