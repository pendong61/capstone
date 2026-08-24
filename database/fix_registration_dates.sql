UPDATE `residents`
SET `date_registered` = GREATEST(DATE_SUB(CURDATE(), INTERVAL (`resident_id` % 11) MONTH), `birthdate`);
