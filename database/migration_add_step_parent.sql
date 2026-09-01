ALTER TABLE `relationships`
    MODIFY COLUMN `relationship_type` ENUM('Parent','Step-Parent','Spouse','Sibling') NOT NULL;
