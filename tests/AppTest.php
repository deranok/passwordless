<?php declare(strict_types=1);
use PHPUnit\Framework\TestCase;

class TestMailer implements Mailer{
  public $to;
  public $subject;
  public $message;
  public $headers;
  
  private string $sender;
    
  public function __construct(string $sender) {
    $this->sender = $sender;
  }
  
  public function send(EmailValue $to, string $subject, string $message, array $headers): bool {
    $this->to = $to;
    $this->subject = $subject;
    $this->message = $message;
    $this->headers = $headers;
    $this->headers['from'] = $this->sender;
    return true;
  }
}

class FaultyMailer implements Mailer {
  private string $sender;
    
  public function __construct(string $sender) {
    $this->sender = $sender;
  }
  
  public function send(EmailValue $to, string $subject, string $message, array $headers): bool {
    $headers ['From'] = $this->sender;
    return false;
  }
}

class FakeResponse implements Response {
  public $included_files = [];
  public $sent_headers = [];
  public $output_messages = [];
  
  public function include_file(string $path) {
    $this->included_files[] = $path;
  }
  
  public function send_header(string $header) {
    $this->sent_headers[] = $header;
  }
  
  public function write(string $msg) {
    $this->output_messages[] = $msg;
  }
}

class TestSessionProvider implements SessionProvider {
  private $session_running;
  public $store;
  public $buffer;
  
  public function __construct(string $store, array &$container) {
    $this->store = $store;
    $this->buffer = $container;
  }
  
  public function init() {
    if($this->session_running === true) { 
      return true; 
    }
    $this->session_running = true;
  }
  
  public function contains(string $key) {
    return array_key_exists($key, $this->buffer);
  }
  
  public function set($key, $value) {
    $this->buffer[$key] = $value;
  }
  
  public function get($key) {
    if($this->contains($key)) {
      return $this->buffer[$key];
    }
    throw new Exception("No such key {$key} in session");
  }
  
  public function unset_key($key) {
    unset($this->buffer[$key]);
  }
}

class TestDBProvider implements DBProvider {
  public array $data;
  
  public function __construct() {
    $this->data = ["users" => [], "addresses" => [], 'link_requests' => []];
  }
  
  public function user_by_email(EmailValue $email) {
    foreach($this->data["addresses"] as $address) {
      if($address['email'] == $email->value()) {
        foreach($this->data["users"] as $user) {
          if($user["id"] == $address["fk_users"]) {
            return new User(new DBRecord("users", $user, $this));
          }
        }
      }
    }
    
    throw new UserEmailNotFoundException("No such user.");
  }
  
  public function new_user_record() {
    $user = ['id' => 1];
    $this->data['users'][] = $user;
    return new DBRecord("users", $user, $this);
  }
  
  public function get_related(string $to_record_type, DBRecord $from_record) {
    $ret = [];
    $relation_ref = "fk_" . $from_record->record_type;
    //~ if(!isset($this->data[$to_record_type])) {throw new Exception("here");}
    foreach($this->data[$to_record_type] as $related_fields) {
      if($related_fields[$relation_ref] == $from_record->field("id")) {
        $ret[] = new DBRecord($to_record_type, $related_fields, $this);
      }
    }
    return $ret;
  }
  
  public function user_by_id(int $id) {
    foreach($this->data["users"] as $user) {
      if($user['id'] === $id) {
        return new User(new DBRecord("users", $user, $this));
      }
    }
    
    throw new Exception("No such user.");
  }
  
  public function add_address(EmailValue $email, User $user) {
    $this->data["addresses"][] = [
      "fk_users" => $user->id, 'email' => $email->value(),
    ];
    return true;
  }
  
  public function link_address(EmailValue $email, User $user) {
    foreach($this->data["addresses"] as $idx => $address) {
      if($address['email'] == $email->value()) {
        $this->data["addresses"][$idx]['fk_users'] = $user->id;
        break;
      }
    }
    return true;
  }
  
