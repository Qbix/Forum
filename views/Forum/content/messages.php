<div id="content" class="Forum_messages">
	<div class="Forum_header">
		<h1>Messages</h1>
		<button id="Forum_newMessageBtn" class="Forum_btn Forum_btn_primary">New Message</button>
	</div>

	<?php if (empty($threads)): ?>
	<p class="Forum_empty">No messages yet.</p>
	<?php else: ?>
	<div class="Forum_messageList">
		<?php foreach ($threads as $stream):
			$attrs = $stream->getAllAttributes();
			$participants = Q::ifset($attrs, 'participants', array());
			$otherIds = array_diff($participants, array($loggedIn->id));
			$otherNames = array();
			foreach ($otherIds as $uid) {
				$u = Users_User::fetch($uid);
				$otherNames[] = $u ? ($u->username ?: $u->displayName()) : 'Unknown';
			}
			$parts = explode('/', $stream->name);
			$pmId = end($parts);
		?>
		<div class="Forum_messageThread">
			<a href="<?php echo Q_Request::baseUrl() ?>/topic/<?php echo urlencode($pmId) ?>?pm=1">
				<div class="Forum_messagePreview">
					<span class="Forum_messageTo"><?php echo Q_Html::text(implode(', ', $otherNames)) ?></span>
					<span class="Forum_messageTitle"><?php echo Q_Html::text($stream->title) ?></span>
				</div>
				<span class="Forum_messageDate">
					<?php echo date('M j', strtotime($stream->updatedTime ?: $stream->insertedTime)) ?>
				</span>
			</a>
		</div>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>

	<div id="Forum_newMessageDialog" class="Forum_dialog" style="display:none">
		<h3>New Message</h3>
		<div class="Forum_formGroup">
			<label>To (user ID)</label>
			<input type="text" id="Forum_pmRecipient" class="Forum_input"
			       placeholder="Recipient user ID" value="<?php echo Q_Html::text(Q::ifset($_REQUEST, 'to', '')) ?>" />
		</div>
		<div class="Forum_formGroup">
			<label>Subject</label>
			<input type="text" id="Forum_pmTitle" class="Forum_input" placeholder="Message subject" />
		</div>
		<div class="Forum_formGroup">
			<label>Message</label>
			<textarea id="Forum_pmContent" class="Forum_textarea" rows="6" placeholder="Write your message..."></textarea>
		</div>
		<div class="Forum_formActions">
			<button id="Forum_sendMessage" class="Forum_btn Forum_btn_primary">Send</button>
			<button id="Forum_cancelMessage" class="Forum_btn">Cancel</button>
		</div>
	</div>
</div>
