-- 辅导模块：coach_enrollment（辅导报名）
-- 执行：php cli/migrate.php migrate --scope=plugin:coach

CREATE TABLE IF NOT EXISTS `{{prefix}}coach_enrollment` (
  `ceid` int unsigned NOT NULL AUTO_INCREMENT COMMENT '报名ID',
  `ceprojectid` int unsigned NOT NULL DEFAULT '0' COMMENT '项目ID',
  `cepassport` varchar(100) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '学员账号',
  `ceuserid` int unsigned NOT NULL DEFAULT '0' COMMENT '学员用户ID',
  `ceprojectversion` int unsigned NOT NULL DEFAULT '0' COMMENT '报名时项目版本',
  `cestarttime` int unsigned NOT NULL DEFAULT '0' COMMENT '报名开始时间',
  `ceendtime` int unsigned NOT NULL DEFAULT '0' COMMENT '项目完成时间',
  `cestatus` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：1进行中 2已完成 3已退出',
  `cecreatetime` int unsigned NOT NULL DEFAULT '0' COMMENT '创建时间',
  `ceupdatetime` int unsigned NOT NULL DEFAULT '0' COMMENT '更新时间',
  PRIMARY KEY (`ceid`),
  UNIQUE KEY `uk_ceproject_passport` (`ceprojectid`,`cepassport`),
  KEY `idx_cepassport` (`cepassport`),
  KEY `idx_cestatus` (`cestatus`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT='辅导报名';