  public function address_taken(EmailValue $email) {
    foreach($this->data["addresses"] as $address) {
      if($address['email'] == $email->value()) {
        return true;
      }
    }
    return false;
  }
  
  public function unset_address(EmailValue $email) {
    $new_addresses = [];
    foreach($this->data["addresses"] as $addr_idx => $address) {
      if($address["email"] != $email->value()) {
        $new_addresses[] = $address;
      }
    }
    $this->data["addresses"] = $new_addresses;
  }
  
  public function user_set_login_code(User $user, string $code) {
    $user_id = $user->id();
    foreach($this->data["users"] as $user_idx => $user) {
      if($user['id'] == $user_id) {
        $this->data['users'][$user_idx]['code'] = $code;
        $this->data['users'][$user_idx]['code_created_at'] = time();
        break;
      }
    }
  }
  
  public function user_refresh_login_code(User $user) {
    $user_id = $user->id();
    foreach($this->data["users"] as $user_idx => $user) {
      if($user['id'] == $user_id) {
        $this->$this->data['users'][$user_idx]['code_created_at'] = time();
        break;
      }
    }
  }
  
  public function user_unset_login_code(User $user) {
    $user_id = $user->id();
    foreach($this->data["users"] as $user_idx => $u) {
      if($u['id'] == $user_id) {
        unset($this->data['users'][$user_idx]['code']);
        break;
      }
    }
    
    $this->short_links_unset_target_contains($user->current_code());
  }
  
  public function user_set_link_code(User $user, string $code, EmailValue $to_email) {
    $this->data['link_requests'][] = [
      'fk_users' => $user->id(),
      'email' => $to_email->value(),
      'code' => $code,
      'created_at' => time(),
    ];
  }
  
  public function user_refresh_link_code(User $user, EmailValue $to_email) {
    $user_id = $user->id();
    $email = $to_email->value();
    foreach($this->data['link_requests'] as $req_idx => $link_request) {
      if(
        ($link_request['fk_users'] == $user_id) &&
        ($link_request['email'] == $email)
      ) {
        $this->data['link_requests'][$req_idx]['created_at'] = time();
        break;
      }
    }
  }
  
  public function unset_link_code(User $user, EmailValue $to_email, string $app_url, CodeGenerator $code_gen) {
    foreach($this->data['link_requests'] as $idx=>$link_request) {
      if(
        ($link_request['fk_users'] == $user->id()) &&
        ($link_request['email'] == $to_email->value())
      ) {
        unset($this->data['link_requests'][$idx]);
        break;
      }
    }
    
    $link_address_url = $user->link_address_url_prefix($app_url, $to_email);
    var_dump($link_address_url);
    $this->short_links_unset_target_contains($link_address_url);
  }
  
  public function short_links_add(string $short_code, string $link) {
    if(!array_key_exists('short_links', $this->data)) {
      $this->data['short_links'] = [];
    }
    
    $this->data['short_links'][] = [
      'code' => $short_code,
      'target' => $link,
      'created_at' => time(),
    ];
  }
  
  public function short_links_get(string $short_code) {
    throw new Exception("Not implemented");
  }
  
  public function short_links_unset_target_contains(string $substr) {
    if (!isset($this->data['short_links'])) { return true; };
    foreach($this->data['short_links'] as $short_link_idx => $short_link) {
      if(str_contains($short_link['target'], $substr)) {
        $remove_idx = $short_link_idx;
         break;
      }
    }
    
    if(isset($remove_idx)) {
      unset($this->data['short_links'][$remove_idx]);
    }
  }
  
  public function short_links_target_from_code(string $short_code) {
    if (!isset($this->data['short_links'])) { return '/'; };
    
    foreach($this->data['short_links'] as $short_link_idx => $short_link) {
      if($short_link['code'] == $short_code) {
        return $short_link['target'];
      }
    }
    
    return '/';
  }
}

final class AppTest extends TestCase {
  private string $app_url;
  protected function setUp(): void {
    $this->app_url = "http://passwordless";
  }
  
