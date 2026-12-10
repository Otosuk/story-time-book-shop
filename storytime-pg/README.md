# Story Time — магазин на PHP + PostgreSQL

Всё хранится у вас: код в этой папке, данные БД в Docker-томе `pgdata` на вашем компьютере.

## Запуск (нужен Docker Desktop)
1. `cp .env.example .env` и впишите свой `DB_PASSWORD`.
2. `docker compose up -d --build` — при первом запуске база создаётся и наполняется 48 книгами.
3. Создайте администратора:
   `docker compose exec web php /var/www/src/create_admin.php you@mail.ru ВашПароль123`
4. Магазин: http://localhost:8080  Админка: http://localhost:8080/admin.html

## Резервная копия и перенос
- Копия БД: `docker compose exec db pg_dump -U storytime store_db > backup.sql`
- Восстановление: `docker compose exec -T db psql -U storytime store_db < backup.sql`
- Сайт можно перенести на любой VPS с Docker: скопируйте папку и выполните те же команды.

## Для публикации в интернет
- Поставьте перед сайтом HTTPS (Caddy или nginx с Let's Encrypt) и не открывайте порт 5432 наружу (в compose он и не проброшен).
- Схема и данные применяются только при первом создании тома. Чтобы пересоздать БД с нуля: `docker compose down -v`.
