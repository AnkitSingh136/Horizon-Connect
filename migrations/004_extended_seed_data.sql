-- 004_extended_seed_data.sql

-- USERS
INSERT INTO users (username, email, password, bio) VALUES
('alice', 'alice@example.com', '$2y$10$hash1', 'Hi, I am Alice.'),
('bob', 'bob@example.com', '$2y$10$hash2', 'Hi, I am Bob.'),
('charlie', 'charlie@example.com', '$2y$10$hash3', 'Hi, I am Charlie.'),
('dave', 'dave@example.com', '$2y$10$hash4', 'Hi, I am Dave.');

-- CATEGORIES
INSERT INTO categories (name, slug) VALUES
('Web Development','web-development'),
('PHP','php'),
('Databases','databases'),
('JavaScript','javascript');

-- TAGS
INSERT INTO tags (name, slug) VALUES
('php','php'),
('mysql','mysql'),
('javascript','javascript'),
('html','html'),
('css','css'),
('authentication','authentication');

-- QUESTIONS
INSERT INTO questions (user_id, title, slug, content, category_id) VALUES
(1, 'How to connect to MySQL with PDO in PHP?', 'pdo-connection', 'I want a safe way to connect to MySQL using PDO...', 2),
(2, 'Best practices for user authentication in PHP?', 'php-auth-best-practices', 'How to securely handle login, password, sessions?', 2),
(3, 'How to prevent SQL injection in PHP?', 'prevent-sql-injection', 'Tips and techniques for safe queries in PHP?', 2),
(4, 'JavaScript async/await vs promises', 'js-async-await', 'When should I use async/await instead of promises?', 4);

-- QUESTION_TAGS
INSERT INTO question_tags (question_id, tag_id) VALUES
(1,1),(1,2),
(2,1),(2,6),
(3,1),(3,2),
(4,3);

-- ANSWERS
INSERT INTO answers (question_id, user_id, content, is_accepted) VALUES
(1,2,'You can use PDO with try/catch and prepared statements.',1),
(1,3,'Make sure to handle exceptions properly.',0),
(2,1,'Use password_hash() and sessions, validate inputs.',1),
(3,2,'Always use prepared statements or ORM to prevent SQL injection.',1),
(4,1,'async/await is cleaner, promises are fine too.',0);

-- VOTES (1 = upvote, -1 = downvote)
INSERT INTO votes (user_id, target_type, target_id, vote) VALUES
(1,'question',1,1),
(2,'question',1,1),
(3,'question',2,1),
(1,'answer',1,1),
(3,'answer',2,1),
(4,'answer',3,1);

-- COMMENTS
INSERT INTO comments (user_id, target_type, target_id, content) VALUES
(2,'question',1,'Great question!'),
(3,'answer',1,'I agree with this answer.'),
(1,'question',4,'Interesting, thanks for sharing.');

