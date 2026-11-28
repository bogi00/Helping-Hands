-- Helping Hands: run once on the existing team05 database after a full backup.
-- Keeps valid user content and removes records that cannot be displayed correctly.
USE `team05`;

DELETE r FROM reports r LEFT JOIN posts p ON p.id = r.postid WHERE p.id IS NULL;
DELETE c FROM comments c LEFT JOIN posts p ON p.id = c.postid WHERE p.id IS NULL;
DELETE c FROM comments c LEFT JOIN users u ON u.id = c.userid WHERE u.id IS NULL;
DELETE r FROM reports r LEFT JOIN users u ON u.id = r.userid WHERE u.id IS NULL;
DELETE p FROM posts p LEFT JOIN users u ON u.id = p.userid WHERE u.id IS NULL;
DELETE FROM posts WHERE title = '' OR location = '' OR text = '';
UPDATE posts SET category = 5 WHERE category NOT BETWEEN 1 AND 5;
UPDATE posts SET reports = (SELECT COUNT(*) FROM reports WHERE reports.postid = posts.id);

ALTER TABLE users CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_hungarian_ci;
ALTER TABLE posts CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_hungarian_ci;
ALTER TABLE comments CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_hungarian_ci;
ALTER TABLE reports CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_hungarian_ci;
ALTER TABLE admins CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_hungarian_ci;
ALTER TABLE messages CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_hungarian_ci;
ALTER TABLE passreset CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_hungarian_ci;

ALTER TABLE users ADD UNIQUE KEY uq_users_username (felhasznalonev), ADD UNIQUE KEY uq_users_email (email);
ALTER TABLE admins ADD UNIQUE KEY uq_admin_name (adminName);
ALTER TABLE posts ADD KEY idx_posts_user (userid), ADD KEY idx_posts_status_category_date (status, category, uploadDate);
ALTER TABLE comments ADD KEY idx_comments_post (postid), ADD KEY idx_comments_user (userid);
ALTER TABLE reports ADD UNIQUE KEY uq_reports_user_post (userid, postid), ADD KEY idx_reports_post (postid);
ALTER TABLE passreset ADD UNIQUE KEY uq_passreset_email (email);

ALTER TABLE posts ADD CONSTRAINT fk_posts_user FOREIGN KEY (userid) REFERENCES users (id) ON DELETE CASCADE;
ALTER TABLE comments ADD CONSTRAINT fk_comments_post FOREIGN KEY (postid) REFERENCES posts (id) ON DELETE CASCADE,
  ADD CONSTRAINT fk_comments_user FOREIGN KEY (userid) REFERENCES users (id) ON DELETE CASCADE;
ALTER TABLE reports ADD CONSTRAINT fk_reports_post FOREIGN KEY (postid) REFERENCES posts (id) ON DELETE CASCADE,
  ADD CONSTRAINT fk_reports_user FOREIGN KEY (userid) REFERENCES users (id) ON DELETE CASCADE;
