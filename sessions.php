<?php

class Session {
  public function start() {
    session_start();
  }
  
  public function end() {
    session_destroy();
  }
}

class PdoSessionHandler implements \SessionHandlerInterface {
    private $db, $dsn, $closed;
    private $table = 'sessions';
    private $dbFilename = 'php_session.sqlite.db';

    
    public function __construct(PDO $db) {
      $this->db = $db;
      $this->closed = false;
    }
    
    /**
     * Re-initialize existing session, or creates a new one.
     * Called when a session starts or when session_start() is invoked.
     *
     * @param string $savePath The path where to store/retrieve the session.
     * @param string $name The session name.
     */
    public function open($savePath, $sessionName): bool {
      //~ debug_print_backtrace();
      $this->table = $sessionName;
      if (!ctype_alnum($sessionName)) {
          throw new \InvalidArgumentException('Invalid session name. Must be alphanumeric.');
      }
      
      $ret = $this->db->exec(
        "CREATE TABLE IF NOT EXISTS {$sessionName} (
            session_id TEXT NOT NULL UNIQUE,
            data TEXT NOT NULL DEFAULT '',
            time INTEGER NOT NULL
        );"
      );
      
      if($ret === false) {
        throw new Exception(($this->db->errorInfo())[2]);
      }
      $this->closed = false;
      return true;
    }

    /**
     * Closes the current session.
     */
    public function close(): bool {
        $this->closed = true;
        return true;
    }
    
    /**
     * Returns an encoded string of the read data.
     * If nothing was read, it must return an empty string.
     * This value is returned internally to PHP for processing.
     *
     * @param string $id The session id.
     *
     * @return string
     */
    public function read(string $id): string {
        $sql = "SELECT data FROM {$this->table} WHERE session_id = :id LIMIT 1";
        $sth = $this->db->prepare($sql);
        if($sth === false) {
          throw new Exception($this->db->lastErrorMsg);
        }
        $sth->bindParam(':id', $id, PDO::PARAM_STR);
        $sth->execute();
        $row = $sth->fetch(PDO::FETCH_ASSOC);
        return $row ? $row['data'] : '';
    }

    /**
     * Writes the session data to the session storage.
     *
     * Called by session_write_close(),
     * when session_register_shutdown() fails,
     * or during a normal shutdown.
     *
     * close() is called immediately after this function.
     *
     * @param string $id The session id.
     * @param string $data The encoded session data.
     *
     * @return boolean
     */
    public function write(string $id, string $data): bool {
      $sql = "REPLACE INTO {$this->table} (session_id, data, time) VALUES (:id, :data, :time)";
      $sth = $this->db->prepare($sql);
      $sth->bindParam(':id', $id, PDO::PARAM_STR);
      $sth->bindParam(':data', $data, PDO::PARAM_STR);
      $time = time();
      $sth->bindParam(':time', $time, PDO::PARAM_INT);
      $ret = $sth->execute();
      if ($ret === false) {
        throw new Exception(($this->db->errorInfo())[2]);
      }
      return true;
    }

    /**
     * Destroys a session.
     *
     * Called by session_regenerate_id() (with $destroy = TRUE),
     * session_destroy() and when session_decode() fails.
     *
     * @param string $id The session ID being destroyed.
     *
     * @return boolean
     */
    public function destroy($id): bool {
      $sql = "DELETE FROM {$this->table} WHERE session_id = :id";
      $sth = $this->db->prepare($sql);
      if(is_bool($sth)) {
        throw new Exception($this->db->lastErrorMsg);
      }
      $sth->bindParam(':id', $id, PDO::PARAM_STR);
      $ret = $sth->execute();
      if($ret === false) {
        throw new Exception(($this->db->errorInfo())[2]);
      }

      return true;
    }

    /**
     * Cleans up expired sessions.
     * Called by session_start(), based on session.gc_divisor,
     * session.gc_probability and session.gc_lifetime settings.
     *
     * @param string $lifetime Sessions that have not updated for
     *     the last `$lifetime` seconds will be removed.
     *
     * @return boolean
     */
    public function gc($lifetime): int|false {
      $sql = "DELETE FROM {$this->table} WHERE time < :time";
      $sth = $this->db->prepare($sql);
      $sth->bindValue(':time', time() - (int) $lifetime, SQLITE3_INT);
      $ret = $sth->execute();
      if($ret === false) {
        throw new Exception(($this->db->errorInfo())[2]);
      }
      return true;
    }

    public function getTable() {
        return trim($this->table, '"');
    }

    public static function register($dbFilename = null) {
        $status = session_status();

        if (PHP_SESSION_ACTIVE === $status) {
            throw new \LogicException('A session is already open.');
        } elseif (PHP_SESSION_DISABLED === $status) {
            throw new \LogicException('PHP sessions are disabled.');
        }

        if ($dbFilename) {
            static::$dbFileName = $dbFilename;
        }

        $handler = new static();
        session_set_save_handler($handler, true);

        return $handler;
    }
}
