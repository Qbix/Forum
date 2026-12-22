Q.page("Forum/admin", function () {

	$('#Forum_createCategoryForm').on('submit', function (e) {
		e.preventDefault();
		var form = $(this);
		var title = form.find('[name=title]').val().trim();
		if (!title) { alert('Category name is required.'); return; }

		var color = form.find('[name=color]').val().replace('#', '');
		Q.req('Forum/admin', 'data', function (err) {
			if (err) { alert('Error: ' + (err.message || 'Failed')); return; }
			window.location.reload();
		}, {
			method: 'POST',
			fields: {
				action: 'createCategory',
				title: title,
				description: form.find('[name=description]').val(),
				color: color,
				parentId: form.find('[name=parentId]').val()
			}
		});
	});

	$('.Forum_editCatBtn').on('click', function () {
		var btn = $(this);
		var title = prompt('Category name:', btn.data('title'));
		if (title === null) return;
		var desc = prompt('Description:', btn.data('description'));
		if (desc === null) desc = btn.data('description');

		Q.req('Forum/admin', 'data', function (err) {
			if (err) { alert('Error: ' + (err.message || 'Failed')); return; }
			window.location.reload();
		}, {
			method: 'POST',
			fields: { action: 'editCategory', categoryId: btn.data('category-id'), title: title, description: desc }
		});
	});

	$('.Forum_deleteCatBtn').on('click', function () {
		if (!confirm('Delete this category? It must be empty.')) return;
		var catId = $(this).data('category-id');
		Q.req('Forum/admin', 'data', function (err) {
			if (err) { alert('Error: ' + (err.message || 'Failed')); return; }
			window.location.reload();
		}, { method: 'POST', fields: { action: 'deleteCategory', categoryId: catId } });
	});

	return function () {
		$('#Forum_createCategoryForm').off('submit');
		$('.Forum_editCatBtn, .Forum_deleteCatBtn').off('click');
	};
});
