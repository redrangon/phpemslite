-- 辅导模块：coach_exam_session（辅导阶段考试会话）
-- 执行：php cli/migrate.php migrate --scope=plugin:coach

CREATE TABLE IF NOT EXISTS `{{prefix}}coach_exam_session` (
  `cesid` int unsigned NOT NULL AUTO_INCREMENT COMMENT '会话ID',
  `cesattemptid` int unsigned NOT NULL DEFAULT '0' COMMENT '考试尝试ID',
  `cesenrollid` int unsigned NOT NULL DEFAULT '0' COMMENT '报名ID',
  `cesstageid` int unsigned NOT NULL DEFAULT '0' COMMENT '阶段ID',
  `cespaperid` int unsigned NOT NULL DEFAULT '0' COMMENT '试卷ID',
  `cespassport` varchar(64) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '通行证',
  `cessessionid` varchar(64) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '会话标识',
  `cesexam` varchar(255) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '考试名称',
  `cesquestions` mediumtext COLLATE utf8mb4_unicode_520_ci COMMENT '题目快照',
  `cessetting` text COLLATE utf8mb4_unicode_520_ci COMMENT '试卷设置快照',
  `cesanswers` mediumtext COLLATE utf8mb4_unicode_520_ci COMMENT '考生答案',
  `cessigns` text COLLATE utf8mb4_unicode_520_ci COMMENT '题目标记',
  `cesstarttime` int unsigned NOT NULL DEFAULT '0' COMMENT '开始时间',
  `cesstatus` varchar(20) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT 'answering' COMMENT '状态：answering/finished/abandoned',
  `cestoken` varchar(64) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '会话令牌',
  `cesip` varchar(64) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '开始IP',
  `cesclient` varchar(255) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '开始客户端',
  `cescreatetime` int unsigned NOT NULL DEFAULT '0' COMMENT '创建时间',
  `cesupdatetime` int unsigned NOT NULL DEFAULT '0' COMMENT '更新时间',
  PRIMARY KEY (`cesid`),
  UNIQUE KEY `uk_cessessionid` (`cessessionid`),
  KEY `idx_cesattemptid` (`cesattemptid`),
  KEY `idx_cesenroll_stage` (`cesenrollid`,`cesstageid`),
  KEY `idx_cespassport` (`cespassport`),
  KEY `idx_cesstatus` (`cesstatus`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT='辅导阶段考试会话';
