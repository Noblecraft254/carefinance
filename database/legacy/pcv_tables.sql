-- Scratch tables that receive your old petty cash dump (pettycash.sql). Run this first, then import the dump.
-- Dates are text on purpose: the old data holds zero dates such as 0000-00-00 and 2026-00-02 that MySQL strict mode rejects.
-- The importer only reads these tables. Drop them when the import is checked.
CREATE TABLE IF NOT EXISTS `pcv` (
  `id` int NOT NULL, `pno` varchar(30) NOT NULL, `lpo` varchar(100) NULL, `pdate` date NULL,
  `payee` varchar(191) NULL, `paytype` varchar(5) NULL, `amount` decimal(15,2) NOT NULL DEFAULT 0,
  `amtinwords` varchar(255) NULL, `remarks` varchar(255) NULL, `status` tinyint NOT NULL DEFAULT 0,
  `etr` tinyint NOT NULL DEFAULT 0, `scanned` tinyint NOT NULL DEFAULT 0, `eref` varchar(100) NULL,
  `pstaff` varchar(100) NULL, `capturedate` varchar(30) NULL, `apstaff` varchar(100) NULL, `appdate` varchar(30) NULL,
  `refund` decimal(15,2) NOT NULL DEFAULT 0, `fees` decimal(15,2) NOT NULL DEFAULT 0, `supplier` varchar(191) NULL,
  PRIMARY KEY (`id`), KEY (`pno`)
);
CREATE TABLE IF NOT EXISTS `pcv_details` (
  `id` int NOT NULL, `epno` varchar(30) NOT NULL, `expcode` varchar(100) NULL,
  `allocate` decimal(15,2) NOT NULL DEFAULT 0, `dremarks` varchar(255) NULL,
  PRIMARY KEY (`id`), KEY (`epno`)
);
