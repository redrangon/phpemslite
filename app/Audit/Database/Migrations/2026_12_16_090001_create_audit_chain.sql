CREATE TABLE IF NOT EXISTS `{{prefix}}audit_chain` (
  `chainid` tinyint unsigned NOT NULL DEFAULT 1,
  `chainlastid` bigint unsigned NOT NULL DEFAULT 0,
  `chainhash` char(64) NOT NULL DEFAULT '',
  `chaincount` bigint unsigned NOT NULL DEFAULT 0,
  `chainanchortime` int unsigned NOT NULL DEFAULT 0,
  `chainanchorhash` char(64) NOT NULL DEFAULT '',
  `chainanchorsig` text NULL,
  PRIMARY KEY (`chainid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='安全审计哈希链头';
