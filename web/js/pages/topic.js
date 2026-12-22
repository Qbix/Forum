Q.page("Forum/topic", function () {

	// --- Reply ---
	$('.Forum_replyBtn').on('click', function () {
		var postNumber = $(this).data('post-number');
		$('#Forum_replyTo').val(postNumber);
		$('#Forum_replyToNum').text('#' + postNumber);
		$('#Forum_replyToIndicator').show();
		$('#Forum_replyContent').focus();
		$('#Forum_replyBox')[0].scrollIntoView({ behavior: 'smooth' });
	});

	$('#Forum_clearReplyTo').on('click', function () {
		$('#Forum_replyTo').val('');
		$('#Forum_replyToIndicator').hide();
	});

	$('#Forum_submitReply').on('click', function () {
		var btn = $(this);
		var topicId = btn.data('topic-id');
		var content = $('#Forum_replyContent').val().trim();
		var replyTo = $('#Forum_replyTo').val();

		if (!content) { alert('Please enter a reply.'); return; }
		btn.prop('disabled', true).text('Posting...');

		var data = { topicId: topicId, content: content };
		if (replyTo) data.replyToPostNumber = parseInt(replyTo);

		Q.req('Forum/post', 'data', function (err) {
			btn.prop('disabled', false).text('Post Reply');
			if (err) { alert('Error: ' + (err.message || 'Failed')); return; }
			window.location.reload();
		}, { method: 'POST', fields: data });
	});

	// --- Like ---
	$('.Forum_likeBtn').on('click', function () {
		var btn = $(this);
		var topicId = btn.data('topic-id');
		var postNumber = btn.data('post-number');

		Q.req('Forum/like', 'data', function (err, response) {
			if (err) return;
			var data = response.slots && response.slots.data;
			if (data) {
				btn.find('.Forum_likeCount').text(data.likes);
				btn.find('.Forum_likeIcon').text(data.action === 'liked' ? '❤️' : '🤍');
			}
		}, { method: 'POST', fields: { topicId: topicId, postNumber: postNumber } });
	});

	// --- Edit ---
	$('.Forum_editBtn').on('click', function () {
		var btn = $(this);
		var topicId = btn.data('topic-id');
		var postNumber = btn.data('post-number');
		var postEl = $('#post-' + postNumber);
		var contentEl = postEl.find('.Forum_postContent');
		var currentContent = contentEl.text().trim();

		var ta = $('<textarea class="Forum_textarea Forum_editTextarea" rows="6"></textarea>');
		ta.val(currentContent);
		contentEl.html(ta);
		ta.focus();

		var saveBtn = $('<button class="Forum_btn Forum_btn_primary Forum_btn_small">Save</button>');
		var cancelBtn = $('<button class="Forum_btn Forum_btn_small">Cancel</button>');
		var actions = $('<div class="Forum_editActions"></div>').append(saveBtn, ' ', cancelBtn);
		contentEl.append(actions);

		cancelBtn.on('click', function () { window.location.reload(); });
		saveBtn.on('click', function () {
			var newContent = ta.val().trim();
			if (!newContent) return;
			saveBtn.prop('disabled', true).text('Saving...');
			Q.req('Forum/editPost', 'data', function (err) {
				if (err) { alert('Error: ' + (err.message || 'Failed')); saveBtn.prop('disabled', false).text('Save'); return; }
				window.location.reload();
			}, { method: 'POST', fields: { topicId: topicId, postNumber: postNumber, content: newContent } });
		});
	});

	// --- Delete ---
	$('.Forum_deleteBtn').on('click', function () {
		if (!confirm('Delete this post? This cannot be undone.')) return;
		var btn = $(this);
		Q.req('Forum/deletePost', 'data', function (err) {
			if (err) { alert('Error: ' + (err.message || 'Failed')); return; }
			window.location.reload();
		}, { method: 'POST', fields: { topicId: btn.data('topic-id'), postNumber: btn.data('post-number') } });
	});

	// --- Subscribe ---
	$('.Forum_subscribeBtn').on('click', function () {
		var btn = $(this);
		var topicId = btn.data('topic-id');
		var subscribed = btn.data('subscribed');
		var newState = subscribed ? 0 : 1;
		Q.req('Forum/subscribe', 'data', function (err, response) {
			if (err) return;
			btn.data('subscribed', newState);
			btn.text(newState ? '🔕 Unwatch' : '🔔 Watch');
		}, { method: 'POST', fields: { topicId: topicId, subscribe: newState } });
	});

	// --- Moderation ---
	$('.Forum_modBtn').on('click', function () {
		var btn = $(this);
		var action = btn.data('action');
		if (!confirm('Are you sure you want to ' + action + ' this topic?')) return;
		Q.req('Forum/moderate', 'data', function (err) {
			if (err) { alert('Error: ' + (err.message || 'Failed')); return; }
			window.location.reload();
		}, { method: 'POST', fields: { topicId: btn.data('topic-id'), action: action } });
	});

	// --- File Upload ---
	$('#Forum_uploadFile').on('change', function () {
		var file = this.files[0];
		if (!file) return;
		var status = $('#Forum_uploadStatus');
		status.show().text('Uploading ' + file.name + '...');
		var formData = new FormData();
		formData.append('file', file);
		$.ajax({
			url: Q.action('Forum/upload'),
			type: 'POST',
			data: formData,
			processData: false,
			contentType: false,
			success: function (response) {
				var data = response && response.slots && response.slots.data;
				if (data && data.markdown) {
					var ta = $('#Forum_replyContent');
					ta.val(ta.val() + (ta.val() ? '\n' : '') + data.markdown);
					status.text('Attached: ' + data.filename);
				}
			},
			error: function () { status.text('Upload failed.'); }
		});
		$(this).val('');
	});

	return function () {
		$('.Forum_replyBtn, .Forum_likeBtn, .Forum_editBtn, .Forum_deleteBtn').off('click');
		$('#Forum_clearReplyTo, #Forum_submitReply').off('click');
		$('.Forum_subscribeBtn, .Forum_modBtn').off('click');
		$('#Forum_uploadFile').off('change');
	};
});
