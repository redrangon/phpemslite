-- 辅导模块：coach_stage_lesson（阶段课时编排）
-- 执行：php cli/migrate.php migrate --scope=plugin:coach

CREATE TABLE IF NOT EXISTS `{{prefix}}coach_stage_lesson` (
  `cslid` int unsigned NOT NULL AUTO_INCREMENT COMMENT '阶段课时ID',
  `cslstageid` int unsigned NOT NULL DEFAULT '0' COMMENT '阶段ID',
  `cslcourseid` int unsigned NOT NULL DEFAULT '0' COMMENT '原课时ID',
  `cslsourcesubjectid` int unsigned NOT NULL DEFAULT '0' COMMENT '原课程科目ID',
  `cslsequence` int unsigned NOT NULL DEFAULT '0' COMMENT '阶段内顺序',
  `cslrequired` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '是否必修：1是 0否',
  `csltitle` varchar(255) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '课时标题快照',
  `cslmodule` varchar(30) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '课时类型快照',
  `csltime` int unsigned NOT NULL DEFAULT '0' COMMENT '预计学习分钟',
  `cslstatus` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：1启用 0停用',
  `cslcreatetime` int unsigned NOT NULL DEFAULT '0' COMMENT '创建时间',
  `cslupdatetime` int unsigned NOT NULL DEFAULT '0' COMMENT '更新时间',
  PRIMARY KEY (`cslid`),
  UNIQUE KEY `uk_cslstage_course` (`cslstageid`,`cslcourseid`),
  KEY `idx_cslstage_sequence` (`cslstageid`,`cslsequence`),
  KEY `idx_cslcourseid` (`cslcourseid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT='阶段课时编排';