  public function testSendLink(): void {
    $req = new Request(['email' => 'user@test.com']);
    $resp = new FakeResponse();
    $mailer = new TestMailer('testmailer99@test.com');
    $sessions = [];
    $db = new TestDBProvider();
    $code_gen = new CodeGenerator($db);
    $session = new TestSessionProvider(':memory:', $sessions);
    
    $app = new App($req, $resp, $session, $db, $this->app_url);
    $this->assertSame($app->send_link($mailer, $code_gen), true);
    
    $db->data = [
      "users" => [],
      "addresses" => [],
    ];
    $app = new App($req, $resp, $session, $db, $this->app_url);
    $this->assertSame($app->send_link($mailer, $code_gen), true);
    // we should have more data here
    $this->assertSame(count($db->data['users']), 1); 
    $this->assertSame(count($db->data['addresses']), 1);
    
    $db->data = [
      "users" => [['id' => 1,],],
      "addresses" => [['fk_users' => 1, 'email' => 'user1@test.com']],
    ];
    $app = new App($req, $resp, $session, $db, $this->app_url);
    $this->assertSame($app->send_link($mailer, $code_gen), true);
  }
  
  public function testLogin(): void {
    $req = new Request([
      'email' => 'user@tester.com',
      'code' => 'abcdef',
    ]);
    $resp = new FakeResponse();
    $mailer = new TestMailer('testmailer99@test.com');
    $sessions = [];
    $db = new TestDBProvider();
    $session = new TestSessionProvider(':memory:', $sessions);
    
    $app = new App($req, $resp, $session, $db, $this->app_url);
    $this->assertSame($app->login(), -3); // catch all
    
    $db->data = [
      "users" => [['id'=>1, 'code'=>'abcdef','code_created_at'=>0],],
      "addresses" => [["fk_users" => 1, 'email' => 'user@tester.com',],],
    ];
    $app = new App($req, $resp, $session, $db, $this->app_url);
    $this->assertSame($app->login(), -1); // link expired
    
    $db->data = [
      "users" => [['id'=>1, 'code'=>'unknown_to_hacker','code_created_at'=>time()],],
      "addresses" => [["fk_users" => 1, 'email' => 'user@tester.com',],],
    ];
    $app = new App($req, $resp, $session, $db, $this->app_url);
    $this->assertSame($app->login(), -2); // generic link error
    
    $db->data = [
      "users" => [['id'=>1, 'code'=>'abcdef','code_created_at'=>time()],],
      "addresses" => [["fk_users" => 1, 'email' => 'user@tester.com',],],
    ];
    $app = new App($req, $resp, $session, $db, $this->app_url);
    $this->assertSame($app->login(), true);
  }
  
  public function testRemoveShortLinkAfterLogin(): void {
    $req = new Request(['email' => 'user@test.com']);
    $resp = new FakeResponse();
    $mailer = new TestMailer('testmailer99@test.com');
    $sessions = [];
    $db = new TestDBProvider();
    $code_gen = new CodeGenerator($db);
    $session = new TestSessionProvider(':memory:', $sessions);
    
    $app = new App($req, $resp, $session, $db, $this->app_url);
    
    $req = new Request(
      ['email' => 'user@test.com'],
    );
    
    $app->send_link($mailer, $code_gen);
    $this->assertSame(count($db->data['short_links']), 1);
    
    $req = new Request(
      [
        'email' => 'user@test.com',
        'code' => $db->data['users'][0]['code'],
      ],
    );
    
    $app = new App($req, $resp, $session, $db, $this->app_url);
    $app->login();
    $this->assertSame(count($db->data['short_links']), 0);
  }
  
