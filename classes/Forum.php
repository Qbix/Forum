<?php

/**
 * @module Forum
 */

/**
 * Naming conventions shared by the importer and the rest of the plugin.
 * Every forum object maps to a deterministic Streams name, so an import
 * can be run again and will update the same streams instead of duplicating them.
 *
 * @class Forum
 */
class Forum
{
	/**
	 * @method categoryName
	 * @static
	 * @param {integer} $id The category id
	 * @return {string}
	 */
	static function categoryName($id)
	{
		return "Forum/category/" . (int)$id;
	}

	/**
	 * @method topicName
	 * @static
	 * @param {integer} $id The topic id
	 * @return {string}
	 */
	static function topicName($id)
	{
		return "Forum/topic/" . (int)$id;
	}

	/**
	 * @method tagName
	 * @static
	 * @param {string} $name The tag name
	 * @return {string}
	 */
	static function tagName($name)
	{
		$slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-');
		return "Forum/tag/" . ($slug !== '' ? $slug : substr(sha1($name), 0, 12));
	}

	/**
	 * The name of the root category that every top-level category relates to.
	 * @method rootName
	 * @static
	 * @return {string}
	 */
	static function rootName()
	{
		return "Forum/categories";
	}

	/**
	 * Returns the next available numeric id for a stream type prefix.
	 * @method nextId
	 * @static
	 * @param {string} $publisherId
	 * @param {string} $prefix e.g. "Forum/topic/"
	 * @return {integer}
	 */
	static function nextId($publisherId, $prefix)
	{
		$rows = Streams_Stream::select('name')
			->where(array(
				'publisherId' => $publisherId,
				'name' => new Db_Range($prefix, true, false, null)
			))->fetchAll(PDO::FETCH_ASSOC);
		$max = 0;
		$len = strlen($prefix);
		foreach ($rows as $r) {
			$tail = substr($r['name'], $len);
			if (is_numeric($tail) && (int)$tail > $max) {
				$max = (int)$tail;
			}
		}
		return $max + 1;
	}
}
