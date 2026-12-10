CREATE EXTENSION IF NOT EXISTS pgcrypto;

CREATE TABLE categories (category_id SERIAL PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE);
CREATE TABLE authors    (author_id   SERIAL PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE);
CREATE TABLE books (
  book_id     SERIAL PRIMARY KEY,
  title       VARCHAR(200) NOT NULL,
  author_id   INT NOT NULL REFERENCES authors(author_id),
  category_id INT REFERENCES categories(category_id),
  isbn        VARCHAR(20) UNIQUE,
  price       NUMERIC(10,2) NOT NULL CHECK (price >= 0),
  stock       INT NOT NULL DEFAULT 0 CHECK (stock >= 0)   -- остаток не уйдёт в минус даже при гонке заказов
);
CREATE INDEX books_author_idx ON books(author_id);

CREATE TABLE orders (
  order_id   SERIAL PRIMARY KEY,
  name       VARCHAR(100) NOT NULL,
  email      VARCHAR(100) NOT NULL,
  total      NUMERIC(10,2) NOT NULL,
  status     VARCHAR(20) NOT NULL DEFAULT 'new' CHECK (status IN ('new','ready','done','cancelled')),
  created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE TABLE order_items (
  item_id  SERIAL PRIMARY KEY,
  order_id INT NOT NULL REFERENCES orders(order_id) ON DELETE CASCADE,
  book_id  INT NOT NULL REFERENCES books(book_id),
  quantity INT NOT NULL CHECK (quantity > 0),
  price    NUMERIC(10,2) NOT NULL
);

-- Администраторы магазина. Пароли хранятся как bcrypt (crypt + gen_salt('bf')), не md5.
CREATE TABLE admins (admin_id SERIAL PRIMARY KEY, email VARCHAR(100) UNIQUE NOT NULL, password_hash TEXT NOT NULL);
CREATE TABLE login_attempts (
  attempt_id SERIAL PRIMARY KEY, ip VARCHAR(45) NOT NULL, email VARCHAR(100) NOT NULL,
  success BOOLEAN NOT NULL, at TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX login_attempts_idx ON login_attempts(ip, at);
