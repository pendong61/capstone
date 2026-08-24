CREATE TABLE IF NOT EXISTS `announcements` (
  `announcement_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`           VARCHAR(150) NOT NULL,
  `category`        ENUM('Ayuda','Health','Event','Advisory','General') NOT NULL DEFAULT 'General',
  `body`            TEXT NOT NULL,
  `image`           VARCHAR(255) DEFAULT NULL,
  `status`          ENUM('Published','Draft') NOT NULL DEFAULT 'Published',
  `published_at`    DATE NOT NULL,
  `posted_by`       INT UNSIGNED DEFAULT NULL,
  `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`announcement_id`),
  KEY `idx_announcement_status` (`status`),
  KEY `idx_announcement_published` (`published_at`),
  KEY `fk_announcement_user` (`posted_by`),
  CONSTRAINT `fk_announcement_user` FOREIGN KEY (`posted_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
