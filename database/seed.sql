USE `Capstone`;

SET FOREIGN_KEY_CHECKS = 0;

DELETE FROM `relationships`;
DELETE FROM `residents`;
DELETE FROM `households`;

ALTER TABLE `relationships` AUTO_INCREMENT = 1;
ALTER TABLE `residents` AUTO_INCREMENT = 1;
ALTER TABLE `households` AUTO_INCREMENT = 1;

SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO `households`
(`household_id`,`household_number`,`family_name`,`purok_id`,`provincial_address`,`ethnicity`,`religion`,`monthly_income`,`length_of_stay`,`contact_number`,`house_ownership`,`water_source`,`toilet_facility`,`date_registered`,`created_by`) VALUES
(1,'HH-2026-0001','Mampen',1,'Blk 1 Lot 4, Purok Titayan, Barangay Datu Usman Mampen, Cotabato City','Maguindanaon','Islam',12000.00,'45 Years','09171112221','Owned','Deep Well','Water Sealed','2026-01-10',1),
(2,'HH-2026-0002','Mampen',1,'Blk 2 Lot 9, Purok Titayan, Barangay Datu Usman Mampen, Cotabato City','Maguindanaon','Islam',38500.00,'28 Years','09171112222','Owned','Level III','Water Sealed','2026-01-10',1),
(3,'HH-2026-0003','Guiama',2,'Blk 5 Lot 2, Purok Masagana, Barangay Datu Usman Mampen, Cotabato City','Maguindanaon','Islam',18000.00,'22 Years','09171112223','Owned','Level III','Water Sealed','2026-01-12',1),
(4,'HH-2026-0004','Sultan',3,'Blk 3 Lot 7, Purok Maharlika, Barangay Datu Usman Mampen, Cotabato City','Iranun','Islam',26000.00,'40 Years','09171112224','Owned','Level III','Water Sealed','2026-01-12',1),
(5,'HH-2026-0005','Mampen',4,'Blk 9 Lot 1, Purok Bagong Pag-asa, Barangay Datu Usman Mampen, Cotabato City','Maguindanaon','Islam',52000.00,'2 Years','09171112225','Rented','Level III','Water Sealed','2026-02-02',2),
(6,'HH-2026-0006','Kadil',2,'Blk 6 Lot 3, Purok Masagana, Barangay Datu Usman Mampen, Cotabato City','Maranao','Islam',15000.00,'19 Years','09171112226','Owned','Deep Well','Water Sealed','2026-02-05',2);

