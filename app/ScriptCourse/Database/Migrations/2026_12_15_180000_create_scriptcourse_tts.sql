-- 脚本课程库插件：云 TTS 用量与缓存记录
-- 执行：php cli/migrate.php migrate --scope=plugin:scriptcourse

CREATE TABLE IF NOT EXISTS `{{prefix}}scriptcourse_tts` (
  `stlid`           bigint UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '记录主键',
  `stlpassport`     varchar(64) NOT NULL DEFAULT '' COMMENT '请求账号',
  `stlcontext`      varchar(16) NOT NULL DEFAULT '' COMMENT '学习上下文：course/coach/master',
  `stlscriptid`     int UNSIGNED NOT NULL DEFAULT 0 COMMENT '脚本ID',
  `stlstepid`       varchar(64) NOT NULL DEFAULT '' COMMENT '步骤ID',
  `stlprovider`     varchar(32) NOT NULL DEFAULT 'aliyun' COMMENT '服务商标识',
  `stlmodel`        varchar(64) NOT NULL DEFAULT '' COMMENT 'TTS模型',
  `stlvoice`        varchar(64) NOT NULL DEFAULT '' COMMENT '音色',
  `stlchars`        int UNSIGNED NOT NULL DEFAULT 0 COMMENT '本次实际合成字符数，缓存命中为0',
  `stlcached`       tinyint UNSIGNED NOT NULL DEFAULT 0 COMMENT '是否命中缓存：0否 1是',
  `stlcreatedat`    int UNSIGNED NOT NULL DEFAULT 0 COMMENT '创建时间',
  PRIMARY KEY (`stlid`),
  KEY `idx_user_time` (`stlpassport`, `stlcreatedat`),
  KEY `idx_time` (`stlcreatedat`)
) ENGINE = InnoDB CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = '脚本课程云TTS用量记录';
