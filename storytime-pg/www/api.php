<?php
declare(strict_types=1);
require '/var/www/src/lib.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS'])]);

function out(array $d, int $c = 200): never { http_response_code($c); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }
function body(): array {
    // Свой заголовок + JSON: чужой сайт не сможет отправить такой запрос из браузера (защита от CSRF)
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'fetch') out(['ok' => false, 'error' => 'Недопустимый запрос'], 400);
    return json_decode(file_get_contents('php://input') ?: '', true) ?: [];
}
function post(): void { if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(['ok' => false, 'error' => 'Нужен POST'], 405); }
function admin(): void { session_start(); if (empty($_SESSION['admin'])) out(['ok' => false, 'error' => 'Требуется вход'], 401); }

$a = $_GET['action'] ?? '';
try {
    switch ($a) {
    case 'catalog':
        out(['ok' => true, 'books' => q('SELECT b.book_id, b.title, a.name AS author, c.name AS category, b.price, b.stock
            FROM books b JOIN authors a USING(author_id) LEFT JOIN categories c USING(category_id) ORDER BY b.book_id')->fetchAll()]);

    case 'order':
        post(); $b = body();
        $name = trim((string)($b['name'] ?? '')); $email = trim((string)($b['email'] ?? '')); $items = $b['items'] ?? [];
        if ($name === '' || mb_strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) out(['ok' => false, 'error' => 'Укажите имя и корректный e-mail'], 422);
        if (!is_array($items) || !$items || count($items) > 50) out(['ok' => false, 'error' => 'Корзина пуста'], 422);
        $pdo = pdo(); $pdo->beginTransaction();
        try {
            $oid = (int)q('INSERT INTO orders(name,email,total) VALUES (?,?,0) RETURNING order_id', [$name, $email])->fetchColumn();
            $total = 0; $seen = [];
            foreach ($items as $it) {
                $id = (int)($it['book_id'] ?? 0); $qty = (int)($it['qty'] ?? 0);
                if ($qty < 1 || $qty > 20 || isset($seen[$id])) throw new InvalidArgumentException('Некорректный состав заказа');
                $seen[$id] = 1;
                // атомарное списание: условие stock >= qty исключает перепродажу при одновременных заказах
                $r = q('UPDATE books SET stock = stock - ? WHERE book_id = ? AND stock >= ? RETURNING price, title', [$qty, $id, $qty])->fetch();
                if (!$r) throw new InvalidArgumentException('Этой книги нет в нужном количестве (id ' . $id . ')');
                q('INSERT INTO order_items(order_id,book_id,quantity,price) VALUES (?,?,?,?)', [$oid, $id, $qty, $r['price']]);
                $total += (float)$r['price'] * $qty;       // цена берётся из БД, а не от клиента
            }
            q('UPDATE orders SET total = ? WHERE order_id = ?', [$total, $oid]);
            $pdo->commit();
        } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
        out(['ok' => true, 'order_id' => $oid, 'total' => $total]);

    case 'admin_login':
        post(); $b = body(); session_start();
        $ip = $_SERVER['REMOTE_ADDR'] ?? ''; $email = trim((string)($b['email'] ?? ''));
        if ((int)q("SELECT count(*) FROM login_attempts WHERE ip = ? AND NOT success AND at > now() - interval '15 minutes'", [$ip])->fetchColumn() >= 5)
            out(['ok' => false, 'error' => 'Слишком много попыток. Подождите 15 минут.'], 429);
        $id = q('SELECT admin_id FROM admins WHERE email = ? AND password_hash = crypt(?, password_hash)', [$email, (string)($b['password'] ?? '')])->fetchColumn();
        q('INSERT INTO login_attempts(ip,email,success) VALUES (?,?,?)', [$ip, $email, $id ? 't' : 'f']);
        if (!$id) out(['ok' => false, 'error' => 'Неверный e-mail или пароль'], 401);
        session_regenerate_id(true); $_SESSION['admin'] = (int)$id; out(['ok' => true]);

    case 'admin_logout': post(); session_start(); session_destroy(); out(['ok' => true]);

    case 'admin_orders':
        admin();
        $o = q('SELECT order_id, name, email, total, status, created_at FROM orders ORDER BY order_id DESC LIMIT 200')->fetchAll();
        $it = q('SELECT i.order_id, b.title, i.quantity FROM order_items i JOIN books b USING(book_id)')->fetchAll();
        foreach ($o as &$r) $r['items'] = array_values(array_filter($it, fn($x) => $x['order_id'] == $r['order_id']));
        out(['ok' => true, 'orders' => $o]);

    case 'admin_status':
        admin(); post(); $b = body();
        if (!in_array($b['status'] ?? '', ['new', 'ready', 'done', 'cancelled'], true)) out(['ok' => false, 'error' => 'Неверный статус'], 422);
        q('UPDATE orders SET status = ? WHERE order_id = ?', [$b['status'], (int)$b['order_id']]); out(['ok' => true]);

    case 'admin_stock':
        admin(); post(); $b = body(); $s = (int)($b['stock'] ?? -1);
        if ($s < 0 || $s > 100000) out(['ok' => false, 'error' => 'Неверный остаток'], 422);
        q('UPDATE books SET stock = ? WHERE book_id = ?', [$s, (int)$b['book_id']]); out(['ok' => true]);

    default: out(['ok' => false, 'error' => 'Неизвестное действие'], 400);
    }
} catch (InvalidArgumentException $e) { out(['ok' => false, 'error' => $e->getMessage()], 422); }
  catch (Throwable $e) { error_log('[api] ' . $e->getMessage()); out(['ok' => false, 'error' => 'Сервис временно недоступен'], 500); }
