<div id="content" class="Forum_categories">
	<div class="Forum_tabBar">
		<a href="<?php echo Q_Request::baseUrl() ?>/categories" class="active">Categories</a>
	</div>

	<?php if (Users::loggedInUser()): ?>
	<div style="margin-bottom:16px; text-align:right;">
		<a href="<?php echo Q_Request::baseUrl() ?>/newTopic" class="Forum_btn Forum_btn_primary">+ New Topic</a>
	</div>
	<?php endif; ?>

	<?php if (empty($categories)): ?>
	<p class="Forum_empty">No categories yet.</p>
	<?php else: ?>
	<div class="Forum_categoryList">
		<?php foreach ($categories as $catName => $cat):
			$attrs = $cat->getAllAttributes();
			$color = Q::ifset($attrs, 'color', '0088CC');
			$catId = Q::ifset($attrs, 'discourseId', 0);
			$count = Q::ifset($topicCounts, $catName, 0);
			$restricted = !empty($attrs['readRestricted']);
		?>
		<div class="Forum_categoryCard" data-category-id="<?php echo $catId ?>">
			<div class="Forum_categoryColor" style="background-color: #<?php echo Q_Html::text($color) ?>"></div>
			<div class="Forum_categoryBody">
				<h2>
					<a href="<?php echo Q_Request::baseUrl() ?>/category/<?php echo $catId ?>">
						<?php echo Q_Html::text($cat->title) ?>
					</a>
					<?php if ($restricted): ?>
					<span class="Forum_badge Forum_badge_restricted" title="Restricted">🔒</span>
					<?php endif; ?>
				</h2>
				<?php if ($cat->content): ?>
				<p class="Forum_categoryDesc"><?php echo Q_Html::text($cat->content) ?></p>
				<?php endif; ?>
				<div class="Forum_categoryMeta">
					<span><?php echo $count ?> topic<?php echo $count !== 1 ? 's' : '' ?></span>
				</div>
				<?php if (!empty($subcategories[$catName])): ?>
				<div class="Forum_subcategories">
					<?php foreach ($subcategories[$catName] as $subName => $sub):
						$subAttrs = $sub->getAllAttributes();
						$subId = Q::ifset($subAttrs, 'discourseId', 0);
						$subColor = Q::ifset($subAttrs, 'color', 'aaa');
					?>
					<a href="<?php echo Q_Request::baseUrl() ?>/category/<?php echo $subId ?>"
					   class="Forum_subcategoryChip"
					   style="border-left-color: #<?php echo Q_Html::text($subColor) ?>">
						<?php echo Q_Html::text($sub->title) ?>
					</a>
					<?php endforeach; ?>
				</div>
				<?php endif; ?>
			</div>
		</div>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>
</div>