INSERT INTO `residents`
(`resident_id`,`household_id`,`first_name`,`middle_name`,`last_name`,`suffix`,`relation_to_head`,`sex`,`birthdate`,`birthplace`,`civil_status`,`educational_attainment`,`school_name`,`occupation`,`employment_status`,`youth_classification`,`monthly_income`,`contact_number`,`religion`,`ethnicity`,`is_voter`,`is_pwd`,`is_solo_parent`,`is_fourps`,`status`,`date_registered`,`created_by`) VALUES
(1,1,'Datu Usman','Bantuas','Mampen',NULL,'Head','Male','1948-03-12','Cotabato City','Married','4th Year',NULL,'Retired Barangay Official','Retired','None',6000.00,'09171112221','Islam','Maguindanaon',1,0,0,0,'Active','2026-01-10',1),
(2,1,'Bai Sittie','Abas','Mampen',NULL,'Husband/Wife','Female','1952-07-04','Sultan Kudarat','Married','Grade 6',NULL,'Housekeeper','Unemployed','None',0.00,NULL,'Islam','Maguindanaon',1,0,0,1,'Active','2026-01-10',1),
(3,1,'Jamal','Abas','Mampen',NULL,'Son/Daughter','Male','1978-11-20','Cotabato City','Single','4th Year',NULL,'Farmer','Employed','None',9000.00,'09171112231','Islam','Maguindanaon',1,0,0,0,'Active','2026-01-10',1),
(4,2,'Abdullah','Abas','Mampen',NULL,'Head','Male','1972-05-15','Cotabato City','Married','4th Year',NULL,'Public School Teacher','Employed','None',28000.00,'09171112222','Islam','Maguindanaon',1,0,0,0,'Active','2026-01-10',1),
(5,2,'Farida','Sultan','Mampen',NULL,'Husband/Wife','Female','1975-09-02','Cotabato City','Married','4th Year',NULL,'Registered Nurse','Employed','None',24000.00,'09171112242','Islam','Iranun',1,0,0,0,'Active','2026-01-10',1),
(6,2,'Sittie Aisha','Sultan','Mampen',NULL,'Son/Daughter','Female','2006-06-18','Cotabato City','Single','3rd Year','Cotabato State University',NULL,'Studying','ISY',0.00,'09171112243','Islam','Maguindanaon',1,0,0,0,'Active','2026-01-10',1),
(7,2,'Nashiba','Sultan','Mampen',NULL,'Son/Daughter','Female','2010-08-30','Cotabato City','Single','Grade 10','Datu Usman Mampen National High School',NULL,'Studying','ISY',0.00,NULL,'Islam','Maguindanaon',0,0,0,0,'Active','2026-01-10',1),
(8,2,'Omar','Sultan','Mampen',NULL,'Son/Daughter','Male','2014-02-09','Cotabato City','Single','Grade 6','Datu Usman Mampen Elementary School',NULL,'Studying','None',0.00,NULL,'Islam','Maguindanaon',0,0,0,0,'Active','2026-01-10',1),
(9,3,'Ismael','Sarip','Guiama',NULL,'Head','Male','1973-04-11','Datu Odin Sinsuat','Married','Grade 10',NULL,'Tricycle Driver','Employed','None',11000.00,'09171112223','Islam','Maguindanaon',1,0,0,0,'Active','2026-01-12',1),
(10,3,'Norhata','Abas','Guiama',NULL,'Husband/Wife','Female','1975-12-01','Cotabato City','Married','2nd Year',NULL,'Sari-Sari Store Owner','Employed','None',7000.00,'09171112253','Islam','Maguindanaon',1,0,0,1,'Active','2026-01-12',1),
(11,3,'Rania','Mampen','Guiama',NULL,'Son/Daughter','Female','2005-10-14','Cotabato City','Single','2nd Year',NULL,'Sales Clerk','Employed','WY',9500.00,'09171112254','Islam','Maguindanaon',1,0,0,0,'Active','2026-01-12',1),
(12,3,'Faisal','Mampen','Guiama',NULL,'Son/Daughter','Male','2009-03-22','Cotabato City','Single','Grade 11','Datu Usman Mampen National High School',NULL,'Studying','ISY',0.00,NULL,'Islam','Maguindanaon',0,0,0,0,'Active','2026-01-12',1),
(13,4,'Hadji Ali','Macabangkit','Sultan',NULL,'Head','Male','1948-01-30','Parang, Maguindanaon','Married','4th Year',NULL,'Retired Government Employee','Retired','None',14000.00,'09171112224','Islam','Iranun',1,1,0,0,'Active','2026-01-12',1),
(14,4,'Bai Norma','Ampatuan','Sultan',NULL,'Husband/Wife','Female','1950-05-25','Parang, Maguindanaon','Married','Grade 4',NULL,'Housekeeper','Unemployed','None',0.00,NULL,'Islam','Iranun',1,0,0,0,'Active','2026-01-12',1),
(15,4,'Nasser','Ampatuan','Sultan',NULL,'Son/Daughter','Male','1980-07-19','Cotabato City','Single','4th Year',NULL,'Businessman','Employed','None',35000.00,'09171112264','Islam','Iranun',1,0,0,0,'Active','2026-01-12',1),
(16,5,'Ahmad','Sultan','Mampen',NULL,'Head','Male','2000-01-25','Cotabato City','Married','4th Year',NULL,'Software Developer','Employed','None',45000.00,'09171112225','Islam','Maguindanaon',1,0,0,0,'Active','2026-02-02',2),
(17,5,'Jehan','Kadil','Mampen',NULL,'Husband/Wife','Female','2001-11-05','Cotabato City','Married','4th Year',NULL,'Private School Teacher','Employed','None',18000.00,'09171112275','Islam','Maranao',1,0,0,0,'Active','2026-02-02',2),
(18,5,'Yusuf','Kadil','Mampen',NULL,'Son/Daughter','Male','2024-09-12','Cotabato City','Single','None',NULL,NULL,'Unemployed','None',0.00,NULL,'Islam','Maguindanaon',0,0,0,0,'Active','2026-02-02',2),
(19,6,'Abdulrahman','Macarambon','Kadil',NULL,'Head','Male','1974-02-14','Marawi City','Married','Grade 8',NULL,'Fisherman','Employed','None',10000.00,'09171112226','Islam','Maranao',1,0,0,1,'Active','2026-02-05',2),
(20,6,'Halima','Dimaporo','Kadil',NULL,'Husband/Wife','Female','1978-06-06','Marawi City','Married','Grade 10',NULL,'Housekeeper','Unemployed','None',0.00,NULL,'Islam','Maranao',1,0,0,1,'Active','2026-02-05',2);

INSERT INTO `relationships` (`person_id`,`relative_id`,`relationship_type`,`is_derived`,`notes`,`created_by`) VALUES
(1,2,'Spouse',0,'Married 1970',1),
(4,5,'Spouse',0,'Married 1998',1),
(9,10,'Spouse',0,'Married 2003',1),
(13,14,'Spouse',0,'Married 1972',1),
(16,17,'Spouse',0,'Married 2023',2),
(19,20,'Spouse',0,'Married 1999',2),
(1,4,'Parent',0,NULL,1),
(2,4,'Parent',0,NULL,1),
(1,10,'Parent',0,NULL,1),
(2,10,'Parent',0,NULL,1),
(1,3,'Parent',0,NULL,1),
(2,3,'Parent',0,NULL,1),
(4,16,'Parent',0,NULL,1),
(5,16,'Parent',0,NULL,1),
(4,6,'Parent',0,NULL,1),
(5,6,'Parent',0,NULL,1),
(4,7,'Parent',0,NULL,1),
(5,7,'Parent',0,NULL,1),
(4,8,'Parent',0,NULL,1),
(5,8,'Parent',0,NULL,1),
(9,11,'Parent',0,NULL,1),
(10,11,'Parent',0,NULL,1),
(9,12,'Parent',0,NULL,1),
(10,12,'Parent',0,NULL,1),
(13,5,'Parent',0,NULL,1),
(14,5,'Parent',0,NULL,1),
(13,15,'Parent',0,NULL,1),
(14,15,'Parent',0,NULL,1),
(16,18,'Parent',0,NULL,2),
(17,18,'Parent',0,NULL,2),
(19,17,'Parent',0,NULL,2),
(20,17,'Parent',0,NULL,2);

INSERT INTO `audit_logs` (`user_id`,`username`,`module`,`action`,`description`,`ip_address`) VALUES
(1,'admin','System','Seed','Sample demographic dataset loaded for testing','127.0.0.1');
