<div class="Forum_import">
	<div class="Forum_breadcrumbs">
		<a href="<?php echo Q_Request::baseUrl() ?>/categories">Categories</a> /
		<a href="<?php echo Q_Request::baseUrl() ?>/admin">Admin</a> /
		Import
	</div>

	<h1>Import from Discourse</h1>
	<p class="Forum_import_intro">Connect to a Discourse PostgreSQL database to import users, categories, topics, posts, tags and likes. The import is idempotent — running it again skips already-imported data.</p>

	<form id="Forum_importForm" class="Forum_import_form">
		<fieldset>
			<legend>Database Connection</legend>
			<div class="Forum_import_field">
				<label for="dbHost">Host <span class="required">*</span></label>
				<input type="text" id="dbHost" name="dbHost" placeholder="localhost" required />
			</div>
			<div class="Forum_import_field">
				<label for="dbPort">Port</label>
				<input type="number" id="dbPort" name="dbPort" value="5432" />
			</div>
			<div class="Forum_import_field">
				<label for="dbName">Database Name <span class="required">*</span></label>
				<input type="text" id="dbName" name="dbName" placeholder="discourse" required />
			</div>
			<div class="Forum_import_field">
				<label for="dbUser">Username <span class="required">*</span></label>
				<input type="text" id="dbUser" name="dbUser" placeholder="discourse_readonly" required />
			</div>
			<div class="Forum_import_field">
				<label for="dbPassword">Password</label>
				<input type="password" id="dbPassword" name="dbPassword" />
			</div>
		</fieldset>

		<fieldset>
			<legend>Import Options</legend>
			<div class="Forum_import_field">
				<label for="sourceId">Source ID</label>
				<input type="text" id="sourceId" name="sourceId" value="discourse" />
				<small>Identifier for this Discourse instance in Users_ExternalTo</small>
			</div>
			<div class="Forum_import_check">
				<label><input type="checkbox" name="importEmails" /> Import email addresses</label>
			</div>
			<div class="Forum_import_check">
				<label><input type="checkbox" name="includePMs" /> Include private messages</label>
			</div>
			<div class="Forum_import_check">
				<label><input type="checkbox" name="includeWhispers" /> Include staff whispers</label>
			</div>
			<div class="Forum_import_field">
				<label for="limitTopics">Limit topics (0 = all)</label>
				<input type="number" id="limitTopics" name="limitTopics" value="0" min="0" />
			</div>
		</fieldset>

		<div class="Forum_import_actions">
			<button type="button" id="Forum_importDryRun" class="Forum_btn Forum_btn_secondary">Dry Run</button>
			<button type="submit" id="Forum_importSubmit" class="Forum_btn Forum_btn_primary">Import</button>
		</div>
	</form>

	<div id="Forum_importProgress" class="Forum_import_progress" style="display:none;">
		<h3>Import Progress</h3>
		<div class="Forum_import_spinner"></div>
		<pre id="Forum_importLog" class="Forum_import_log"></pre>
	</div>

	<div id="Forum_importResult" class="Forum_import_result" style="display:none;">
		<h3>Import Complete</h3>
		<table id="Forum_importStats" class="Forum_import_stats"></table>
	</div>
</div>

