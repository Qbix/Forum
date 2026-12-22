<?php

/**
 * @module Forum
 */

/**
 * Imports a Discourse forum into Streams, reading the Discourse Postgres
 * database directly and read-only through PDO.
 *
 * Mapping:
 *   Discourse user       -> Users_User, linked by a Users_ExternalTo row (platform "discourse", xid = Discourse user id)
 *   Discourse category   -> stream of type Forum/category, related to its parent by Forum/subcategory
 *   Discourse topic      -> stream of type Forum/topic, related to its category by Forum/topic
 *   Discourse post       -> message of type Forum/post on the topic stream, with the raw markdown as content
 *   Discourse tag        -> stream of type Forum/tag, related to each tagged topic
 *   Discourse like       -> a "likes" count in the post message's instructions
 *
 * Every stream has a name derived from the Discourse id, so running the import
 * again picks up where it left off. Topics remember the last post number imported.
 *
 * Nothing from the source database is executed or rendered here. Post bodies are
 * stored as raw markdown, and every query uses bound parameters.
 *
 * @class Forum_Import_Discourse
 */
class Forum_Import_Discourse
{
	/**
	 * @property {array} $stats Counts of what was imported, by kind
	 */
	public $stats = array(
		'users' => 0, 'categories' => 0, 'tags' => 0,
		'topics' => 0, 'posts' => 0, 'skipped' => 0
	);

	/**
	 * @property {array} $userMap Discourse user id => Qbix user id
	 */
	protected $userMap = array();

	protected $pdo;
	protected $o;

	/**
	 * @method __construct
	 * @param {PDO} $pdo A connection to the Discourse database. It is only ever read from.
	 * @param {array} [$options]
	 * @param {string} [$options.sourceId="discourse"] Identifies this forum in Users_ExternalTo.appId
	 * @param {string} [$options.publisherId] Defaults to the community id
	 * @param {boolean} [$options.dryRun] Read and count, write nothing
	 * @param {boolean} [$options.importEmails] Create users from their primary email, so they claim their account by registering with it
	 * @param {boolean} [$options.includePrivateMessages]
	 * @param {boolean} [$options.includeWhispers]
	 * @param {integer} [$options.limitTopics] Stop after this many topics, for trial runs
	 * @param {callable} [$options.log] Called with a message string
	 */
	function __construct(PDO $pdo, $options = array())
	{
		$this->pdo = $pdo;
		$this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
		$this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
		$this->o = $options + array(
			'sourceId' => 'discourse',
			'publisherId' => null,
			'dryRun' => false,
			'importEmails' => false,
			'includePrivateMessages' => false,
			'includeWhispers' => false,
			'limitTopics' => 0,
			'log' => null
		);
		if (!$this->o['publisherId']) {
			$this->o['publisherId'] = Users::communityId();
		}
	}

	/**
	 * Runs the whole import.
	 * @method run
	 * @return {array} The stats
	 */
	function run()
	{
		$this->users();
		$this->categories();
		$this->topics();
		return $this->stats;
	}

	// ---------------------------------------------------------------- users

	function users()
	{
		$emails = array();
		if ($this->o['importEmails']) {
			foreach ($this->query('SELECT user_id, email FROM user_emails WHERE "primary" = true') as $r) {
				$emails[$r['user_id']] = strtolower(trim($r['email']));
			}
		}
		foreach ($this->query('SELECT * FROM users WHERE id > 0') as $r) {
			if (!$this->o['dryRun']) {
				$this->userMap[$r['id']] = $this->importUser($r, Q::ifset($emails, $r['id'], null));
			}
			++$this->stats['users'];
		}
		$this->log("users: " . $this->stats['users']);
	}

	protected function importUser($r, $email)
	{
		$xid = (string)$r['id'];
		$ext = new Users_ExternalTo(array(
			'platform' => 'discourse',
			'appId' => $this->o['sourceId'],
			'xid' => $xid
		));
		if ($ext->retrieve()) {
			return $ext->userId;
		}
		$type = $email ? 'email' : 'none';
		$user = Users::futureUser($type, $email ?: '');
		$username = Q::ifset($r, 'username', '');
		if ($username and empty($user->username)) {
			$taken = Users_User::select()->where(array('username' => $username))->fetchDbRow();
			if (!$taken) {
				try {
					$user->username = $username;
					$user->save();
				} catch (Exception $e) {
					++$this->stats['skipped'];
				}
			}
		}
		$ext = new Users_ExternalTo();
		$ext->userId = $user->id;
		$ext->platform = 'discourse';
		$ext->appId = $this->o['sourceId'];
		$ext->xid = $xid;
		$ext->setExtra(array(
			'username' => $username,
			'name' => Q::ifset($r, 'name', ''),
			'trustLevel' => Q::ifset($r, 'trust_level', null),
			'admin' => !empty($r['admin']),
			'moderator' => !empty($r['moderator'])
		));
		$ext->save(true);
		return $user->id;
	}

