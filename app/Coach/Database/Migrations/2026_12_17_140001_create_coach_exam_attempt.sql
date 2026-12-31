-- 辅导模块：coach_exam_attempt（阶段考试尝试）
-- 执行：php cli/migrate.php migrate --scope=plugin:coach

CREATE TABLE IF NOT EXISTS `{{prefix}}coach_exam_attempt` (
  `ceaid` int unsigned NOT NULL AUTO_INCREMENT COMMENT '考试尝试ID',
  `ceaenrollid` int unsigned NOT NULL DEFAULT '0' COMMENT '报名ID',
  `ceastageid` int unsigned NOT NULL DEFAULT '0' COMMENT '阶段ID',
  `ceapapermode` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '组卷方式：1手动 2随机',
  `ceapaperid` int unsigned NOT NULL DEFAULT '0' COMMENT '试卷ID',
  `ceasessionid` varchar(64) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '答题会话ID',
  `ceaehid` int unsigned NOT NULL DEFAULT '0' COMMENT '成绩记录ID',
  `ceascore` decimal(6,2) NOT NULL DEFAULT '0.00' COMMENT '本次得分',
  `ceaispass` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否通过',
  `ceapassseq` int unsigned NOT NULL DEFAULT '0' COMMENT '通过序号',
  `ceastartedat` int unsigned NOT NULL DEFAULT '0' COMMENT '开始时间',
  `ceafinishedat` int unsigned NOT NULL DEFAULT '0' COMMENT '结束时间',
  `ceastatus` varchar(20) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT 'started' COMMENT '状态：started/reviewing/finished/abandoned',
  `ceacreatetime` int unsigned NOT NULL DEFAULT '0' COMMENT '创建时间',
  `ceaupdatetime` int unsigned NOT NULL DEFAULT '0' COMMENT '更新时间',
  PRIMARY KEY (`ceaid`),
  KEY `idx_ceaenroll_stage` (`ceaenrollid`,`ceastageid`),
  KEY `idx_ceasessionid` (`ceasessionid`),
  KEY `idx_ceaehid` (`ceaehid`),
  KEY `idx_ceastatus` (`ceastatus`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT='阶段考试尝试';
