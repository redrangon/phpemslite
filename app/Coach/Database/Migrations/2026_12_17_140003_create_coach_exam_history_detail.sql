-- 辅导模块：coach_exam_history_detail（辅导阶段考试成绩明细）
-- 执行：php cli/migrate.php migrate --scope=plugin:coach

CREATE TABLE IF NOT EXISTS `{{prefix}}coach_exam_history_detail` (
  `cehdid` int unsigned NOT NULL AUTO_INCREMENT COMMENT '明细ID',
  `cehdehid` int unsigned NOT NULL DEFAULT '0' COMMENT '成绩ID',
  `cehdscores` text COLLATE utf8mb4_unicode_520_ci COMMENT '逐题得分',
  `cehdsetting` text COLLATE utf8mb4_unicode_520_ci COMMENT '试卷设置快照',
  `cehdquestion` mediumtext COLLATE utf8mb4_unicode_520_ci COMMENT '题目快照',
  `cehdanswer` mediumtext COLLATE utf8mb4_unicode_520_ci COMMENT '考生答案',
  `cehdtimes` text COLLATE utf8mb4_unicode_520_ci COMMENT '答题时间轨迹',
  `cehdcreatetime` int unsigned NOT NULL DEFAULT '0' COMMENT '创建时间',
  `cehdupdatetime` int unsigned NOT NULL DEFAULT '0' COMMENT '更新时间',
  PRIMARY KEY (`cehdid`),
  UNIQUE KEY `uk_cehdehid` (`cehdehid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT='辅导阶段考试成绩明细';
