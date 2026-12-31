-- 脚本课程库插件：发布快照表
-- 执行：php cli/migrate.php migrate --scope=plugin:scriptcourse

CREATE TABLE IF NOT EXISTS `{{prefix}}scriptcourse_version` (
  `scvid`           int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '版本主键',
  `scvscriptid`     int UNSIGNED NOT NULL DEFAULT 0 COMMENT '脚本ID',
  `scvversion`      int UNSIGNED NOT NULL DEFAULT 0 COMMENT '版本号',
  `scvsourceformat` varchar(10) NOT NULL DEFAULT 'json' COMMENT '源格式：json/yaml',
  `scvsource`       mediumtext NULL COMMENT '发布时的脚本源文',
  `scvast`          longtext NULL COMMENT '发布时的 AST JSON',
  `scvmanifest`     text NULL COMMENT '编译摘要 JSON',
  `scvchecksum`     char(64) NOT NULL DEFAULT '' COMMENT '源文 SHA-256',
  `scvoperatorid`   int UNSIGNED NOT NULL DEFAULT 0 COMMENT '发布人ID',
  `scvcreatetime`   int UNSIGNED NOT NULL DEFAULT 0 COMMENT '发布时间',
  PRIMARY KEY (`scvid`),
  UNIQUE KEY `uk_script_version` (`scvscriptid`, `scvversion`),
  KEY `idx_script_time` (`scvscriptid`, `scvcreatetime`)
) ENGINE = InnoDB CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = '脚本课程发布快照';