<style>
.Forum_import { max-width: 700px; margin: 0 auto; padding: 20px; }
.Forum_import h1 { margin: 0 0 8px; }
.Forum_import_intro { color: var(--d-text-secondary, #666); margin: 0 0 24px; }
.Forum_import_form fieldset {
	border: 1px solid var(--d-border, #e1e3e5);
	border-radius: 6px; padding: 16px 20px; margin: 0 0 20px;
	background: var(--d-bg-card, #fff);
}
.dark .Forum_import_form fieldset { background: var(--d-bg-card, #1d1d1d); border-color: #444; }
.Forum_import_form legend { font-weight: 600; padding: 0 8px; }
.Forum_import_field { margin: 12px 0; }
.Forum_import_field label { display: block; font-weight: 500; margin-bottom: 4px; }
.Forum_import_field input {
	width: 100%; padding: 8px 10px; border: 1px solid var(--d-border, #ccc);
	border-radius: 4px; font-size: 14px; box-sizing: border-box;
	background: var(--d-bg, #fff); color: var(--d-text, #222);
}
.dark .Forum_import_field input { background: #2a2a2a; border-color: #555; color: #ddd; }
.Forum_import_field small { color: #999; font-size: 12px; }
.Forum_import_check { margin: 10px 0; }
.Forum_import_check label { cursor: pointer; }
.required { color: #e45735; }
.Forum_import_actions { display: flex; gap: 12px; margin: 20px 0; }
.Forum_btn {
	padding: 10px 24px; border: none; border-radius: 4px;
	font-size: 14px; font-weight: 600; cursor: pointer;
}
.Forum_btn_primary { background: var(--d-accent, #4b7bec); color: #fff; }
.Forum_btn_primary:hover { opacity: 0.9; }
.Forum_btn_secondary { background: #e9ecef; color: #333; }
.dark .Forum_btn_secondary { background: #444; color: #ddd; }
.Forum_btn:disabled { opacity: 0.5; cursor: not-allowed; }
.Forum_import_progress { margin: 24px 0; }
.Forum_import_spinner {
	width: 24px; height: 24px; border: 3px solid #ccc;
	border-top-color: var(--d-accent, #4b7bec);
	border-radius: 50%; animation: spin 0.8s linear infinite;
	margin: 12px 0;
}
@keyframes spin { to { transform: rotate(360deg); } }
.Forum_import_log {
	background: #1e1e1e; color: #d4d4d4; padding: 16px;
	border-radius: 6px; max-height: 400px; overflow-y: auto;
	font-size: 13px; line-height: 1.5; white-space: pre-wrap;
}
.Forum_import_result { margin: 24px 0; }
.Forum_import_stats {
	width: 100%; border-collapse: collapse;
	background: var(--d-bg-card, #fff); border-radius: 6px;
}
.dark .Forum_import_stats { background: var(--d-bg-card, #1d1d1d); }
.Forum_import_stats td {
	padding: 8px 12px; border-bottom: 1px solid var(--d-border, #e1e3e5);
}
.Forum_import_stats td:first-child { font-weight: 600; }
.Forum_import_stats td:last-child { text-align: right; }
</style>

<script>
(function() {
	var form = document.getElementById('Forum_importForm');
	var dryBtn = document.getElementById('Forum_importDryRun');
	var submitBtn = document.getElementById('Forum_importSubmit');
	var progressDiv = document.getElementById('Forum_importProgress');
	var logPre = document.getElementById('Forum_importLog');
	var resultDiv = document.getElementById('Forum_importResult');
	var statsTable = document.getElementById('Forum_importStats');

	function runImport(isDryRun) {
		var fd = new FormData(form);
		if (isDryRun) fd.append('dryRun', '1');

		dryBtn.disabled = true;
		submitBtn.disabled = true;
		progressDiv.style.display = '';
		resultDiv.style.display = 'none';
		logPre.textContent = isDryRun ? 'Starting dry run...\n' : 'Starting import...\n';

		var baseUrl = '<?php echo Q_Request::baseUrl() ?>';
		var nonce = Q && Q.nonce ? Q.nonce : '';

		var xhr = new XMLHttpRequest();
		xhr.open('POST', baseUrl + '/action.php/Forum/import?Q.ajax=json');
		xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
		if (nonce) {
			fd.append('Q.nonce', nonce);
		}
		xhr.onload = function() {
			dryBtn.disabled = false;
			submitBtn.disabled = false;
			var spinner = progressDiv.querySelector('.Forum_import_spinner');
			if (spinner) spinner.style.display = 'none';

			try {
				var resp = JSON.parse(xhr.responseText);
				if (resp.errors && resp.errors.length) {
					logPre.textContent += '\nError: ' + resp.errors.join('\n');
					return;
				}
				var data = resp.slots && resp.slots.data;
				if (!data) {
					logPre.textContent += '\nUnexpected response.';
					return;
				}
				if (data.log && data.log.length) {
					logPre.textContent += data.log.join('\n') + '\n';
				}
				if (data.stats) {
					resultDiv.style.display = '';
					var html = '';
					var labels = {
						users: 'Users imported',
						categories: 'Categories',
						topics: 'Topics',
						posts: 'Posts',
						tags: 'Tags'
					};
					for (var k in labels) {
						if (data.stats[k] !== undefined) {
							html += '<tr><td>' + labels[k] + '</td><td>' + data.stats[k] + '</td></tr>';
						}
					}
					if (data.dryRun) {
						html += '<tr><td colspan="2" style="color:#e45735;font-style:italic;">This was a dry run. No data was written.</td></tr>';
					}
					statsTable.innerHTML = html;
				}
			} catch (e) {
				logPre.textContent += '\nFailed to parse response: ' + xhr.responseText.substring(0, 500);
			}
		};
		xhr.onerror = function() {
			dryBtn.disabled = false;
			submitBtn.disabled = false;
			logPre.textContent += '\nNetwork error.';
		};
		xhr.send(fd);
	}

	dryBtn.addEventListener('click', function() { runImport(true); });
	form.addEventListener('submit', function(e) {
		e.preventDefault();
		if (confirm('This will import data from the Discourse database. Continue?')) {
			runImport(false);
		}
	});
})();
</script>
