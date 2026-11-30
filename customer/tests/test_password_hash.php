<?php
declare(strict_types=1);
$hash=password_hash('ExamplePass123!',PASSWORD_DEFAULT);
return ['Password hashing',password_verify('ExamplePass123!',$hash),'password_hash/password_verify work.'];
