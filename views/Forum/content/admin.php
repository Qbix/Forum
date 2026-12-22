<div id="content" class="Forum_admin">
	<div class="Forum_header">
		<h1>Admin Panel</h1>
		<a href="<?php echo Q_Request::baseUrl() ?>/import" class="Forum_btn Forum_btn_secondary" style="margin-left:auto;">Import from Discourse</a>
	</div>

	<div class="Forum_adminStats">
		<div class="Forum_statCard">
			<span class="Forum_statNum"><?php echo $totalUsers ?></span>
			<span class="Forum_statLabel">Users</span>
		</div>
		<div class="Forum_statCard">
			<span class="Forum_statNum"><?php echo $totalTopics ?></span>
			<span class="Forum_statLabel">Topics</span>
		</div>
		<div class="Forum_statCard">
			<span class="Forum_statNum"><?php echo $totalPosts ?></span>
			<span class="Forum_statLabel">Posts</span>
		</div>
	</div>

	<h2>Categories</h2>

	<div class="Forum_adminCategories">
		<?php foreach ($categories as $catName => $cat):
			$attrs = $cat->getAllAttributes();
			$catId = Q::ifset($attrs, 'discourseId', 0);
			$color = Q::ifset($attrs, 'color', '0088CC');
		?>
		<div class="Forum_adminCategoryRow" data-category-id="<?php echo $catId ?>">
			<span class="Forum_categoryDot" style="background:#<?php echo Q_Html::text($color) ?>"></span>
			<span class="Forum_adminCatTitle"><?php echo Q_Html::text($cat->title) ?></span>
			<?php if (!empty($attrs['readRestricted'])): ?>
			<span class="Forum_badge Forum_badge_restricted">Restricted</span>
			<?php endif; ?>
			<div class="Forum_adminCatActions">
				<button class="Forum_btn Forum_btn_small Forum_editCatBtn"
				        data-category-id="<?php echo $catId ?>"
				        data-title="<?php echo Q_Html::text($cat->title) ?>"
				        data-description="<?php echo Q_Html::text($cat->content) ?>"
				        data-color="<?php echo Q_Html::text($color) ?>">
					Edit
				</button>
				<button class="Forum_btn Forum_btn_small Forum_deleteCatBtn"
				        data-category-id="<?php echo $catId ?>">
					Delete
				</button>
			</div>
		</div>
		<?php endforeach; ?>
	</div>

	<h3>Create New Category</h3>
	<form id="Forum_createCategoryForm" class="Forum_form">
		<div class="Forum_formRow">
			<input type="text" name="title" class="Forum_input" placeholder="Category name" required />
			<input type="text" name="description" class="Forum_input" placeholder="Description (optional)" />
			<input type="color" name="color" value="#0088CC" class="Forum_colorInput" />
			<select name="parentId" class="Forum_select Forum_selectSmall">
				<option value="">Top level</option>
				<?php foreach ($categories as $catName => $cat):
					$attrs = $cat->getAllAttributes();
					$catId = Q::ifset($attrs, 'discourseId', 0);
				?>
				<option value="<?php echo $catId ?>"><?php echo Q_Html::text($cat->title) ?></option>
				<?php endforeach; ?>
			</select>
			<button type="submit" class="Forum_btn Forum_btn_primary">Create</button>
		</div>
	</form>
</div>
