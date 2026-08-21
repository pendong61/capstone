USE `Capstone`;

ALTER TABLE `residents`
    ADD COLUMN `photo` VARCHAR(255) DEFAULT NULL AFTER `remarks`;