	protected function userId($discourseId)
	{
		return isset($this->userMap[$discourseId])
			? $this->userMap[$discourseId]
			: $this->o['publisherId'];
	}

	// ----------------------------------------------------------- categories

	function categories()
	{
		$pub = $this->o['publisherId'];
		$this->ensure($pub, Forum::rootName(), 'Forum/category', array(
			'title' => 'Categories'
		));
		$rows = array();
		foreach ($this->query('SELECT * FROM categories ORDER BY id') as $r) {
			$rows[$r['id']] = $r;
		}
		$done = array();
		$pending = $rows;
		while ($pending) {
			$progress = false;
			foreach ($pending as $id => $r) {
				$parent = Q::ifset($r, 'parent_category_id', null);
				if ($parent and isset($pending[$parent])) {
					continue;
				}
				$this->importCategory($r, $parent && isset($rows[$parent]) ? $parent : null);
				unset($pending[$id]);
				$progress = true;
			}
			if (!$progress) {
				foreach ($pending as $id => $r) {
					$this->importCategory($r, null);
				}
				break;
			}
		}
		$this->log("categories: " . $this->stats['categories']);
	}

	protected function importCategory($r, $parentId)
	{
		++$this->stats['categories'];
		if ($this->o['dryRun']) {
			return;
		}
		$pub = $this->o['publisherId'];
		$name = Forum::categoryName($r['id']);
		$fields = array(
			'title' => $r['name'],
			'content' => (string)Q::ifset($r, 'description', ''),
			'attributes' => Q::json_encode(array(
				'discourseId' => (int)$r['id'],
				'slug' => Q::ifset($r, 'slug', ''),
				'color' => Q::ifset($r, 'color', ''),
				'readRestricted' => !empty($r['read_restricted'])
			))
		);
		if (!empty($r['read_restricted'])) {
			$fields['readLevel'] = 0;
		}
		$stream = $this->ensure($pub, $name, 'Forum/category', $fields, $r['created_at']);
		$to = $parentId ? Forum::categoryName($parentId) : Forum::rootName();
		$this->relate($to, 'Forum/subcategory', $name, (float)Q::ifset($r, 'position', 0));
	}

	// --------------------------------------------------------------- topics

	function topics()
	{
		$tags = $this->tagsByTopic();
		$likes = $this->likesByPost();
		$where = $this->o['includePrivateMessages']
			? 'deleted_at IS NULL'
			: "deleted_at IS NULL AND archetype = 'regular'";
		$sql = "SELECT * FROM topics WHERE $where ORDER BY id";
		if ($this->o['limitTopics']) {
			$sql .= ' LIMIT ' . (int)$this->o['limitTopics'];
		}
		foreach ($this->query($sql) as $t) {
			$this->importTopic($t, Q::ifset($tags, $t['id'], array()), $likes);
		}
		$this->log("topics: {$this->stats['topics']}, posts: {$this->stats['posts']}");
	}

	protected function importTopic($t, $tagNames, $likes)
	{
		++$this->stats['topics'];
		$pub = $this->o['publisherId'];
		$name = Forum::topicName($t['id']);
		if ($this->o['dryRun']) {
			$this->posts($t, $likes, 0);
			return;
		}
		$stream = $this->ensure($pub, $name, 'Forum/topic', array(
			'title' => $t['title'],
			'attributes' => Q::json_encode(array(
				'discourseId' => (int)$t['id'],
				'slug' => Q::ifset($t, 'slug', ''),
				'views' => (int)Q::ifset($t, 'views', 0),
				'closed' => !empty($t['closed']),
				'archived' => !empty($t['archived']),
				'pinned' => !empty($t['pinned_at']),
				'visible' => !isset($t['visible']) || !empty($t['visible']),
				'importedThrough' => 0
			))
		), $t['created_at'], $this->userId(Q::ifset($t, 'user_id', 0)));
		if (!empty($t['category_id'])) {
			$bumped = strtotime(Q::ifset($t, 'bumped_at', $t['created_at']) . ' UTC');
			$this->relate(Forum::categoryName($t['category_id']), 'Forum/topic', $name, $bumped);
		}
		foreach ($tagNames as $tag) {
			$tagStream = Forum::tagName($tag);
			$this->ensure($pub, $tagStream, 'Forum/tag', array('title' => $tag));
			$this->relate($tagStream, 'Forum/topic', $name, time());
		}
		$done = (int)$stream->getAttribute('importedThrough', 0);
		$last = $this->posts($t, $likes, $done);
		if ($last > $done) {
			$stream->setAttribute('importedThrough', $last);
			$stream->changed();
		}
	}

