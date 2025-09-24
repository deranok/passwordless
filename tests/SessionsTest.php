<?php declare(strict_types=1);
include_once('sessions.php');
use PHPUnit\Framework\TestCase;

final class SessionsTest extends TestCase {
  public function testOpenCloseSession(): void {
    $session_db = new PDO("sqlite::memory:");
    $sessions_handler = new PdoSessionHandler($session_db);
    session_set_save_handler($sessions_handler);
    $started = session_start();
    $closed = session_write_close();
    $this->assertSame($started, true);
    $this->assertSame($closed, true);
  }
  
  public function testSessionReadWrite(): void {
    $this->assertSame(session_status(), PHP_SESSION_NONE);
    $session_db = new PDO('sqlite::memory:');
    $sessions_handler = new PdoSessionHandler($session_db);
    session_set_save_handler($sessions_handler);
    session_start();
    $this->assertSame(session_status(), PHP_SESSION_ACTIVE);
    $_SESSION['data'] = 'value';
    session_write_close();
    
    $this->assertSame(session_status(), PHP_SESSION_NONE);
    //~ unset($_SESSION['data']);
    session_set_save_handler($sessions_handler);
    session_start();
    $this->assertSame($_SESSION['data'], 'value');
    session_write_close();
  }
  
  public function testDestroySession(): void {
    $session_db = new PDO('sqlite::memory:');
    $sessions_handler = new PdoSessionHandler($session_db);
    session_set_save_handler($sessions_handler);
    session_start();
    
    $_SESSION['data'] = 'value';
    session_write_close();
    
    session_start();
    session_destroy();
    session_write_close();
    
    session_start();
    $this->assertSame(array_key_exists('data', $_SESSION), false);
  }
}
