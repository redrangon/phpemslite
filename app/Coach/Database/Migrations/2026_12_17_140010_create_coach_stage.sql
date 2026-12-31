-- 辅导模块：coach_stage（辅导阶段）
-- 执行：php cli/migrate.php migrate --scope=plugin:coach

CREATE TABLE IF NOT EXISTS `{{prefix}}coach_stage` (
  `csid` int unsigned NOT NULL AUTO_INCREMENT COMMENT '阶段ID',
  `csprojectid` int unsigned NOT NULL DEFAULT '0' COMMENT '所属项目ID',
  `csname` varchar(120) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '阶段名称',
  `csgoal` text COLLATE utf8mb4_unicode_520_ci COMMENT '阶段学习目标',
  `cssequence` int unsigned NOT NULL DEFAULT '0' COMMENT '阶段顺序',
  `csdays` int unsigned NOT NULL DEFAULT '0' COMMENT '阶段时限天数',
  `csallowoverdue` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '逾期后是否允许继续学习',
  `csstatus` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：1启用 0停用',
  `cscreatetime` int unsigned NOT NULL DEFAULT '0' COMMENT '创建时间',
  `csupdatetime` int unsigned NOT NULL DEFAULT '0' COMMENT '更新时间',
  PRIMARY KEY (`csid`),
  KEY `idx_csprojectid_sequence` (`csprojectid`,`cssequence`),
  KEY `idx_csstatus` (`csstatus`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT='辅导阶段';
