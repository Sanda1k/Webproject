USE gastro_chef;

-- Сначала получите хеш командой: php -d display_startup_errors=0 tools/hash-password.php
-- Вставьте хеш целиком вместо ВСТАВЬТЕ_ХЕШ. Кавычки оставьте.
INSERT INTO users (login, name, password_hash)
VALUES ('student08', 'Азат Газизуллин', 'ВСТАВЬТЕ_ХЕШ');