  public function testIsLoggedIn(): void {
    $req = new Request([
      'email' => 'user@test.com',
      'code' => 'abcdef',
    ]);
    $resp = new FakeResponse();
    $mailer = new TestMailer('testmailer99@test.com');
    $sess_buff = [];
    $session = new TestSessionProvider(':memory:', $sess_buff);
    $db = new TestDBProvider();
    
    $db->data = [
      "users" => [['id'=>1, 'code'=>'abcdef','code_created_at'=>time()],],
      "addresses" => [["fk_users" => 1, 'email' => 'user@test.com',],],
    ];
    $app = new App($req, $resp, $session, $db, $this->app_url);
    $app->login();
    
    $this->assertSame($app->is_logged_in(), true);
  }
  
  public function testLogout(): void {
    $req = new Request([
      'email' => 'user@test.com',
      'code' => 'abcdef',
    ]);
    $resp = new FakeResponse();
    $mailer = new TestMailer('testmailer99@test.com');
    $sess_buff = [];
    $session = new TestSessionProvider(':memory:', $sess_buff);
    $db = new TestDBProvider();
    
    $db->data = [
      "users" => [['id'=>1, 'code'=>'abcdef','code_created_at'=>time()],],
      "addresses" => [["fk_users" => 1, 'email' => 'user@test.com',],],
    ];
    $app = new App($req, $resp, $session, $db, $this->app_url);
    $app->login();
    $app->logout();

    $this->assertSame($session->buffer, []);
  }
  
  public function testUsernane(): void {
    $req = new Request([
      'email' => 'user@test.com',
      'code' => 'abcdef',
    ]);
    $resp = new FakeResponse();
    $mailer = new TestMailer('testmailer99@test.com');
    $sess_buff = [];
    $session = new TestSessionProvider(':memory:', $sess_buff);
    $db = new TestDBProvider();
    
    $db->data = [
      "users" => [['id'=>1, 'code'=>'abcdef','code_created_at'=>time()],],
      "addresses" => [["fk_users" => 1, 'email' => 'user@test.com',],],
    ];
    $app = new App($req, $resp, $session, $db, $this->app_url);
    $app->login();
    $this->assertSame($app->username(), "user@test.com");
  
    $db->data = [
      "users" => [['id'=>1, 'code'=>'abcdef','code_created_at'=>time()],],
      "addresses" => [["fk_users" => 1, 'email' => 'notcreated@test.com',]],
    ];
    $app->logout();
    $app = new App($req, $resp, $session, $db, $this->app_url);
    $this->assertSame($app->username(), "not found");
  }
  
  public function testSendLinkAddress(): void {
    $req = new Request([
      'email' => 'user@test.com',
      'code' => 'abcdef',
    ]);
    $resp = new FakeResponse();
    $mailer = new TestMailer('testmailer99@test.com');
    $sess_buff = [];
    $session = new TestSessionProvider(':memory:', $sess_buff);
    $db = new TestDBProvider();
    $db->data["users"] = [['id'=>1, 'code'=>'abcdef','code_created_at'=>time()],];
    $db->data["addresses"] = [["fk_users" => 1, 'email' => 'user@test.com',]];
    
    $app = new App($req, $resp, $session, $db, $this->app_url);
    $app->logout();
    $code_gen = new CodeGenerator($db);
    $this->assertSame($app->send_link_address($mailer, $code_gen), -1);

    $req = new Request([
      'email' => 'user@test.com',
      'code' => 'abcdef',
    ]);
    $app = new App($req, $resp, $session, $db, $this->app_url);
    $app->login();
    $req = new Request([
      'not_email' => 'user@test.com',
    ]);
    $app = new App($req, $resp, $session, $db, $this->app_url);
    $this->assertSame($app->send_link_address($mailer, $code_gen), -2);
    
    $req = new Request([
      'email' => 'user@test.com',
    ]);
    $app = new App($req, $resp, $session, $db, $this->app_url);
    $this->assertSame($app->send_link_address(new FaultyMailer('faultymailer99@test.com'), $code_gen), -3);
    
    $req = new Request([
      'email' => 'user2@test.com',
    ]);
    $app = new App($req, $resp, $session, $db, $this->app_url);
    $this->assertSame($app->send_link_address(new FaultyMailer('faultymailer99@test.com'), $code_gen), -4);
    
    $req = new Request([
      'email' => 'user2@test.com',
    ]);
    $app = new App($req, $resp, $session, $db, $this->app_url);
    $this->assertSame($app->send_link_address($mailer, $code_gen), true);
  }
  
