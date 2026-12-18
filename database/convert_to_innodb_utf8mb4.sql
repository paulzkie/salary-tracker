-- database/convert_to_innodb_utf8mb4.sql
--
-- Usage:
-- 1) BACKUP your database first.
-- 2) This script targets the database named `salary_tracker`.
--    For example run:
--      mysql -u root -p salary_tracker < database/convert_to_innodb_utf8mb4.sql
--
-- What it does:
-- - Loops every table in the current database
-- - Alters table engine to InnoDB
-- - Converts table to CHARACTER SET utf8mb4 and COLLATE utf8mb4_unicode_ci
--
-- WARNING: This will modify table storage engine and character set.

DELIMITER $$
CREATE PROCEDURE convert_all_tables_to_innodb_utf8mb4()
BEGIN
  DECLARE done INT DEFAULT FALSE;
  DECLARE tname VARCHAR(255);
  DECLARE cur CURSOR FOR
    SELECT TABLE_NAME
    FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = 'salary_tracker';
  DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE;

  OPEN cur;
  read_loop: LOOP
    FETCH cur INTO tname;
    IF done THEN
      LEAVE read_loop;
    END IF;

    SET @sql = CONCAT('ALTER TABLE `', tname, '` ENGINE=InnoDB');
    PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

    SET @sql = CONCAT('ALTER TABLE `', tname, '` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

  END LOOP;
  CLOSE cur;
END$$
DELIMITER ;

-- Execute the procedure
CALL convert_all_tables_to_innodb_utf8mb4();

-- Cleanup
DROP PROCEDURE IF EXISTS convert_all_tables_to_innodb_utf8mb4;

-- Helpful alternative: generate the ALTER statements without executing them
-- SELECT CONCAT('ALTER TABLE `', TABLE_NAME, '` ENGINE=InnoDB;') AS stmt
-- FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND ENGINE <> 'InnoDB';
--
-- SELECT CONCAT('ALTER TABLE `', TABLE_NAME, '` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;') AS stmt
-- FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_COLLATION <> 'utf8mb4_unicode_ci';
