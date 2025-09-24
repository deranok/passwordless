Passwordless user accounts and sessions
===
We rely on email magic keys for session management system.

## Account Creation
There is no special mechanism necessary to create an account. The login flow is sufficient to create a new account. 

## Login Flow
To login, the user supplies his email address to the server and a magic link is sent to the address. 

## Drawbacks

1. It is unusual for users.
2. It relies on emails, which can be sometimes unreliable.

## Installation and setup

1. Get a copy the source code from (github)[https://github.com/deranok/passwordless].
2. Set up your database. The app was written with MariaDB in mind, but should work with MySQL just fine. Run `php -f migrations.php` in the project root file to apply the database migrations.
3. By default, the app uses the `NullMailer` class, which does not actually send any emails. you will have to read the db for the login links manually. You can change it to the `IOMailer` class in the `config.php` file which will use your system default email settings. Be sure to configure your system to send mails using the `mail` function in php, which requires that there should be a sendmail compatible binary on your system path. (See the php documentation)[https://www.php.net/manual/en/mail.requirements.php] for more info.
2. Copy the `config.example.php` to `config.php` and customise the variables to your system configuration.
4. Visit your configured `$app_url` in your browser.
5. Enjoy. :-).

## Screenshot
![Screenshot](screenshot1.png)
![Screenshot](screenshot2.png)
