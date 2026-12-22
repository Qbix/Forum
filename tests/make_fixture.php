<?php
// Builds a small SQLite database with Discourse-shaped tables, for testing the importer without a Postgres server.
$path = $argv[1];
@unlink($path);
$d = new PDO("sqlite:$path");
$d->exec('
CREATE TABLE users (id INTEGER PRIMARY KEY, username TEXT, name TEXT, admin INT, moderator INT, trust_level INT, created_at TEXT);
CREATE TABLE user_emails (id INTEGER PRIMARY KEY, user_id INT, email TEXT, "primary" INT);
CREATE TABLE categories (id INTEGER PRIMARY KEY, name TEXT, slug TEXT, description TEXT, color TEXT, parent_category_id INT, position INT, read_restricted INT, created_at TEXT);
CREATE TABLE topics (id INTEGER PRIMARY KEY, title TEXT, slug TEXT, category_id INT, user_id INT, views INT, closed INT, archived INT, pinned_at TEXT, visible INT, archetype TEXT, bumped_at TEXT, created_at TEXT, deleted_at TEXT);
CREATE TABLE posts (id INTEGER PRIMARY KEY, topic_id INT, post_number INT, user_id INT, raw TEXT, reply_to_post_number INT, post_type INT, version INT, created_at TEXT, deleted_at TEXT);
CREATE TABLE tags (id INTEGER PRIMARY KEY, name TEXT);
CREATE TABLE topic_tags (id INTEGER PRIMARY KEY, topic_id INT, tag_id INT);
CREATE TABLE post_actions (id INTEGER PRIMARY KEY, post_id INT, post_action_type_id INT, deleted_at TEXT);
INSERT INTO users VALUES (-1,"system","system",1,0,4,"2020-01-01 00:00:00"),(1,"alice","Alice A",1,0,4,"2021-03-01 10:00:00"),(2,"bob","Bob B",0,0,2,"2021-04-01 10:00:00");
INSERT INTO user_emails VALUES (1,1,"alice@example.com",1),(2,2,"bob@example.com",1);
INSERT INTO categories VALUES (1,"General","general","Anything goes","0088CC",NULL,0,0,"2021-03-01 10:00:00"),(2,"Support","support","Help","FF0000",1,1,0,"2021-03-02 10:00:00"),(3,"Staff","staff","Private","000000",NULL,2,1,"2021-03-03 10:00:00");
INSERT INTO topics VALUES (10,"Welcome","welcome",1,1,42,0,0,NULL,1,"regular","2021-03-05 10:00:00","2021-03-04 10:00:00",NULL),(11,"Need help","need-help",2,2,7,1,0,NULL,1,"regular","2021-04-05 10:00:00","2021-04-04 10:00:00",NULL),(12,"A DM","a-dm",NULL,1,1,0,0,NULL,1,"private_message","2021-04-06 10:00:00","2021-04-06 10:00:00",NULL),(13,"Deleted","deleted",1,1,1,0,0,NULL,1,"regular","2021-04-06 10:00:00","2021-04-06 10:00:00","2021-05-01 00:00:00");
INSERT INTO posts VALUES (100,10,1,1,"Hello **world**",NULL,1,1,"2021-03-04 10:00:00",NULL),(101,10,2,2,"Thanks!",1,1,2,"2021-03-04 11:00:00",NULL),(102,10,3,1,"whisper",NULL,4,1,"2021-03-04 12:00:00",NULL),(103,11,1,2,"<script>alert(1)</script> help",NULL,1,1,"2021-04-04 10:00:00",NULL),(104,12,1,1,"secret",NULL,1,1,"2021-04-06 10:00:00",NULL);
INSERT INTO tags VALUES (1,"Getting Started"),(2,"bug");
INSERT INTO topic_tags VALUES (1,10,1),(2,11,2),(3,11,1);
INSERT INTO post_actions VALUES (1,100,2,NULL),(2,100,2,NULL),(3,101,2,NULL),(4,101,2,"2021-06-01 00:00:00");
');
echo "fixture ok\n";
