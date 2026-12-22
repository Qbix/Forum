<div class="d-header-wrap">
	<div class="d-header-inner">
		<div class="d-header-left">
			<a href="<?php echo Q_Request::baseUrl() ?>/categories" class="d-header-logo">
				<span class="d-logo-text"><?php echo Users::communityName() ?></span>
			</a>
		</div>
		<div class="d-header-center">
			<form class="d-header-search" action="<?php echo Q_Request::baseUrl() ?>/search" method="GET">
				<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
				<input type="text" name="q" placeholder="Search..." class="d-search-input" />
			</form>
		</div>
		<div class="d-header-right">
			<div id="dashboard_user">
				<?php echo Q::tool('Users/status') ?>
			</div>
		</div>
	</div>
</div>
