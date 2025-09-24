<?php
  include_once('config.php');
  include_once('sessions.php');
  include_once('users.php');
  
  class EmailValue {
    private $val;
    public function __construct(string $email) {
      $email = filter_var($email, FILTER_VALIDATE_EMAIL);
      if(is_bool($email)) {
        throw new Exception('Bad value for email.');
      }
      $this->val = $email;
    }
    
    public function value() {
      return $this->val;
    }
  }
  
  class CodeGenerator {
    private $db;
    // TODO cache data
    public function __construct(DBProvider $db) {
      $this->db = $db;
    }
    
    public static function generateCode(int $len) {
      $alphabet = [
             'A',      'a', 'q',
        '2', 'B', 'R', 'b', 'r',
        '3',      
        '4', 'D', 'T', 'd', 't',
        '5', 'E',      'e',     
        '6',       
        '7', 'G',      'g', 
        '8', 'H',      'h', 
        '9',      'Y',      'y',
             'J',       
             
                    
             'M',      'm', 
             'N',      'n', 
      ];
      $count_alphabet = count($alphabet);
      $ret = "";
      while(strlen($ret) < $len) {
        $ret .= $alphabet[random_int(0, $count_alphabet - 1)];
      }
      
      return $ret;
    }
    
    public function login_code(User $user) {
      $code = $user->current_code();
      $code_created_at = $user->current_code_created_at();
      if(is_null($code)) {
        // if user has no code, create it and return it
        $new_code = $this->generateCode(6);
        $this->db->user_set_login_code($user, $new_code);
        return $new_code;
      }
      
      if(($code_created_at + (15*60)) > time()) {
        // if user's code has expired, create a new one and return it
        $new_code = $this->generateCode(6);
        $this->db->user_set_login_code($user, $new_code);
        return $new_code;
      }
      
      // refresh it and return it
      $this->db->user_refresh_login_code($user);
      return $code;
    }
        
    public function link_code(User $user, EmailValue $to_email) {
      $user_link_requests = $user->link_requests();
      foreach($user_link_requests as $link_request) {
        if($link_request->field("email") == $to_email->value()) {
          $existing_request = $link_request;
          break;
        }
      }

      if(isset($existing_request)) {
        // refresh the code the return it
        $code = $existing_request->field("code");
        $this->db->user_refresh_link_code($user, $to_email);
        return $code;
      }
      
      $code = $this->generateCode(6);

      $this->db->user_set_link_code($user, $code, $to_email);
      return $code;
    }
    
    public static function shortCodeUrl(string $app_url, string $short_code) {
      return "{$app_url}/s/{$short_code}";
    }
    
    public function create_shortened_link(string $link, string $app_url) {
      $short_code = $this->generateCode(6);
      $short_code_url = $this->shortCodeUrl($app_url, $short_code);
      $this->db->short_links_add($short_code, $link);
      return $short_code_url;
    }
  }
  
  class Request {
    private $req;
    
    public function __construct(array $req) {
      $this->req = $req;
    }
    
    public function get(string $key) {
      if(!array_key_exists($key, $this->req)) {
        throw new Exception('$key not in request');
      }
      
      return $this->req[$key];
    }
  }
  
  interface Response {
    public function include_file(string $path);
    public function send_header(string $header);
    public function write(string $msg);
  }
  
  class IOResponse implements Response {
    public function include_file(string $path) {
      global $error_msg;
      global $user_addresses;
      include($path);
    }
    
    public function send_header(string $header) {
      header($header);
    }
    
    public function write(string $msg) {
      echo($msg);
    }
  }
  
  interface Mailer {
    public function send(EmailValue $to, string $subject, string $message, array $headers): bool;
  }
  
  class MailerException extends Exception {}
  class IOMailer implements Mailer {
    private string $sender;
    
    public function __construct(string $sender) {
      $this->sender = $sender;
    }
    
    public function send(EmailValue $to, string $subject, string $message, array $headers): bool {
      $headers ['From'] = $this->sender;
      return mail($to->value(), $subject, $message, $headers);
    }
    
  }
  
  class NullMailer implements Mailer {
    private string $sender;
    
    public function __construct(string $sender) {
      $this->sender = $sender;
    }
    
    public function send(EmailValue $to, string $subject, string $message, array $headers): bool {
      $headers ['From'] = $this->sender;
      return true;
    }
    
  }
  
  interface SessionProvider {
    public function init();
    public function contains(string $key);
    public function set($key, $value);
    public function get($key);
    public function unset_key($key);
  }
  
  class PdoSession implements SessionProvider {
    private $session_running;
    private $db;
    public $buffer;
    
    public function __construct(PDO $db) {
      $this->db = $db;
    }
    
    public function init() {
      if($this->session_running === true) { 
        return true; 
      }
      $sessions_handler = new PdoSessionHandler($this->db);
      session_set_save_handler($sessions_handler);
      session_start();
      $this->session_running = true;
    }
    
    public function contains(string $key) {
      if(!array_key_exists($key, $_SESSION)) {
        return false;
      }
      return (!is_null($_SESSION[$key]));
    }
    
    public function get($key) {
      if($this->contains($key)) {
        return $_SESSION[$key];
      }
      throw new Exception("No such key $key in session");
    }
    
    public function set($key, $value) {
      $_SESSION[$key] = $value;
    }
    
    public function unset_key($key) {
      unset($_SESSION[$key]);
    }
  }
  
  interface DBProvider {
    public function user_by_email(EmailValue $email);
    public function get_related(string $to_record_type, DBRecord $from_record);
    public function user_by_id(int $id);
    public function add_address(EmailValue $email, User $user);
    public function link_address(EmailValue $email, User $user);
    public function address_taken(EmailValue $email);
    public function unset_address(EmailValue $email);
    public function user_set_login_code(User $user, string $new_code);
    public function user_unset_login_code(User $user);
    public function user_set_link_code(User $user, string $code, EmailValue $to_email);
    public function user_refresh_login_code(User $user);
    public function user_refresh_link_code(User $user, EmailValue $to_email);
    public function unset_link_code(User $user, EmailValue $to_email, string $app_url, CodeGenerator $code_gen);
    public function short_links_add(string $short_code, string $link);
    public function short_links_target_from_code(string $short_code);
    public function short_links_unset_target_contains(string $substr);
  }
  
  class DBRecord {
    private $fields;
    private $db;
    readonly string $record_type;
    
    public function __construct(string $record_type, array $fields, DBProvider $db) {
      $this->fields = $fields;
      $this->record_type = $record_type;
      $this->db = $db;
    }
    
    public function field(string $fieldname) {
      if(array_key_exists($fieldname, $this->fields)) {
        return $this->fields[$fieldname];
      }
      return null;
    }
    
    public function get_related(string $record_type) {
      return $this->db->get_related($record_type, $this);
    }
    
    public function set_field(string $field, $value) {
      $this->db->update_record($field, $value, $this);
    }
  }
  
  class PdoDBProvider implements DBProvider {
    private $db;
    
    public function __construct(PDO $db) {
      $this->db = $db;
    }
    
    public function user_by_email(EmailValue $email) {
      $query = "
        SELECT users.id AS id, users.code AS code, users.code_created_at AS code_created_at
        FROM addresses
        LEFT JOIN users ON users.id = addresses.fk_users
        WHERE addresses.email = ?
        LIMIT 1;";
      $stmt = $this->db->prepare($query);
      $email_value = $email->value();
      $stmt->bindParam(1, $email_value,  PDO::PARAM_STR);
      
      if($stmt->execute() === false) {
        throw new Exception("DB exec failed");
      }
      $rows = [];
      while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $rows[] = $row;
      }
      
      if(count($rows) == 0) {
        throw new UserEmailNotFoundException('No such user');
      }
      
      return new User(new DBRecord("users", $rows[0], $this));
    }
    
    public function get_related(string $to_record_type, DBRecord $from_record){
      $from_table = $from_record->record_type;
      $from_id = $from_record->field('id');
      $query = "
        SELECT {$to_record_type}.* 
        FROM {$from_table}
          LEFT JOIN {$to_record_type} ON {$to_record_type}.fk_{$from_table} = {$from_table}.id
        WHERE {$from_table}.id = ?;
      ";

      $stmt = $this->db->prepare($query);
      $stmt->bindParam(1, $from_id, PDO::PARAM_INT);
      $res = $stmt->execute();
      $rows = [];
      while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $rows[] = new DBRecord($to_record_type, $row, $this);
      }
      return $rows;
    }
    
    public function user_by_id(int $id){
      $query = "
        SELECT users.*
        FROM users
        WHERE id={$id};
      ";
      
      $stmt = $this->db->prepare($query);
      $res = $stmt->execute();
      $rows = [];
      while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $rows[] = $row;
      }
      
      if(count($rows) == 0) {
        throw new Exception("No such user.");
      }
      
      return new User(new DBRecord("users", $rows[0], $this));
    }
    
    public function new_user_record() {
      $insert_user_query = "
        INSERT INTO users() values() RETURNING id;
      ";
      $stmt = $this->db->prepare($insert_user_query);
      $stmt->execute();
      $row = $stmt->fetch(PDO::FETCH_ASSOC);
      return new DBRecord("users", $row, $this);
    }
    
    public function add_address(EmailValue $email, User $user) {
      $email_value = $email->value();
      $user_id = $user->id;
      $query = "
        INSERT INTO addresses(fk_users, email) 
        VALUES (?, ?);
      ";
      $stmt = $this->db->prepare($query);
      $stmt->bindParam(1, $user_id, PDO::PARAM_INT);
      $stmt->bindParam(2, $email_value, PDO::PARAM_STR);
      $res = $stmt->execute();
      return ($res);
    }
    
    public function link_address(EmailValue $email, User $user) {
      $user_id = $user->id;
      $email = $email->value();
      $query = "
        UPDATE addresses SET fk_users=? WHERE email=?;
      ";
      $stmt = $this->db->prepare($query);
      $stmt->bindParam(1, $user_id, PDO::PARAM_INT);
      $stmt->bindParam(2, $email, PDO::PARAM_STR);
      $res = $stmt->execute();
      return ($res);
    }
    
    public function address_taken(EmailValue $email) {
      $email_value = $email->value();
      $query = "SELECT * FROM addresses WHERE email=? LIMIT 1;";
      $stmt = $this->db->prepare($query);
      $stmt->bindParam(1, $email_value, PDO::PARAM_STR);
      $res = $stmt->execute();
      $rows = [];
      while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $rows[] = $row;
      }
      return(count($rows) > 0);
    }
    
    public function unset_address(EmailValue $email) {
      $email_value = $email->value();
      $query = "DELETE FROM addresses WHERE email=?;";
      
      $stmt = $this->db->prepare($query);
      $stmt->bindParam(1, $email_value, PDO::PARAM_STR);
      
      return($stmt->execute());
    }
    
    public function user_set_login_code(User $user, string $code) {
      $query = "UPDATE users SET code=?, code_created_at=? WHERE id=?";
      $stmt = $this->db->prepare($query);
      $stmt->bindParam(1, $code, PDO::PARAM_STR);
      $created_at = time();
      $stmt->bindParam(2, $created_at, PDO::PARAM_INT);
      $user_id = $user->id();
      $stmt->bindParam(3, $user_id, PDO::PARAM_INT);
      $stmt->execute();
    }
    
    public function user_refresh_login_code(User $user) {
      $query = "UPDATE users SET code_created_at=? WHERE id=?";
      $refreshed_at = time();
      $user_id = $user->id();
      $stmt = $this->db->prepare($query);
      $stmt->bindParam(1, $refreshed_at, PDO::PARAM_INT);
      $stmt->bindParam(2, $user_id, PDO::PARAM_INT);
      $stmt->execute();
    }
    
    public function user_unset_login_code(User $user) {
      $query = "UPDATE users SET code=null WHERE id=?";
      $stmt = $this->db->prepare($query);
      $user_id = $user->id();
      $stmt->bindParam(1, $user_id, PDO::PARAM_INT);
      $stmt->execute();
      $this->short_links_unset_target_contains($user->current_code());
    }
    
    public function user_set_link_code(User $user, string $code, EmailValue $to_email) {
      $query = "INSERT INTO link_requests(fk_users, email, code, created_at) VALUES (?, ?, ?, ?)";
      $stmt = $this->db->prepare($query);
      $user_id = $user->id();
      $stmt->bindParam(1, $user_id, PDO::PARAM_INT);
      $email = $to_email->value();
      $stmt->bindParam(2, $email, PDO::PARAM_STR);
      $stmt->bindParam(3, $code, PDO::PARAM_STR);
      $time = time();
      $stmt->bindParam(4, $time, PDO::PARAM_INT);
      $stmt->execute();
    }
    
    public function user_refresh_link_code(User $user, EmailValue $to_email) {
      $query = "UPDATE link_requests SET created_at=? WHERE fk_users=? AND email=?";
      $time = time();
      $user_id = $user->id();
      $email = $to_email->value();
      $stmt = $this->db->prepare($query);
      $stmt->bindParam(1, $time, PDO::PARAM_INT);
      $stmt->bindParam(2, $user_id, PDO::PARAM_INT);
      $stmt->bindParam(3, $email, PDO::PARAM_STR);
      $stmt->execute();
    }
    
    public function unset_link_code(User $user, EmailValue $to_email, string $app_url, CodeGenerator $code_gen) {
      $query = "DELETE FROM link_requests WHERE fk_users=? AND email=?";
      $user_id = $user->id();
      $email = $to_email->value();
      $stmt = $this->db->prepare($query);
      $stmt->bindParam(1, $user_id, PDO::PARAM_INT);
      $stmt->bindParam(2, $email, PDO::PARAM_STR);
      $stmt->execute();
      
      $link_address_url = $user->link_address_url_prefix($app_url, $to_email);
      $this->short_links_unset_target_contains($link_address_url);
    }
    
    public function short_links_add(string $short_code, string $link) {
      $query = "INSERT INTO short_links(code, target, created_at) VALUES(?, ?, ?)";
      $now = time();
      $stmt = $this->db->prepare($query);
      $stmt->bindParam(1, $short_code, PDO::PARAM_STR);
      $stmt->bindParam(2, $link, PDO::PARAM_STR);
      $stmt->bindParam(3, $now, PDO::PARAM_INT);
      
      $stmt->execute();
    }
    
    public function short_links_target_from_code(string $short_code) {
      $query = "SELECT short_links.target FROM short_links WHERE code = ? LIMIT 1";
      $stmt = $this->db->prepare($query);
      $stmt->bindParam(1, $short_code, PDO::PARAM_STR);
      $res = $stmt->execute();
      $rows = [];
      while($row = $stmt->fetch(PDO::FETCH_ASSOC)) { $rows[] = $row; }
      if(!isset($rows[0])) {return '/';}
      return $rows[0]['target'];
    }
    
    public function short_links_unset_target_contains(string $substr) {
      $query = "DELETE FROM short_links WHERE short_links.target LIKE ?";
      $substr .= "%";
      $stmt = $this->db->prepare($query);
      $stmt->bindParam(1, $substr, PDO::PARAM_STR);
      $stmt->execute();
    }
  }
  
  class App {
    public $req;
    public $resp;
    public $session;
    public $db;
    public $url;
    
    function __construct(
      Request $req, 
      Response $resp, 
      SessionProvider $sess, 
      DBProvider $db, 
      string $url
    ) {
      $this->req = $req;
      $this->resp = $resp;
      $this->session = $sess;
      $this->db = $db;
      $this->url = $url;
    }
    
    function send_link($mailer, CodeGenerator $code_gen) {
      global $error_msg;
      try {
        $email = new EmailValue($this->req->get('email'));
      } catch(Exception $e) {
        $error_msg = "Bad request. Enter your email address and try again.";
        $this->resp->include_file('htmx/link_send_failed.htmx');
        return false;
      }
            
      try {
        $user = $this->db->user_by_email($email);
      } catch (UserEmailNotFoundException $e) {
        try {
          $user = User::create_user_by_email($email, $this->db);
        } catch (Exception $e) {
          $error_msg = $e->getMessage();
          $this->resp->include_file('htmx/link_send_failed.htmx');
          return false;
        }
      }
            
      try {
        $user->send_link($email, $mailer, $code_gen, $this->url);
      } catch(MailerException $e) {
        $error_msg = $e->getMessage();
        $this->resp->include_file('htmx/link_send_failed.htmx');
        return false;
      }
      
      $this->resp->include_file('htmx/link_sent.htmx');
      return true;
    }
  
    function login() {
      $this->session->init();
      
      if($this->session->contains('user_id')) {
        $this->resp->send_header("Location: /home.html");
        return true;
      }
      
      try {
        $email = new EmailValue($this->req->get('email'));
        $code = $this->req->get('code');
      } catch (Exception $e) {
        $this->resp->send_header("Location: /login.html");
        return false;
      }
      
      
      try {
        sleep(1); // spam prevention
        $user = $this->db->user_by_email($email);
        $user->login($code, $this->session, $this->db);
      } catch(LinkExpiredException $e) {
        $this->resp->send_header("Location: /login.html?trigger=link_expired");
        return -1;
      } catch(LinkErrorException $e) {
        $this->resp->send_header("Location: /login.html?trigger=link_error");
        return -2;
      } catch(Exception $e) {
        $this->resp->send_header("Location: /login.html");
        return -3;
      }
      
      $this->resp->send_header("Location: /home.html");
      return true;
    }
  
    function is_logged_in() {
      $this->session->init();
      if($this->session->contains('user_id')) {
        $this->resp->write('true');
        return true;
      }
      $this->resp->write('false');
      return false;
    }
  
    function logout() {
      $this->session->init();
      $this->session->unset_key('user_id');
      header("HX-Location: /home.html");
    }
  
    function username() {
      $this->session->init();
      try {
        $user = $this->db->user_by_id((int) $this->session->get('user_id'));
      } catch(Exception $e) {
        $this->resp->write('not found');
        return 'not found';
      }
      
      $username = $user->get_username();
      $this->resp->write($username);
      return $username;
    }
  
    function send_link_address($mailer, CodeGenerator $code_gen) {
      $this->session->init();
            
      try {
        $user = $this->db->user_by_id((int) $this->session->get('user_id'));
      } catch(Exception $e) {
        return -1;
      }
      
      global $error_msg;
      try {
        $email = new EmailValue($this->req->get('email'));
      } catch(Exception $e) {
        $error_msg = 'There seems to be an error. Check your inputs and try again.';
        $this->resp->include_file('htmx/home_link_send_failed.htmx');
        return -2;
      }
      
      try {
        $user->send_link_address($email, $mailer, $code_gen, $this->url);
      } catch(IdempotencyViolationException $e) {
        $error_msg = $e->getMessage();
        $this->resp->include_file('htmx/home_link_send_failed.htmx');
        return -3;
      } catch(FaultyMailerException $e) {
        $error_msg = $e->getMessage();
        $this->resp->include_file('htmx/home_link_send_failed.htmx');
        return -4;
      } catch(Exception $e) {
        $error_msg = $e->getMessage();
        $this->resp->include_file('htmx/home_link_send_failed.htmx');
        return -5;
      }
      
      $this->resp->include_file('htmx/home_link_sent.htmx');
      return true;
    }
  
    function link_address(CodeGenerator $code_gen) {
      try {
        $email = new EmailValue($this->req->get('email'));
        $to_email = new EmailValue($this->req->get('to'));
        $code = $this->req->get('code');
      } catch(Exception $e) {
        $this->resp->send_header("Location: /home.html?trigger=request_error");
        return -1;
      }
      
      try {
        $user = $this->db->user_by_email($email);
      } catch (Exception $e) {
        $this->resp->send_header("Location: /");
        return -2;
      }
      
      try {
        $user->link_address($to_email, $code, $this->db, $this->url, $code_gen);
      } catch (LinkErrorException $e) {
        $this->resp->send_header("Location: /home.html?trigger=link_error");
        return -3;
      } catch (LinkExpiredException $e) {
        $this->resp->send_header("Location: /home.html?trigger=link_expired");
        return -4;
      }
      
      $this->resp->send_header("Location: /home.html");
      return true;
    }
  
    function unlink_address() {
      $this->session->init();
      
      try {
        $user = $this->db->user_by_id((int) $this->session->get('user_id'));
        $address = new EmailValue($this->req->get('address'));
      } catch(Exception $e) {
        $this->linked_addresses();
        return -1;
      }

      try {
        $user->unlink_address($address, $this->db);
      } catch (Exception $e) {
        $this->linked_addresses();
        return -2;
      }
      
      $this->linked_addresses();
      return $user->linked_addresses();
    }
  
    function linked_addresses() {
      $this->session->init();
      try {
        $user = $this->db->user_by_id((int) $this->session->get('user_id'));
      } catch(Exception $e) {
        return false;
      }

      $linked_addresses = $user->linked_addresses();
      global $user_addresses;
      $user_addresses = [];
      foreach($linked_addresses as $linked_address) {
        $user_addresses[] = $linked_address->field("email");
      }
      $this->resp->include_file('htmx/home_linked_addresses.htmx');
      return true;
    }
    
    public function redirect_short_link() {
      $matched = preg_match("/\/s\/(?<code>.+)/", $_SERVER['REQUEST_URI'], $matches);
      if(($matched != 1) || (! isset($matches['code']))) {
        $this->resp->send_header("Location: /");
        return;
      }
      $short_code = $matches['code'];
      $target = $this->db->short_links_target_from_code($short_code);
      $this->resp->send_header("Location: $target");
    }
  
    function cowsay() {
      $saying = <<<COWSAY
   __________________________________________
  / You are only young once, but you can     \
  \ stay immature indefinitely.              /
   +----------------------------------------+
     \
      \
          .--.
         |o_o |
         |:_/ |
        //   \ \
       (|     | )
      /'\_   _/`\
      \___)=(___/
COWSAY;
      return($saying);
    }
  }
  
  //** MAIN **//
  if(in_array(PHP_SAPI, ['apache2handler'])) {
    $db_file = new PDO("mysql:host={$db_host};dbname={$db_name}", $db_user, $db_pass);
    $code_gen = new CodeGenerator(new PdoDBProvider($db_file));
    $mailer = new $mailerklass($mail_sender_address);
    $app = new App(
      new Request($_REQUEST), 
      new IOResponse(),
      new PdoSession($db_file),
      new PdoDBProvider($db_file),
      $app_url,
    );
    
    $endpoint ='';
    if(array_key_exists('PATH_INFO', $_SERVER)) {
      $endpoint = trim($_SERVER['PATH_INFO'], ' /');
    }
    
    if($endpoint == '') {
      if(str_starts_with($_SERVER['REQUEST_URI'], '/s/')) {$endpoint = 's';}
    }
    
    switch($endpoint) {
      case 'send_link': $app->send_link($mailer, $code_gen); break;
      case 'login': $app->login(); break;
      case 'logout': $app->logout(); break;
      case 'send_link_address': $app->send_link_address($mailer, $code_gen); break;
      case 'link_address': $app->link_address($code_gen); break;
      case 'unlink_address': $app->unlink_address(); break;
      case 'linked_addresses': $app->linked_addresses(); break;
      case 'username': $app->username(); break;
      case 'is_logged_in': $app->is_logged_in(); break;
      case 's': $app->redirect_short_link(); break;
      default: print('<pre>'.$app->cowsay().'</pre>');
    }
  }
?>
