-- 辅导模块：coach_project_teacher（辅导项目管理教师）
-- 执行：php cli/migrate.php migrate --scope=plugin:coach

CREATE TABLE IF NOT EXISTS `{{prefix}}coach_project_teacher` (
  `cptid` int unsigned NOT NULL AUTO_INCREMENT COMMENT '授权ID',
  `cptprojectid` int unsigned NOT NULL DEFAULT '0' COMMENT '辅导项目ID',
  `cptuserid` int unsigned NOT NULL DEFAULT '0' COMMENT '教师用户ID',
  `cptoperatorid` int unsigned NOT NULL DEFAULT '0' COMMENT '授权管理员ID',
  `cptcreatetime` int unsigned NOT NULL DEFAULT '0' COMMENT '授权时间',
  PRIMARY KEY (`cptid`),
  UNIQUE KEY `uk_coach_project_teacher` (`cptprojectid`,`cptuserid`),
  KEY `idx_coach_project_teacher_user` (`cptuserid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT='辅导项目管理教师';
