Q.page("Forum/newTopic", function () {

	$('#Forum_newTopicForm').on('submit', function (e) {
		e.preventDefault();

		var title = $('#Forum_topicTitle').val().trim();
		var categoryId = $('#Forum_topicCategory').val();
		var content = $('#Forum_topicContent').val().trim();
		var tags = $('#Forum_topicTags').val().trim();

		if (!title || title.length < 3) {
			alert('Title must be at least 3 characters.');
			return;
		}
		if (!categoryId) {
			alert('Please select a category.');
			return;
		}
		if (!content) {
			alert('Please enter content for your topic.');
			return;
		}

		var btn = $('#Forum_submitTopic');
		btn.prop('disabled', true).text('Creating...');

		Q.req('Forum/topic', 'data', function (err, response) {
			btn.prop('disabled', false).text('Create Topic');
			if (err) {
				alert('Error: ' + (err.message || 'Failed to create topic'));
				return;
			}
			var data = response.slots && response.slots.data;
			if (data && data.topicId) {
				window.location.href = Q.info.baseUrl + '/topic/' + data.topicId;
			} else {
				window.location.href = Q.info.baseUrl + '/categories';
			}
		}, {
			method: 'POST',
			fields: {
				title: title,
				content: content,
				categoryId: categoryId,
				tags: tags
			}
		});
	});

	return function () {
		$('#Forum_newTopicForm').off('submit');
	};
});
