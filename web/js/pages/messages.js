Q.page("Forum/messages", function () {

	$('#Forum_newMessageBtn').on('click', function () {
		$('#Forum_newMessageDialog').show();
	});

	$('#Forum_cancelMessage').on('click', function () {
		$('#Forum_newMessageDialog').hide();
	});

	$('#Forum_sendMessage').on('click', function () {
		var recipientId = $('#Forum_pmRecipient').val().trim();
		var title = $('#Forum_pmTitle').val().trim();
		var content = $('#Forum_pmContent').val().trim();

		if (!recipientId) { alert('Please enter a recipient.'); return; }
		if (!title) { alert('Please enter a subject.'); return; }
		if (!content) { alert('Please enter a message.'); return; }

		var btn = $(this);
		btn.prop('disabled', true).text('Sending...');

		Q.req('Forum/messages', 'data', function (err, response) {
			btn.prop('disabled', false).text('Send');
			if (err) { alert('Error: ' + (err.message || 'Failed')); return; }
			window.location.reload();
		}, {
			method: 'POST',
			fields: { recipientId: recipientId, title: title, content: content }
		});
	});

	return function () {
		$('#Forum_newMessageBtn, #Forum_cancelMessage, #Forum_sendMessage').off('click');
	};
});
