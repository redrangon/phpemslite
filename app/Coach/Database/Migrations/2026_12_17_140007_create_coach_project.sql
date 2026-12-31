-- 辅导模块：coach_project（辅导项目模板）
-- 执行：php cli/migrate.php migrate --scope=plugin:coach

CREATE TABLE IF NOT EXISTS `{{prefix}}coach_project` (
  `cpid` int unsigned NOT NULL AUTO_INCREMENT COMMENT '项目ID',
  `cpname` varchar(120) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '项目名称',
  `cpsubjectid` int unsigned NOT NULL DEFAULT '0' COMMENT '主考试科目ID',
  `cpcover` varchar(255) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '项目封面',
  `cpintro` text COLLATE utf8mb4_unicode_520_ci COMMENT '项目简介',
  `cpgoal` text COLLATE utf8mb4_unicode_520_ci COMMENT '学习目标',
  `cpaudience` varchar(255) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '适合人群',
  `cpdays` int unsigned NOT NULL DEFAULT '0' COMMENT '总周期天数',
  `cpversion` int unsigned NOT NULL DEFAULT '1' COMMENT '项目版本',
  `cpstatus` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：1上架 0下架',
  `cpcreatetime` int unsigned NOT NULL DEFAULT '0' COMMENT '创建时间',
  `cpupdatetime` int unsigned NOT NULL DEFAULT '0' COMMENT '更新时间',
  PRIMARY KEY (`cpid`),
  KEY `idx_cpstatus` (`cpstatus`),
  KEY `idx_cpsubjectid` (`cpsubjectid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT='辅导项目模板';
