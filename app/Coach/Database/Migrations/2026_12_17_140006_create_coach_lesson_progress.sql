-- 辅导模块：coach_lesson_progress（计划内课时完成进度）
-- 执行：php cli/migrate.php migrate --scope=plugin:coach

CREATE TABLE IF NOT EXISTS `{{prefix}}coach_lesson_progress` (
  `clspid` int unsigned NOT NULL AUTO_INCREMENT COMMENT '计划课时进度ID',
  `clspenrollid` int unsigned NOT NULL DEFAULT '0' COMMENT '报名ID',
  `clspstageid` int unsigned NOT NULL DEFAULT '0' COMMENT '阶段ID',
  `clspcourseid` int unsigned NOT NULL DEFAULT '0' COMMENT '原课时ID',
  `clspstatus` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '状态：1已完成 0未完成',
  `clspprogress` int unsigned NOT NULL DEFAULT '0' COMMENT '视频播放位置（秒）',
  `clspfinishtime` int unsigned NOT NULL DEFAULT '0' COMMENT '完成时间',
  `clspcourselogid` int unsigned NOT NULL DEFAULT '0' COMMENT '全局学习记录ID',
  `clspcreatetime` int unsigned NOT NULL DEFAULT '0' COMMENT '创建时间',
  `clspupdatetime` int unsigned NOT NULL DEFAULT '0' COMMENT '更新时间',
  PRIMARY KEY (`clspid`),
  UNIQUE KEY `uk_clspenroll_stage_course` (`clspenrollid`,`clspstageid`,`clspcourseid`),
  KEY `idx_clspstatus` (`clspstatus`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT='计划内课时完成进度';
