<?php

define('YII_ENV', 'test');
defined('YII_DEBUG') or define('YII_DEBUG', true);

require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../vendor/yiisoft/yii2/Yii.php';

$databasePath = dirname(__DIR__) . '/runtime/test.db';

if (file_exists($databasePath)) {
	unlink($databasePath);
}

$pdo = new PDO('sqlite:' . $databasePath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->exec(
	'CREATE TABLE short_url (
		id INTEGER PRIMARY KEY AUTOINCREMENT,
		original_url TEXT NOT NULL,
		url_hash CHAR(64) NOT NULL UNIQUE,
		short_code VARCHAR(8) NOT NULL UNIQUE,
		visit_count INTEGER NOT NULL DEFAULT 0,
		last_visited_at INTEGER NULL,
		created_at INTEGER NOT NULL
	)'
);
$pdo->exec(
	'CREATE TABLE short_url_visit (
		id INTEGER PRIMARY KEY AUTOINCREMENT,
		short_url_id INTEGER NOT NULL,
		ip_address VARCHAR(45) NOT NULL,
		user_agent TEXT NULL,
		created_at INTEGER NOT NULL,
		FOREIGN KEY(short_url_id) REFERENCES short_url(id) ON DELETE CASCADE ON UPDATE CASCADE
	)'
);

Yii::setAlias('@testsDb', $databasePath);
