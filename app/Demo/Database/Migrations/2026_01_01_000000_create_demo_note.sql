-- 示例插件建表演示：文件名即版本号，只需保证文件名唯一且可排序。
-- {{prefix}} 会被 Migrator 替换为当前库表前缀（默认 x2_）。
CREATE TABLE IF NOT EXISTS {{prefix}}demo_note (
    noteid int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
    notetitle varchar(120) NOT NULL DEFAULT '' COMMENT '标题',
    notecontent text NULL COMMENT '内容',
    noteplugin varchar(50) NOT NULL DEFAULT 'demo' COMMENT '所属插件',
    notetime int(10) unsigned NOT NULL DEFAULT 0 COMMENT '创建时间',
    PRIMARY KEY (noteid),
    KEY idx_plugin_time (noteplugin, notetime)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='示例插件便签表';