  public function testLinkAddress(): void {
    $req = new Request([]);
    $resp = new FakeResponse();
    $mailer = new TestMailer('testmailer99@test.com');
    $sess_buff = [];
    $session = new TestSessionProvider(':memory:', $sess_buff);
    $db = new TestDBProvider();
    $db->data = [
      "users" => [['id'=>1, 'code'=>'abcdef','code_created_at'=>time()],],
      "addresses" => [["fk_users" => 1, 'email' => 'user1@test.com',],],
    ];
    $app = new App($req, $resp, $session, $db, $this->app_url);
    $code_gen = new CodeGenerator($db);
    $this->assertSame($app->link_address($code_gen), -1);
    
    $req = new Request([
      'email' => 'user1@test.com',
      'to' => 'user2@test.com',
      'code' => 'abcdef',
    ]);
    $db->data = [
      "users" => [['id'=>1, 'code'=>'abcdef','code_created_at'=>time()],],
      "addresses" => [["fk_users" => 1, 'email' => 'unknown_to_hacker@gmail.com',],],
    ];
    $app = new App($req, $resp, $session, $db, $this->app_url);
    $this->assertSame($app->link_address($code_gen), -2);
    
    $db->data = [
      "users" => [['id'=>1, 'code'=>'abcdef','code_created_at'=>time()],],
      "addresses" => [["fk_users" => 1, 'email' => 'user1@test.com',],],
      "link_requests" => [["fk_users" => 1, 'email' => 'user2@test.com', 'code' => 'unknown_to_hacker']],
    ];
    $app = new App($req, $resp, $session, $db, $this->app_url);
    $this->assertSame($app->link_address($code_gen), -3);
    
    $db->data = [
      "users" => [['id'=>1, 'code'=>'abcdef','code_created_at'=>time()],],
      "addresses" => [["fk_users" => 1, 'email' => 'user1@test.com',],],
      "link_requests" => [
        ["fk_users" => 1, 'email' => 'user2@test.com', 'code' => 'abcdef', 'created_at' => 0]],
    ];
    $app = new App($req, $resp, $session, $db, $this->app_url);
    $this->assertSame($app->link_address($code_gen), -4);
    
    $db->data = [
      "users" => [['id'=>1, 'code'=>'abcdef','code_created_at'=>time()],],
      "addresses" => [["fk_users" => 1, 'email' => 'user1@test.com',],],
      "link_requests" => [
        ["fk_users" => 1, 'email' => 'user2@test.com', 'code' => 'abcdef', 'created_at' => time()]],
    ];
    $app = new App($req, $resp, $session, $db, $this->app_url);
    $this->assertSame($app->link_address($code_gen), true);
    $this->assertSame(count($db->data["addresses"]), 2);
    
    $db->data = [
      "users" => [['id'=>1, 'code'=>'abcdef','code_created_at'=>time()],],
      "addresses" => [
        ["fk_users" => 1, 'email' => 'user1@test.com',],
        ["fk_users" => 2, 'email' => 'user2@test.com',],
      ],
      "link_requests" => [
        ["fk_users" => 1, 'email' => 'user2@test.com', 'code' => 'abcdef', 'created_at' => time()]],
    ];
    $app = new App($req, $resp, $session, $db, $this->app_url);
    $this->assertSame($app->link_address($code_gen), true);
    $this->assertSame($db->data["addresses"][1]["fk_users"], 1);
    
    $req = new Request([
      'email' => 'user1@test.com',
      'code' => 'abcdef',
    ]);
    $db->data = [
      "users" => [['id'=>1, 'code'=>'abcdef','code_created_at'=>time()],],
      "addresses" => [
        ["fk_users" => 1, 'email' => 'user1@test.com',],
      ],
      'link_requests' => [],
    ];
    $app = new App($req, $resp, $session, $db, $this->app_url);
    $app->login();
    $app->req = new Request([
      'email' => 'user2@test.com',
    ]);
    $app->send_link_address($mailer, $code_gen);
    $this->assertSame(count($db->data['short_links']), 1);
    $app->req = new Request([
      'email' => 'user1@test.com',
      'to' => 'user2@test.com',
      'code' => $db->data['link_requests'][0]['code'],
    ]);
    $app->link_address($code_gen);
    $this->assertSame(count($db->data['short_links']), 0);
  }
  
