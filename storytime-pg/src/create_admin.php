<?php
// Использование: docker compose exec web php /var/www/src/create_admin.php email пароль
require __DIR__ . '/lib.php';
[$_, $email, $pass] = $argv + [null, null, null];
if (!$email || !$pass || strlen($pass) < 8) { fwrite(STDERR, "Укажите email и пароль (от 8 символов)\n"); exit(1); }
q("INSERT INTO admins(email,password_hash) VALUES (?, crypt(?, gen_salt('bf',12)))
   ON CONFLICT (email) DO UPDATE SET password_hash = EXCLUDED.password_hash", [$email, $pass]);
echo "Администратор $email сохранён\n";
