-- 脚本课程库插件：学员步骤进度
-- 执行：php cli/migrate.php migrate --scope=plugin:scriptcourse

CREATE TABLE IF NOT EXISTS `{{prefix}}scriptcourse_progress` (
  `scpid`            bigint UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '进度主键',
  `scppassport`      varchar(64) NOT NULL DEFAULT '' COMMENT '学员账号',
  `scpcontext`       varchar(16) NOT NULL DEFAULT 'course' COMMENT '学习上下文：course/coach',
  `scpcourseid`      int UNSIGNED NOT NULL DEFAULT 0 COMMENT '课时ID',
  `scpstageid`       int UNSIGNED NOT NULL DEFAULT 0 COMMENT '辅导阶段ID，课程模块为0',
  `scpscriptid`      int UNSIGNED NOT NULL DEFAULT 0 COMMENT '脚本ID',
  `scpversion`       int UNSIGNED NOT NULL DEFAULT 0 COMMENT '脚本版本',
  `scpstepid`        varchar(64) NOT NULL DEFAULT '' COMMENT '当前步骤ID',
  `scpstepindex`     int UNSIGNED NOT NULL DEFAULT 0 COMMENT '当前步骤下标，0起',
  `scpmaxstepindex`  int UNSIGNED NOT NULL DEFAULT 0 COMMENT '最远到达步骤下标，0起',
  `scpstepcount`     int UNSIGNED NOT NULL DEFAULT 0 COMMENT '步骤总数',
  `scppercent`       tinyint UNSIGNED NOT NULL DEFAULT 0 COMMENT '最远进度百分比',
  `scpstatus`        tinyint UNSIGNED NOT NULL DEFAULT 0 COMMENT '0学习中 1已到达末步',
  `scpcreatedat`     int UNSIGNED NOT NULL DEFAULT 0 COMMENT '创建时间',
  `scpupdatedat`     int UNSIGNED NOT NULL DEFAULT 0 COMMENT '更新时间',
  PRIMARY KEY (`scpid`),
  UNIQUE KEY `uk_user_scope` (`scppassport`, `scpcontext`, `scpcourseid`, `scpstageid`, `scpscriptid`),
  KEY `idx_course_scope` (`scpcontext`, `scpcourseid`, `scpstageid`, `scpupdatedat`)
) ENGINE = InnoDB CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = '脚本课程学员步骤进度';
