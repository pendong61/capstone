CREATE DATABASE IF NOT EXISTS `Capstone` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `Capstone`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `announcements`;
DROP TABLE IF EXISTS `audit_logs`;
DROP TABLE IF EXISTS `relationships`;
DROP TABLE IF EXISTS `residents`;
DROP TABLE IF EXISTS `households`;
DROP TABLE IF EXISTS `puroks`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `system_settings`;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `users` (
  `user_id`        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`       VARCHAR(50) NOT NULL,
  `password_hash`  VARCHAR(255) NOT NULL,
  `full_name`      VARCHAR(120) NOT NULL,
  `position`       VARCHAR(80) DEFAULT NULL,
  `contact_number` VARCHAR(20) DEFAULT NULL,
  `role`           ENUM('Admin','Encoder') NOT NULL DEFAULT 'Encoder',
  `status`         ENUM('Active','Disabled') NOT NULL DEFAULT 'Active',
  `last_login`     DATETIME DEFAULT NULL,
  `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `puroks` (
  `purok_id`    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `purok_name`  VARCHAR(80) NOT NULL,
  `sitio`       VARCHAR(80) DEFAULT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`purok_id`),
  UNIQUE KEY `uq_purok_name` (`purok_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `households` (
  `household_id`       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `household_number`   VARCHAR(30) NOT NULL,
  `family_name`        VARCHAR(80) NOT NULL,
  `purok_id`           INT UNSIGNED DEFAULT NULL,
  `provincial_address` VARCHAR(180) DEFAULT NULL,
  `ethnicity`          VARCHAR(60) DEFAULT NULL,
  `religion`           VARCHAR(60) DEFAULT NULL,
  `monthly_income`     DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `length_of_stay`     VARCHAR(40) DEFAULT NULL,
  `contact_number`     VARCHAR(20) DEFAULT NULL,
  `house_ownership`    ENUM('Owned','Rented','Shared','Caretaker') NOT NULL DEFAULT 'Owned',
  `water_source`       VARCHAR(60) DEFAULT NULL,
  `toilet_facility`    VARCHAR(60) DEFAULT NULL,
  `remarks`            VARCHAR(255) DEFAULT NULL,
  `date_registered`    DATE NOT NULL,
  `created_by`         INT UNSIGNED DEFAULT NULL,
  `created_at`         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`household_id`),
  UNIQUE KEY `uq_household_number` (`household_number`),
  KEY `fk_household_purok` (`purok_id`),
  KEY `fk_household_user` (`created_by`),
  CONSTRAINT `fk_household_purok` FOREIGN KEY (`purok_id`) REFERENCES `puroks` (`purok_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_household_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `residents` (
  `resident_id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `household_id`           INT UNSIGNED DEFAULT NULL,
  `first_name`             VARCHAR(60) NOT NULL,
  `middle_name`            VARCHAR(60) DEFAULT NULL,
  `last_name`              VARCHAR(60) NOT NULL,
  `suffix`                 VARCHAR(15) DEFAULT NULL,
  `relation_to_head`       ENUM('Head','Husband/Wife','Father/Mother','Uncle/Auntie','Son/Daughter','Other') NOT NULL DEFAULT 'Other',
  `relation_other_detail`  VARCHAR(60) DEFAULT NULL,
  `sex`                    ENUM('Male','Female') NOT NULL,
  `birthdate`              DATE NOT NULL,
  `birthplace`             VARCHAR(120) DEFAULT NULL,
  `civil_status`           ENUM('Single','Married','Widow/er','Separated') NOT NULL DEFAULT 'Single',
  `educational_attainment` VARCHAR(40) NOT NULL DEFAULT 'None',
  `school_name`            VARCHAR(120) DEFAULT NULL,
  `occupation`             VARCHAR(120) DEFAULT NULL,
  `employment_status`      ENUM('Studying','Employed','Unemployed','Retired') NOT NULL DEFAULT 'Unemployed',
  `youth_classification`   ENUM('None','ISY','WS','WY','OSY') NOT NULL DEFAULT 'None',
  `monthly_income`         DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `contact_number`         VARCHAR(20) DEFAULT NULL,
  `religion`               VARCHAR(60) DEFAULT NULL,
  `ethnicity`              VARCHAR(60) DEFAULT NULL,
  `is_voter`               TINYINT(1) NOT NULL DEFAULT 0,
  `is_pwd`                 TINYINT(1) NOT NULL DEFAULT 0,
  `is_solo_parent`         TINYINT(1) NOT NULL DEFAULT 0,
  `is_fourps`              TINYINT(1) NOT NULL DEFAULT 0,
  `status`                 ENUM('Active','Deceased','Transferred') NOT NULL DEFAULT 'Active',
  `date_registered`        DATE NOT NULL,
  `remarks`                VARCHAR(255) DEFAULT NULL,
  `photo`                  VARCHAR(255) DEFAULT NULL,
  `created_by`             INT UNSIGNED DEFAULT NULL,
  `created_at`             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`resident_id`),
  UNIQUE KEY `uq_resident_identity` (`first_name`,`middle_name`,`last_name`,`birthdate`),
  KEY `idx_resident_lastname` (`last_name`),
  KEY `idx_resident_household` (`household_id`),
  KEY `idx_resident_status` (`status`),
  KEY `fk_resident_user` (`created_by`),
  CONSTRAINT `fk_resident_household` FOREIGN KEY (`household_id`) REFERENCES `households` (`household_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_resident_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `relationships` (
  `relationship_id`   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `person_id`         INT UNSIGNED NOT NULL,
  `relative_id`       INT UNSIGNED NOT NULL,
  `relationship_type` ENUM('Parent','Step-Parent','Spouse','Sibling') NOT NULL,
  `is_derived`        TINYINT(1) NOT NULL DEFAULT 0,
  `notes`             VARCHAR(180) DEFAULT NULL,
  `created_by`        INT UNSIGNED DEFAULT NULL,
  `created_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`relationship_id`),
  UNIQUE KEY `uq_relationship` (`person_id`,`relative_id`,`relationship_type`),
  KEY `idx_rel_relative` (`relative_id`),
  KEY `fk_rel_user` (`created_by`),
  CONSTRAINT `fk_rel_person` FOREIGN KEY (`person_id`) REFERENCES `residents` (`resident_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_rel_relative` FOREIGN KEY (`relative_id`) REFERENCES `residents` (`resident_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_rel_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `audit_logs` (
  `log_id`      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED DEFAULT NULL,
  `username`    VARCHAR(50) DEFAULT NULL,
  `module`      VARCHAR(40) NOT NULL,
  `action`      VARCHAR(40) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `ip_address`  VARCHAR(45) DEFAULT NULL,
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`log_id`),
  KEY `idx_log_user` (`user_id`),
  KEY `idx_log_created` (`created_at`),
  CONSTRAINT `fk_log_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `announcements` (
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

CREATE TABLE `system_settings` (
  `setting_key`   VARCHAR(50) NOT NULL,
  `setting_value` VARCHAR(255) NOT NULL,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `system_settings` (`setting_key`,`setting_value`) VALUES
('barangay_name','Barangay Guiday T. Biruar'),
('city_name','Municipality of Parang'),
('province_name','Maguindanao del Norte'),
('region_name','Republic of the Philippines'),
('barangay_captain','Hon. Barangay Captain'),
('system_title','Barangay Demographic Profiling System');

INSERT INTO `users` (`username`,`password_hash`,`full_name`,`position`,`contact_number`,`role`,`status`) VALUES
('admin','$2y$12$.xOTsHxkdfkUBBxPWHDAyuf03c3Rdq2CFelhPkJTN/ZVpytfBfG92','System Administrator','Barangay Secretary','09171234567','Admin','Active'),
('encoder','$2y$12$U2orDC/DsewN.m8P480yrOHgFjitDd2bBTH8LUE.7jiaOG.8vPJmK','Barangay Encoder','Barangay Staff','09181234567','Encoder','Active');

INSERT INTO `puroks` (`purok_name`,`sitio`,`description`) VALUES
('Purok Malingaw','Sitio Malingaw','Upland farming area of the barangay'),
('Purok Muslim','Sitio Muslim','Residential zone near the masjid'),
('Purok Talipasan','Sitio Talipasan','Coastal and fishing households'),
('Purok Maputi','Sitio Maputi','Along the provincial road'),
('Purok Marigalupa','Sitio Marigalupa','Coconut and corn farming area'),
('Purok Titayan','Sitio Titayan','Riverside area reached by the footbridge'),
('Purok Lubosta','Sitio Lubosta','Newly opened residential area');
