-- 脚本课程库插件：脚本主表
-- 执行：php cli/migrate.php migrate --scope=plugin:scriptcourse

CREATE TABLE IF NOT EXISTS `{{prefix}}scriptcourse_library` (
  `sclid`             int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '脚本主键',
  `scltitle`          varchar(160) NOT NULL DEFAULT '' COMMENT '脚本标题',
  `sclsubjectid`      int UNSIGNED NOT NULL DEFAULT 0 COMMENT '关联科目ID，0为未指定',
  `sclsummary`        varchar(255) NOT NULL DEFAULT '' COMMENT '脚本简介',
  `sclsourceformat`   varchar(10) NOT NULL DEFAULT 'json' COMMENT '源格式：json/yaml',
  `sclsource`         mediumtext NULL COMMENT '最近一次保存的脚本源文',
  `sclast`            longtext NULL COMMENT '最近一次编译通过的 AST JSON',
  `sclschemaversion`  varchar(32) NOT NULL DEFAULT 'course/v1' COMMENT '脚本结构版本',
  `sclversion`        int UNSIGNED NOT NULL DEFAULT 0 COMMENT '当前已发布版本，0为未发布',
  `sclstatus`         tinyint UNSIGNED NOT NULL DEFAULT 0 COMMENT '0草稿 1已发布 9已删除',
  `sclscenecount`     int UNSIGNED NOT NULL DEFAULT 0 COMMENT '场景数量',
  `sclstepcount`      int UNSIGNED NOT NULL DEFAULT 0 COMMENT '步骤数量',
  `sclblockcount`     int UNSIGNED NOT NULL DEFAULT 0 COMMENT '内容块数量',
  `sclcreatorid`      int UNSIGNED NOT NULL DEFAULT 0 COMMENT '创建人ID',
  `sclupdaterid`      int UNSIGNED NOT NULL DEFAULT 0 COMMENT '最后更新人ID',
  `sclcreatetime`     int UNSIGNED NOT NULL DEFAULT 0 COMMENT '创建时间',
  `sclupdatetime`     int UNSIGNED NOT NULL DEFAULT 0 COMMENT '更新时间',
  `sclpublishtime`    int UNSIGNED NOT NULL DEFAULT 0 COMMENT '最后发布时间',
  `scldeletetime`     int UNSIGNED NOT NULL DEFAULT 0 COMMENT '删除时间',
  PRIMARY KEY (`sclid`),
  KEY `idx_status_update` (`sclstatus`, `sclupdatetime`),
  KEY `idx_subject_status` (`sclsubjectid`, `sclstatus`)
) ENGINE = InnoDB CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = '脚本课程库';
