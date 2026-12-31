-- 辅导模块：coach_question_exposure（学员题目曝光）
-- 执行：php cli/migrate.php migrate --scope=plugin:coach

CREATE TABLE IF NOT EXISTS `{{prefix}}coach_question_exposure` (
  `cqeid` int unsigned NOT NULL AUTO_INCREMENT COMMENT '曝光ID',
  `cqeenrollid` int unsigned NOT NULL DEFAULT '0' COMMENT '报名ID',
  `cqequestionid` int unsigned NOT NULL DEFAULT '0' COMMENT '题目ID',
  `cqelaststageid` int unsigned NOT NULL DEFAULT '0' COMMENT '最近阶段ID',
  `cqelastattemptid` int unsigned NOT NULL DEFAULT '0' COMMENT '最近考试尝试ID',
  `cqeseencount` int unsigned NOT NULL DEFAULT '0' COMMENT '累计出现次数',
  `cqelastseenat` int unsigned NOT NULL DEFAULT '0' COMMENT '最近出现时间',
  PRIMARY KEY (`cqeid`),
  UNIQUE KEY `uk_cqeenroll_question` (`cqeenrollid`,`cqequestionid`),
  KEY `idx_cqelastseenat` (`cqelastseenat`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT='学员题目曝光';
