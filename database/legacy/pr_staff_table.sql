-- Run this first, then your own pr_staff INSERT file. It creates a holding table that the import command reads.
-- Dates are text on purpose so '0000-00-00' values do not stop the load.
CREATE TABLE IF NOT EXISTS `pr_staff` (
  `id` int NOT NULL, `staff_no` varchar(30) NOT NULL, `staffnames` varchar(255) DEFAULT NULL, `idno` varchar(30) DEFAULT NULL, `personalno` varchar(30) DEFAULT NULL,
  `gender` varchar(10) DEFAULT NULL, `status` varchar(20) DEFAULT NULL, `kra_pinno` varchar(30) DEFAULT NULL, `shifno` varchar(30) DEFAULT NULL, `nssfno` varchar(30) DEFAULT NULL,
  `paye` tinyint DEFAULT 1, `shif` tinyint DEFAULT 1, `nssf` tinyint DEFAULT 1, `payetype` tinyint DEFAULT 0, `no_relief` tinyint DEFAULT 0, `department` varchar(100) DEFAULT NULL,
  `dob` varchar(12) DEFAULT NULL, `dateofemployment` varchar(12) DEFAULT NULL, `cellphone` varchar(40) DEFAULT NULL, `alterphone` varchar(40) DEFAULT NULL, `email` varchar(150) DEFAULT NULL,
  `pobox` varchar(60) DEFAULT NULL, `city` varchar(60) DEFAULT NULL, `nationality` varchar(60) DEFAULT NULL, `marital` varchar(30) DEFAULT NULL, `paddress` varchar(150) DEFAULT NULL,
  `bank` varchar(100) DEFAULT NULL, `branch` varchar(100) DEFAULT NULL, `bankcode` varchar(60) DEFAULT NULL, `accountno` varchar(60) DEFAULT NULL,
  `hlevy` tinyint DEFAULT 1, `shifmode` tinyint DEFAULT 0, `fxdpaye` decimal(10,4) DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
