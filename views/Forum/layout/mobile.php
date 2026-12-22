<!DOCTYPE html>
<html <?php echo Q_Response::htmlAttributes() ?>>
<head>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="color-scheme" content="light dark">
	<?php echo Q_Response::metas(true, "\n\t") ?>

	<title id="title_slot"><?php echo $title ?></title>
	<link rel="shortcut icon" href="<?php echo Q_Request::proxyBaseUrl(); ?>/favicon.ico" type="image/x-icon">


	<script type="application/javascript">
		document.documentElement.className += ' Q_js';
		// Dark mode detection
		if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
			document.documentElement.classList.add('dark');
		}
		window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function(e) {
			document.documentElement.classList.toggle('dark', e.matches);
		});
	</script>

	<?php echo Q_Response::links(true, "\n\t") ?>
	<?php echo Q_Response::stylesheets(true, "\n\t") ?>
	<?php echo Q_Response::styles(true, "\n\t") ?>
</head>
<body>
	<header class="d-header" id="dashboard_slot">
		<?php echo $dashboard ?>
	</header>
	<div id="notices_slot" class="Forum_notices">
		<?php echo $notices ?>
	</div>
	<div id="page" class="Forum_page">
		<div id="content_slot" class="Forum_mainOutlet">
			<?php echo $content; ?>
		</div>
		<div id="dialogs_slot">
			<?php echo $dialogs; ?>
		</div>
	</div>
	<!-- Mobile bottom bar -->
	<nav class="Forum_mobileNav">
		<a href="<?php echo Q_Request::baseUrl() ?>/categories" class="Forum_mobileNavItem" data-icon="list">
			<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
			<span>Categories</span>
		</a>
		<a href="<?php echo Q_Request::baseUrl() ?>/categories" class="Forum_mobileNavItem" data-icon="topics">
			<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
			<span>Latest</span>
		</a>
		<a href="<?php echo Q_Request::baseUrl() ?>/search" class="Forum_mobileNavItem" data-icon="search">
			<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
			<span>Search</span>
		</a>
		<a href="<?php echo Q_Request::baseUrl() ?>/messages" class="Forum_mobileNavItem" data-icon="user">
			<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
			<span>Me</span>
		</a>
	</nav>
	<?php echo Q_Response::scripts(true, "\n\t") ?>
	<?php echo Q_Response::templates(true, "\n\t") ?>
	<?php echo Q_Response::scriptLines(true) ?>
</body>
</html>