	protected function posts($t, $likes, $after)
	{
		$pub = $this->o['publisherId'];
		$name = Forum::topicName($t['id']);
		$types = $this->o['includeWhispers'] ? '1, 2, 3, 4' : '1, 2, 3';
		$stmt = $this->pdo->prepare(
			"SELECT * FROM posts WHERE topic_id = ? AND deleted_at IS NULL
			 AND post_type IN ($types) AND post_number > ? ORDER BY post_number"
		);
		$stmt->execute(array($t['id'], $after));
		$last = $after;
		while ($p = $stmt->fetch()) {
			++$this->stats['posts'];
			$last = (int)$p['post_number'];
			if ($this->o['dryRun']) {
				continue;
			}
			$authorId = $this->userId(Q::ifset($p, 'user_id', 0));
			$instructions = array(
				'postId' => (int)$p['id'],
				'postNumber' => $last,
				'replyTo' => Q::ifset($p, 'reply_to_post_number', null) ? (int)$p['reply_to_post_number'] : null,
				'likes' => (int)Q::ifset($likes, $p['id'], 0),
				'edited' => (int)Q::ifset($p, 'version', 1) > 1
			);
			$stream = Streams_Stream::fetch($authorId, $pub, $name);
			$ordinal = (int)$stream->messageCount + 1;
			Streams_Message::post($authorId, $pub, $name, array(
				'type' => 'Forum/post',
				'content' => (string)$p['raw'],
				'instructions' => Q::json_encode($instructions)
			), true);
			$this->backdate('Streams_Message', array(
				'publisherId' => $pub, 'streamName' => $name, 'ordinal' => $ordinal
			), $p['created_at'], array('insertedTime', 'sentTime'));
		}
		return $last;
	}

	// ---------------------------------------------------------------- lookups

	protected function tagsByTopic()
	{
		$out = array();
		$sql = 'SELECT tt.topic_id, t.name FROM topic_tags tt JOIN tags t ON t.id = tt.tag_id';
		try {
			foreach ($this->query($sql) as $r) {
				$out[$r['topic_id']][] = $r['name'];
			}
		} catch (PDOException $e) {
			$this->log("tags unavailable: " . $e->getMessage());
		}
		$this->stats['tags'] = count(array_unique(call_user_func_array('array_merge', $out ?: array(array()))));
		return $out;
	}

	protected function likesByPost()
	{
		$out = array();
		$sql = 'SELECT post_id, COUNT(*) AS n FROM post_actions
			WHERE post_action_type_id = 2 AND deleted_at IS NULL GROUP BY post_id';
		try {
			foreach ($this->query($sql) as $r) {
				$out[$r['post_id']] = (int)$r['n'];
			}
		} catch (PDOException $e) {
			$this->log("likes unavailable: " . $e->getMessage());
		}
		return $out;
	}

	// ---------------------------------------------------------------- helpers

	protected function query($sql)
	{
		return $this->pdo->query($sql);
	}

	protected function ensure($pub, $name, $type, $fields, $createdAt = null, $asUserId = null)
	{
		$stream = Streams_Stream::fetchOrCreate($asUserId ?: $pub, $pub, $name, array(
			'type' => $type,
			'fields' => $fields,
			'skipAccess' => true
		));
		if ($createdAt && $stream) {
			$this->backdate('Streams_Stream', array('publisherId' => $pub, 'name' => $name), $createdAt, array('insertedTime'));
		}
		return $stream;
	}

	protected function relate($toName, $type, $fromName, $weight)
	{
		$pub = $this->o['publisherId'];
		Streams::relate($pub, $pub, $toName, $type, $pub, $fromName, array(
			'skipAccess' => true,
			'weight' => $weight
		));
	}

	protected function backdate($class, $where, $when, $columns)
	{
		$ts = substr(str_replace('T', ' ', (string)$when), 0, 19);
		if (!$ts) {
			return;
		}
		$set = array();
		foreach ($columns as $c) {
			$set[$c] = $ts;
		}
		call_user_func(array($class, 'update'))->set($set)->where($where)->execute();
	}

	protected function log($message)
	{
		if ($this->o['log']) {
			call_user_func($this->o['log'], $message);
		}
	}
}
