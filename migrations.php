<?php
  include_once('config.php');
  $db_file = new PDO("mysql:host={$db_host};dbname={$db_name}", $db_user, $db_pass);
  if($migrations_level <= 1) {
    $db_file->exec("
      CREATE TABLE users(
        id INTEGER PRIMARY KEY AUTO_INCREMENT NOT NULL, 
        code TEXT,
        code_created_at INTEGER);
      CREATE TABLE addresses (
        fk_users INTEGER REFERENCES users(id),
        email TEXT UNIQUE);
      CREATE TABLE link_requests(
        fk_users INTEGER, 
        email TEXT NOT NULL, 
        code TEXT NOT NULL, 
        created_at INT);
    ");
  }
  if($migrations_level <= 2) {
    $db_file->exec("
      CREATE TABLE short_links (
        code TEXT,
        target TEXT,
        created_at INTEGER);
    ");
  }
?>
