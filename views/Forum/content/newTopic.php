<div id="content" class="Forum_newTopic">
	<div class="Forum_header">
		<div class="Forum_breadcrumbs">
			<a href="<?php echo Q_Request::baseUrl() ?>/categories">Categories</a>
			<span class="Forum_sep">/</span>
			<span>New Topic</span>
		</div>
	</div>

	<h1>Create a New Topic</h1>

	<form id="Forum_newTopicForm" class="Forum_form">
		<div class="Forum_formGroup">
			<label for="Forum_topicTitle">Title</label>
			<input type="text" id="Forum_topicTitle" name="title"
			       class="Forum_input" placeholder="Topic title"
			       required minlength="3" maxlength="255" />
		</div>

		<div class="Forum_formGroup">
			<label for="Forum_topicCategory">Category</label>
			<select id="Forum_topicCategory" name="categoryId" class="Forum_select" required>
				<option value="">Select a category...</option>
				<?php foreach ($allCategories as $catName => $cat):
					$catAttrs = $cat->getAllAttributes();
					$catId = Q::ifset($catAttrs, 'discourseId', 0);
					if (!$catId) {
						$parts = explode('/', $catName);
						$catId = end($parts);
					}
					$restricted = !empty($catAttrs['readRestricted']);
					if ($restricted) continue;
					$selected = ($categoryId && $catId == $categoryId) ? 'selected' : '';
				?>
				<option value="<?php echo $catId ?>" <?php echo $selected ?>>
					<?php echo Q_Html::text($cat->title) ?>
				</option>
				<?php endforeach; ?>
			</select>
		</div>

		<div class="Forum_formGroup">
			<label for="Forum_topicContent">Content</label>
			<textarea id="Forum_topicContent" name="content"
			          class="Forum_textarea" rows="12"
			          placeholder="Write your post here... (Markdown supported)"
			          required></textarea>
		</div>

		<div class="Forum_formGroup">
			<label for="Forum_topicTags">Tags <span class="Forum_optional">(optional, comma-separated)</span></label>
			<input type="text" id="Forum_topicTags" name="tags"
			       class="Forum_input" placeholder="e.g. help, feature-request" />
		</div>

		<div class="Forum_formActions">
			<button type="submit" id="Forum_submitTopic" class="Forum_btn Forum_btn_primary">
				Create Topic
			</button>
			<a href="<?php echo Q_Request::baseUrl() ?>/categories" class="Forum_btn">Cancel</a>
		</div>
	</form>
</div>
