<?php 
  class LinkExpiredException extends Exception {}
  class LinkErrorException extends Exception {}
  class IdempotencyViolationException extends Exception {}
  class FaultyMailerException extends Exception {}
  class UserEmailNotFoundException extends Exception {}
  
  class User {
    public $id;
    public $addresses;
    private $record;
    private $login_link_url;
    
    public function __construct(DBRecord $record) {
      $this->id = $record->field('id');
      $this->addresses = $record->get_related('addresses');
      $this->record = $record;
      return $this;
    }
    
    public static function create_user_by_email(EmailValue $email, DBProvider $db){
      $user_record = $db->new_user_record();
      $res_user = new User($user_record);
      if($db->address_taken($email)){
        throw new Exception("Address is already registered");
      }
      $db->add_address($email, $res_user);
      $res_user->refresh_addresses();
      return $res_user;
    }
    
    public function owns_address(EmailValue $email) {
      $this->refresh_addresses();
      foreach($this->addresses as $address_record) {
        if($address_record->field('email') === $email->value()) {
          return true;
        }
      }
      return false;
    }
    
    public function login_link_url(EmailValue $email, string $app_url, CodeGenerator $code_gen) {
      $magic_code = $code_gen->login_code($this, $email);
      $this->login_link_url = "{$app_url}/app/login?email={$email->value()}&code={$magic_code}";
      return $this->login_link_url;
    }
    
    public function send_link(EmailValue $email, Mailer $mailer, CodeGenerator $code_gen, string $app_url) {
      if(!$this->owns_address($email)) {
        throw new Exception('Email does not belong this user.');
      }
      
      $link = $this->login_link_url($email, $app_url, $code_gen);
      $short_link = $code_gen->create_shortened_link($link, $app_url);
      
      $headers = [];
      $subject = 'Your login link';
      $message = "You can login by clicking or visiting this link {$short_link}";
      
      $sent = $mailer->send($email, $subject, $message, $headers);
      if($sent !== true) {
        throw new MailerException("Email send failed. Check your inputs and try again.");
      }
    }
    
    public function login(string $code, SessionProvider $session, DBProvider $db) {
      $current_code = $this->record->field("code");
      $code_lifetime = 15 * 60; //fifteen minutes
      $current_code_expiry = ((int) $this->record->field('code_created_at')) + $code_lifetime;
      
      if(time() > $current_code_expiry) {
        throw new LinkExpiredException("$current_code_expiry");
      }
      
      if($current_code !== $code) {
        throw new LinkErrorException();
      }
      
      $session->set('user_id', $this->id);
      // TODO cleanup this hack
      $db->user_unset_login_code($this);
    }
    
    public function link_address_url_prefix(string $app_url, EmailValue $to_email) {
      $email = (($this->addresses[0])->field("email"));
      return "{$app_url}/app/link_address?email={$email}&to={$to_email->value()}";
    }
    
    public function link_address_url(string $app_url, EmailValue $to_email, CodeGenerator $code_gen) {
      $email = (($this->addresses[0])->field("email"));
      $magic_code = $code_gen->link_code($this, $to_email);
      return "{$app_url}/app/link_address?email={$email}&to={$to_email->value()}&code={$magic_code}";
    }
    
    public function send_link_address(EmailValue $to_email, Mailer $mailer, CodeGenerator $code_gen, string $app_url) {
      if($this->owns_address($to_email)) {
        throw new IdempotencyViolationException("You have already linked this address to your account.");
      }
      
      if(count($this->addresses) < 1) {
        throw new Exception("You are not a registered user.");
      }

      $link = $this->link_address_url($app_url, $to_email, $code_gen);
      $short_link = $code_gen->create_shortened_link($link, $app_url, $code_gen);
      
      $headers = [];
      $subject = 'Link your account to this email address';
      $message = "You can link your account to this email address by clicking or visiting this link {$short_link}";
      
      $sent = $mailer->send($to_email, $subject, $message, $headers);
      if($sent !== true) {
        throw new FaultyMailerException("Email send failed. Check your inputs and try again. ");
      }
      return $sent;
    }
    
    public function link_address(EmailValue $to_email, string $code, DBProvider $db, string $app_url, CodeGenerator $code_gen) {
      $link_requests = $this->record->get_related("link_requests");
      $link_request = null;
      foreach($link_requests as $lr) {
        if(($lr->field("email") === $to_email->value())) {
          $link_request = $lr;
          break;
        }
      }
      
      if(is_null($link_request)) {
        throw new Exception("No request found for this user.");
      }
     
      // check code is correct
      if($link_request->field("code") !== $code) {
        throw new LinkErrorException("There seems to be a problem. Try again with a new link.");
      }
      
      // check code is expired
      if(time() > ($link_request->field("created_at") + 15 * 60)) {
        throw new LinkExpiredException("The code supplied seems to have expired. Try again with a new link.");
      }
      
      if(in_array($to_email->value(), $this->addresses)) {
        return true;
      }
      
      // TODO check if email is already used by another account and merge the accounts
      if(!$db->address_taken($to_email)) { 
        // address unused by anyone, create it
        $res = $db->add_address($to_email, $this);
        if(!$res) {
          throw new Exception("User email could not be added");
        }
        $this->addresses[] = $to_email->value();
        $db->unset_link_code($this, $to_email, $app_url, $code_gen);
        return true;
      }
      
      // add the email to this user's list of addresses
      $res = $db->link_address($to_email, $this);
      if(!$res) {
        throw new Exception("User email could not be linked");
      }
      $this->addresses[] = $to_email->value();
      $db->unset_link_code($this, $to_email, $app_url, $code_gen);
      return true;
    }
    
    public function unlink_address(EmailValue $address, DBProvider $db) {
      if(!$this->owns_address($address)) {
        throw new Exception("Not user's address");
      }
      
      if(count($this->addresses) <= 1) {
        throw new Exception("Cannot remove last address");
      }

      // TODO remove id from db
      $res = $db->unset_address($address);
      if(!$res) {
        throw new Exception("Could not remove address");
      }
      $address_idx = array_search($address->value(), $this->addresses);
      unset($this->addresses[$address_idx]);
      return $this->addresses;
    }
    
    public function linked_addresses() {
      $this->addresses = $this->record->get_related('addresses');
      return $this->addresses;
    }
    
    public function get_username() {
      return (($this->addresses[0])->field('email'));
    }
    
    public function refresh_addresses() {
      $this->addresses = $this->record->get_related('addresses');
    }
    
    public function current_code() {
      return $this->record->field("code");
    }
    
    public function current_code_created_at() {
      return (int) $this->record->field("code_created_at");
    }
    
    public function id() {
      return (int) $this->record->field("id");
    }
    
    public function link_requests() {
      return $this->record->get_related('link_requests');
    }
  }

?>
