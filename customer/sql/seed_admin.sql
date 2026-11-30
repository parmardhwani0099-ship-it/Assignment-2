USE customer;
-- Generate the hash with: php -r "echo password_hash('YourPassword', PASSWORD_DEFAULT), PHP_EOL;"
-- Replace the hash below before running this statement.
INSERT INTO users(email,password_hash,role) VALUES('admin@example.com','REPLACE_WITH_PASSWORD_HASH','admin');
