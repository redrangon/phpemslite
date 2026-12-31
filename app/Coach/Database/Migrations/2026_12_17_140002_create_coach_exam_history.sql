-- 辅导模块：coach_exam_history（辅导阶段考试成绩）
-- 执行：php cli/migrate.php migrate --scope=plugin:coach

CREATE TABLE IF NOT EXISTS `{{prefix}}coach_exam_history` (
  `cehid` int unsigned NOT NULL AUTO_INCREMENT COMMENT '成绩ID',
  `cehattemptid` int unsigned NOT NULL DEFAULT '0' COMMENT '考试尝试ID',
  `cehenrollid` int unsigned NOT NULL DEFAULT '0' COMMENT '报名ID',
  `cehstageid` int unsigned NOT NULL DEFAULT '0' COMMENT '阶段ID',
  `cehpaperid` int unsigned NOT NULL DEFAULT '0' COMMENT '试卷ID',
  `cehpassport` varchar(64) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '通行证',
  `cehexam` varchar(255) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '考试名称',
  `cehscore` decimal(6,2) NOT NULL DEFAULT '0.00' COMMENT '得分',
  `cehispass` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否通过',
  `cehstatus` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '状态：0待阅卷 1已阅卷',
  `cehneedresit` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否作废',
  `cehteacher` varchar(64) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '阅卷人',
  `cehdecidetime` int unsigned NOT NULL DEFAULT '0' COMMENT '阅卷时间',
  `cehstarttime` int unsigned NOT NULL DEFAULT '0' COMMENT '开始时间',
  `cehendtime` int unsigned NOT NULL DEFAULT '0' COMMENT '结束时间',
  `cehtime` int unsigned NOT NULL DEFAULT '0' COMMENT '用时（秒）',
  `cehstats` text COLLATE utf8mb4_unicode_520_ci COMMENT '统计快照',
  `cehstartip` varchar(64) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '开始IP',
  `cehendip` varchar(64) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '结束IP',
  `cehstartclient` varchar(255) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '开始客户端',
  `cehendclient` varchar(255) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '结束客户端',
  `cehcreatetime` int unsigned NOT NULL DEFAULT '0' COMMENT '创建时间',
  `cehupdatetime` int unsigned NOT NULL DEFAULT '0' COMMENT '更新时间',
  PRIMARY KEY (`cehid`),
  UNIQUE KEY `uk_cehattemptid` (`cehattemptid`),
  KEY `idx_cehenroll_stage` (`cehenrollid`,`cehstageid`),
  KEY `idx_cehpassport` (`cehpassport`),
  KEY `idx_cehstatus` (`cehstatus`),
  KEY `idx_cehendtime` (`cehendtime`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT='辅导阶段考试成绩';
