-- 辅导模块：coach_stage_progress（学员阶段进度）
-- 执行：php cli/migrate.php migrate --scope=plugin:coach

CREATE TABLE IF NOT EXISTS `{{prefix}}coach_stage_progress` (
  `cspid` int unsigned NOT NULL AUTO_INCREMENT COMMENT '阶段进度ID',
  `cspenrollid` int unsigned NOT NULL DEFAULT '0' COMMENT '报名ID',
  `cspstageid` int unsigned NOT NULL DEFAULT '0' COMMENT '阶段ID',
  `csplessoncompleted` int unsigned NOT NULL DEFAULT '0' COMMENT '已完成必修课时数',
  `csplessontotal` int unsigned NOT NULL DEFAULT '0' COMMENT '必修课时总数',
  `csppasscount` int unsigned NOT NULL DEFAULT '0' COMMENT '已通过次数',
  `cspattemptcount` int unsigned NOT NULL DEFAULT '0' COMMENT '已考试次数',
  `cspstatus` varchar(20) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT 'locked' COMMENT '状态：locked/learning/exam_ready/passed/overdue',
  `cspstartedat` int unsigned NOT NULL DEFAULT '0' COMMENT '解锁时间',
  `cspdeadline` int unsigned NOT NULL DEFAULT '0' COMMENT '截止时间',
  `csppassedat` int unsigned NOT NULL DEFAULT '0' COMMENT '通过时间',
  `cspupdatetime` int unsigned NOT NULL DEFAULT '0' COMMENT '更新时间',
  PRIMARY KEY (`cspid`),
  UNIQUE KEY `uk_cspenroll_stage` (`cspenrollid`,`cspstageid`),
  KEY `idx_cspstatus` (`cspstatus`),
  KEY `idx_cspdeadline` (`cspdeadline`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT='学员阶段进度';
