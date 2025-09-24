<?php declare(strict_types=1);
use PHPUnit\Framework\TestCase;

final class SqliteDBProviderTest extends TestCase {
  public string $create_table_query;
  protected function setUp(): void {
    $this->create_table_query = "
      CREATE TABLE users(
        id INTEGER PRIMARY KEY AUTOINCREMENT, 
        code TEXT,
        code_created_at INTEGER);
      CREATE TABLE addresses (
        fk_users INTEGER REFERENCES users(id),
        email TEXT NOT NULL UNIQUE);
      CREATE TABLE link_requests(
        fk_users INTEGER, 
        email TEXT NOT NULL, 
        code TEXT NOT NULL, 
        created_at INT,
        FOREIGN KEY (fk_users) REFERENCES users(id));
    ";
  }
  
  public function testAddUser(): void {
    $db_file = new PDO('sqlite::memory:');
    $db_file->exec($this->create_table_query);
    $db = new PdoDBProvider($db_file);
    $email = new EmailValue('user1@test.com');
    $add_user_query = "INSERT INTO users DEFAULT VALUES RETURNING id";
    $stmt = $db_file->prepare($add_user_query);
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $res = new DBRecord("users", $row, $db);
    $this->markTestSkipped("TODO: complete this test");
    var_dump($res->field("id"));
  }
  
  public function testUserByEmail(): void {
    $db_file = new PDO('sqlite::memory:');
    $db_file->exec($this->create_table_query);
    $db = new PdoDBProvider($db_file);
    $email = new EmailValue('user1@test.com');
    
    $db_file->exec("INSERT INTO users DEFAULT VALUES;");
    $db_file->exec("INSERT INTO addresses(fk_users, email) VALUES (1, 'user1@test.com');");
    $this->assertSame(($db->user_by_email($email))->id(), 1);
    
    $db_file->exec("DELETE FROM users;");
    $db_file->exec("DELETE FROM addresses;");
    $this->expectException(Exception::class);
    $db->user_by_email($email);
  }
  
  public function testGetRelated(): void {
    $db_file = new PDO('sqlite::memory:');
    $db_file->exec($this->create_table_query);
    $db = new PdoDBProvider($db_file);
    
    $user_1 = new DBRecord("users", ['id' => 1,], $db);
    $this->assertSame(count($db->get_related("addresses", $user_1)), 0);
    
    $db_file->exec("INSERT INTO users DEFAULT VALUES;");
    $db_file->exec("INSERT INTO addresses(fk_users, email) VALUES (1, 'user1@test.com')");
    $db_file->exec("INSERT INTO addresses(fk_users, email) VALUES (1, 'user2@test.com')");
    $this->assertSame(count($db->get_related("addresses", $user_1)), 2);
  }
  
  public function testUserById() {
    $db_file = new PDO('sqlite::memory:');
    $db_file->exec($this->create_table_query);
    $db = new PdoDBProvider($db_file);
    
    $db_file->exec("INSERT INTO users DEFAULT VALUES;");
    $db_file->exec("INSERT INTO addresses(fk_users, email) VALUES (1, 'user1@test.com')");
    $this->assertSame(($db->user_by_id(1))->id , 1);
    
    $db_file->exec("DELETE FROM users;");
    $db_file->exec("DELETE FROM addresses;");
    $this->expectException(Exception::class);
    $db->user_by_id(1);
  }
  
  public function testAddAddress() {
    $db_file = new PDO('sqlite::memory:');
    $db_file->exec($this->create_table_query);
    $db = new PdoDBProvider($db_file);
    
    $db_file->exec("INSERT INTO users DEFAULT VALUES;");
    $db_file->exec("INSERT INTO addresses(fk_users, email) VALUES (1, 'user1@test.com')");
    
    $user = $db->user_by_id(1);
    $email = new EmailValue('user2@test.com');
    $this->assertSame($db->add_address($email, $user), true);
  }
  
  public function testLinkAddress() {
    $db_file = new PDO('sqlite::memory:');
    $db_file->exec($this->create_table_query);
    $db = new PdoDBProvider($db_file);
    
    $db_file->exec("INSERT INTO users DEFAULT VALUES;");
    $db_file->exec("INSERT INTO addresses(fk_users, email) VALUES (1, 'user1@test.com')");
    
    $user = $db->user_by_id(1);
    $email = new EmailValue('user2@test.com');
    $this->assertSame($db->link_address($email, $user), true);
  }
  
  public function testAddressTaken() {
    $db_file = new PDO('sqlite::memory:');
    $db_file->exec($this->create_table_query);
    $db = new PdoDBProvider($db_file);
    
    $this->assertSame($db->address_taken(new EmailValue('user1@test.com')), false);
    
    $db_file->exec("INSERT INTO users DEFAULT VALUES;");
    $db_file->exec("INSERT INTO addresses(fk_users, email) VALUES (1, 'user1@test.com')");
    $this->assertSame($db->address_taken(new EmailValue('user1@test.com')), true);
  }
  
  public function testUnsetAddress() {
    $db_file = new PDO('sqlite::memory:');
    $db_file->exec($this->create_table_query);
    $db = new PdoDBProvider($db_file);
    
    $db_file->exec("INSERT INTO users DEFAULT VALUES;");
    $db_file->exec("INSERT INTO addresses(fk_users, email) VALUES (1, 'user1@test.com')");
    
    $this->assertSame($db->unset_address(new EmailValue("user1@test.com")), true);
  }
}

?>
