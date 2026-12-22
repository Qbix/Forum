<div id="content" class="Forum_search">
	<div class="Forum_header">
		<h1>Search</h1>
	</div>

	<form class="Forum_searchForm" method="GET" action="<?php echo Q_Request::baseUrl() ?>/search">
		<input type="text" name="q" value="<?php echo Q_Html::text($q) ?>"
		       class="Forum_input Forum_searchInput" placeholder="Search topics and posts..."
		       autofocus />
		<button type="submit" class="Forum_btn Forum_btn_primary">Search</button>
	</form>

	<?php if ($q): ?>
	<div class="Forum_searchResults">
		<?php $topicResults = Q::ifset($results, 'topics', array()); ?>
		<?php $postResults = Q::ifset($results, 'posts', array()); ?>
		<?php $postTopics = Q::ifset($results, 'postTopics', array()); ?>
		<?php $authors = Q::ifset($results, 'authors', array()); ?>

		<?php if (empty($topicResults) && empty($postResults)): ?>
		<p class="Forum_empty">No results found for "<?php echo Q_Html::text($q) ?>".</p>
		<?php endif; ?>

		<?php if (!empty($topicResults)): ?>
		<h2>Topics (<?php echo count($topicResults) ?>)</h2>
		<div class="Forum_searchSection">
			<?php foreach ($topicResults as $topic):
				$parts = explode('/', $topic->name);
				$topicId = end($parts);
			?>
			<div class="Forum_searchResult">
				<a href="<?php echo Q_Request::baseUrl() ?>/topic/<?php echo $topicId ?>">
					<?php echo Q_Html::text($topic->title) ?>
				</a>
				<span class="Forum_searchMeta">
					<?php echo (int)$topic->messageCount ?> post<?php echo $topic->messageCount != 1 ? 's' : '' ?>
				</span>
			</div>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>

		<?php if (!empty($postResults)): ?>
		<h2>Posts (<?php echo count($postResults) ?>)</h2>
		<div class="Forum_searchSection">
			<?php foreach ($postResults as $msg):
				$topic = Q::ifset($postTopics, $msg->streamName, null);
				if (!$topic) continue;
				$parts = explode('/', $msg->streamName);
				$topicId = end($parts);
				$instr = $msg->getAllInstructions();
				$postNum = Q::ifset($instr, 'postNumber', 1);
				$author = Q::ifset($authors, $msg->byUserId, null);
				$authorName = $author ? ($author->username ?: 'User') : 'Unknown';
			?>
			<div class="Forum_searchResult">
				<a href="<?php echo Q_Request::baseUrl() ?>/topic/<?php echo $topicId ?>#post-<?php echo $postNum ?>">
					<?php echo Q_Html::text($topic->title) ?>
					<span class="Forum_searchPostNum">#<?php echo $postNum ?></span>
				</a>
				<span class="Forum_searchMeta">
					by <?php echo Q_Html::text($authorName) ?>
					· <?php echo date('M j, Y', strtotime($msg->insertedTime)) ?>
				</span>
				<p class="Forum_searchExcerpt">
					<?php
						$content = $msg->content;
						$pos = stripos($content, $q);
						if ($pos !== false) {
							$start = max(0, $pos - 40);
							$excerpt = substr($content, $start, 120);
							if ($start > 0) $excerpt = '...' . $excerpt;
							if ($start + 120 < strlen($content)) $excerpt .= '...';
							$excerpt = Q_Html::text($excerpt);
							$excerpt = preg_replace('/' . preg_quote(Q_Html::text($q), '/') . '/i',
								'<mark>$0</mark>', $excerpt);
							echo $excerpt;
						} else {
							echo Q_Html::text(substr($content, 0, 120));
							if (strlen($content) > 120) echo '...';
						}
					?>
				</p>
			</div>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>
	</div>
	<?php endif; ?>
</div>
