<div id="content" class="Forum_category">
	<?php
		$attrs = $category->getAllAttributes();
		$color = Q::ifset($attrs, 'color', '0088CC');
	?>
	<div class="Forum_header">
		<div class="Forum_breadcrumbs">
			<a href="<?php echo Q_Request::baseUrl() ?>/categories">Categories</a>
			<span class="Forum_sep">/</span>
			<span class="Forum_categoryTitle" style="color: #<?php echo Q_Html::text($color) ?>">
				<?php echo Q_Html::text($category->title) ?>
			</span>
		</div>
		<?php if (Users::loggedInUser()): ?>
		<a href="<?php echo Q_Request::baseUrl() ?>/newTopic?categoryId=<?php echo $categoryId ?>" class="Forum_btn Forum_btn_primary">+ New Topic</a>
		<?php endif; ?>
	</div>

	<?php if ($category->content): ?>
	<p class="Forum_categoryDescription"><?php echo Q_Html::text($category->content) ?></p>
	<?php endif; ?>

	<?php if (!empty($subcategories)): ?>
	<div class="Forum_subcategoryBar">
		<?php foreach ($subcategories as $subName => $sub):
			$subAttrs = $sub->getAllAttributes();
			$subId = Q::ifset($subAttrs, 'discourseId', 0);
			$subColor = Q::ifset($subAttrs, 'color', 'aaa');
		?>
		<a href="<?php echo Q_Request::baseUrl() ?>/category/<?php echo $subId ?>"
		   class="Forum_subcategoryChip"
		   style="border-color: #<?php echo Q_Html::text($subColor) ?>">
			<?php echo Q_Html::text($sub->title) ?>
		</a>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>

	<?php if (empty($topics)): ?>
	<p class="Forum_empty">No topics in this category yet.</p>
	<?php else: ?>
	<table class="Forum_topicTable">
		<thead>
			<tr>
				<th class="Forum_topicCol">Topic</th>
				<th class="Forum_repliesCol">Replies</th>
				<th class="Forum_viewsCol">Views</th>
				<th class="Forum_activityCol">Activity</th>
			</tr>
		</thead>
		<tbody>
		<?php foreach ($topics as $topicName => $t):
			$tAttrs = $t->getAllAttributes();
			$tId = Q::ifset($tAttrs, 'discourseId', 0);
			if (!$tId) {
				$parts = explode('/', $topicName);
				$tId = end($parts);
			}
			$views = Q::ifset($tAttrs, 'views', 0);
			$closed = !empty($tAttrs['closed']);
			$pinned = !empty($tAttrs['pinned']);
			$replies = max(0, (int)$t->messageCount - 1);
			$rel = Q::ifset($relations, $topicName, null);
			$bumped = $rel ? date('M j', (int)$rel->weight) : '';
		?>
		<tr class="Forum_topicRow <?php echo $closed ? 'Forum_closed' : '' ?> <?php echo $pinned ? 'Forum_pinned' : '' ?>"
		    data-topic-id="<?php echo $tId ?>">
			<td class="Forum_topicCol">
				<?php if ($pinned): ?><span class="Forum_pin" title="Pinned">📌</span><?php endif; ?>
				<?php if ($closed): ?><span class="Forum_lock" title="Closed">🔒</span><?php endif; ?>
				<a href="<?php echo Q_Request::baseUrl() ?>/topic/<?php echo $tId ?>">
					<?php echo Q_Html::text($t->title) ?>
				</a>
			</td>
			<td class="Forum_repliesCol"><?php echo $replies ?></td>
			<td class="Forum_viewsCol"><?php echo $views ?></td>
			<td class="Forum_activityCol"><?php echo $bumped ?></td>
		</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php endif; ?>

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
</div>