  public function testUnlinkAddress(): void {
    $req = new Request([
      'email' => 'user1@test.com',
      'code' => 'abcdef',
    ]);
    $resp = new FakeResponse();
    $mailer = new TestMailer('testmailer99@test.com');
    $sess_buff = [];
    $session = new TestSessionProvider(':memory:', $sess_buff);
    $db = new TestDBProvider();
    $db->data = [
      "users" => [['id'=>1, 'code'=>'abcdef','code_created_at'=>time()],],
      "addresses" => [["fk_users" => 1, 'email' => 'user1@test.com',],],
      "link_requests" => [
        ["fk_users" => 1, 'email' => 'user1@test.com', 'code' => 'abcdef', 'created_at' => time()]],
    ];
    $app = new App($req, $resp, $session, $db, $this->app_url);
    $app->login();
    $app->logout();
    $this->assertSame($app->unlink_address(), -1);
    
    $db->data["users"][0] = ['id'=>1, 'code'=>'abcdef','code_created_at'=>time()];
    $app = new App($req, $resp, $session, $db, $this->app_url);
    $app->login();
    $this->assertSame($app->unlink_address(), -1);
    
    $req = new Request([
      'address' => 'user1@test.com',
    ]);
    $db->data = [
      "users" => [['id'=>1, 'code'=>'abcdef','code_created_at'=>time()],],
      "addresses" => [
        ["fk_users" => 1, 'email' => 'user1@test.com',],
        ["fk_users" => 2, 'email' => 'user2@test.com',],
      ],
    ];
    $app = new App($req, $resp, $session, $db, $this->app_url);
    $this->assertSame($app->unlink_address(), -2);
    
    $req = new Request([
      'address' => 'user1@test.com',
    ]);
    $db->data = [
      "users" => [
        ['id'=>1, 'code'=>'abcdef','code_created_at'=>time(),],
      ],
      "addresses" => [
        ["fk_users" => 1, "email" => "user1@test.com"],
        ["fk_users" => 1, "email" => "user1_again@test.com"],
      ],
    ];
    $app = new App($req, $resp, $session, $db, $this->app_url);
    $app->unlink_address();
    $this->assertSame(count($db->data["addresses"]), 1);
  }
  
  public function testLinkedAddresses(): void {
    $req = new Request([
      'email' => 'user1@gmail.com',
      'code' => 'abcdef',
    ]);
    $resp = new FakeResponse();
    $mailer = new TestMailer('testmailer99@test.com');
    $sess_buff = [];
    $session = new TestSessionProvider(':memory:', $sess_buff);
    $db = new TestDBProvider();
    $db->data = [
      "users" => [['id'=>1, 'code'=>'abcdef','code_created_at'=>time()],],
      "addresses" => [
        ["fk_users" => 1, 'email' => 'user1@gmail.com',],
        ["fk_users" => 1, 'email' => 'user1_again@gmail.com',],
      ],
    ];
    $app = new App($req, $resp, $session, $db, $this->app_url);
    $app->login();
    $app->logout();
    $this->assertSame($app->linked_addresses(), false);
    
    $db->data["users"][0] = ['id'=>1, 'code'=>'abcdef','code_created_at'=>time()];
    
    $app = new App($req, $resp, $session, $db, $this->app_url);
    $app->login();
    $this->assertSame($app->linked_addresses(), true);
  }
}
