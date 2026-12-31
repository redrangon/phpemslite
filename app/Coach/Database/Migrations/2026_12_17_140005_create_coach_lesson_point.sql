-- 辅导模块：coach_lesson_point（课时与考试知识点映射）
-- 执行：php cli/migrate.php migrate --scope=plugin:coach

CREATE TABLE IF NOT EXISTS `{{prefix}}coach_lesson_point` (
  `clpid` int unsigned NOT NULL AUTO_INCREMENT COMMENT '映射ID',
  `clpcourseid` int unsigned NOT NULL DEFAULT '0' COMMENT '原课时ID',
  `clppointid` int unsigned NOT NULL DEFAULT '0' COMMENT '考试知识点ID',
  `clpweight` int unsigned NOT NULL DEFAULT '1' COMMENT '权重',
  `clprequired` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '是否必修映射',
  `clpversion` int unsigned NOT NULL DEFAULT '0' COMMENT '映射版本',
  `clpstatus` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：1启用 0停用',
  `clpcreatetime` int unsigned NOT NULL DEFAULT '0' COMMENT '创建时间',
  `clpupdatetime` int unsigned NOT NULL DEFAULT '0' COMMENT '更新时间',
  PRIMARY KEY (`clpid`),
  UNIQUE KEY `uk_clpcourse_point_version` (`clpcourseid`,`clppointid`,`clpversion`),
  KEY `idx_clppointid` (`clppointid`),
  KEY `idx_clpstatus` (`clpstatus`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT='课时与考试知识点映射';
