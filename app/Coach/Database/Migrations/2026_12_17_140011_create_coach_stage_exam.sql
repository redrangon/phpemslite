-- 辅导模块：coach_stage_exam（阶段考试配置）
-- 执行：php cli/migrate.php migrate --scope=plugin:coach

CREATE TABLE IF NOT EXISTS `{{prefix}}coach_stage_exam` (
  `cseid` int unsigned NOT NULL AUTO_INCREMENT COMMENT '阶段考试配置ID',
  `csestageid` int unsigned NOT NULL DEFAULT '0' COMMENT '阶段ID',
  `csesubjectid` int unsigned NOT NULL DEFAULT '0' COMMENT '考试科目ID',
  `csepapermode` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '组卷方式：1手动固定卷 2随机卷',
  `csepaperid` int unsigned NOT NULL DEFAULT '0' COMMENT '固定卷试卷ID',
  `csepointset` text COLLATE utf8mb4_unicode_520_ci COMMENT '阶段知识点快照',
  `csepointversion` int unsigned NOT NULL DEFAULT '0' COMMENT '知识点快照版本',
  `cseblueprint` text COLLATE utf8mb4_unicode_520_ci COMMENT '随机卷蓝图（题型/难度/section配额）',
  `cserequiredpass` int unsigned NOT NULL DEFAULT '2' COMMENT '要求通过次数',
  `csemaxattempts` int unsigned NOT NULL DEFAULT '0' COMMENT '最多考试次数，0不限',
  `csecooldown` int unsigned NOT NULL DEFAULT '10' COMMENT '两次考试冷却分钟',
  `csepassmark` decimal(6,2) NOT NULL DEFAULT '0.00' COMMENT '阶段及格线，0取试卷默认',
  `cseduration` int unsigned NOT NULL DEFAULT '0' COMMENT '阶段考试时长分钟，0取试卷默认',
  `csestatus` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：1启用 0停用',
  `csecreatetime` int unsigned NOT NULL DEFAULT '0' COMMENT '创建时间',
  `cseupdatetime` int unsigned NOT NULL DEFAULT '0' COMMENT '更新时间',
  PRIMARY KEY (`cseid`),
  UNIQUE KEY `uk_csestageid` (`csestageid`),
  KEY `idx_csepaperid` (`csepaperid`),
  KEY `idx_csestatus` (`csestatus`),
  KEY `idx_csesubjectid` (`csesubjectid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT='阶段考试配置';
