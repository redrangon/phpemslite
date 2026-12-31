/*
 Navicat Premium Dump SQL

 Source Server         : localhost
 Source Server Type    : MySQL
 Source Server Version : 80029 (8.0.29)
 Source Host           : localhost:3306
 Source Schema         : phpemsvue

 Target Server Type    : MySQL
 Target Server Version : 80029 (8.0.29)
 File Encoding         : 65001

 Date: 31/12/2026 14:35:11
*/

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------
-- Table structure for x2_ask
-- ----------------------------
DROP TABLE IF EXISTS `x2_ask`;
CREATE TABLE `x2_ask`  (
  `askid` int NOT NULL AUTO_INCREMENT,
  `askuserid` int NULL DEFAULT NULL,
  `asktitle` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  `asktime` int NULL DEFAULT NULL,
  `askcoin` int NULL DEFAULT NULL,
  `askcontent` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL,
  `askisshow` int NULL DEFAULT NULL,
  `askstatus` int NULL DEFAULT NULL,
  `askorder` int NULL DEFAULT NULL,
  PRIMARY KEY (`askid`) USING BTREE,
  INDEX `askuserid`(`askuserid` ASC) USING BTREE,
  INDEX `askstatus`(`askstatus` ASC) USING BTREE,
  INDEX `askisshow`(`askisshow` ASC) USING BTREE,
  INDEX `askorder`(`askorder` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_ask
-- ----------------------------

-- ----------------------------
-- Table structure for x2_ask_answer
-- ----------------------------
DROP TABLE IF EXISTS `x2_ask_answer`;
CREATE TABLE `x2_ask_answer`  (
  `asrid` int NOT NULL AUTO_INCREMENT,
  `asruserid` int NULL DEFAULT NULL,
  `asraskid` int NULL DEFAULT NULL,
  `asrcontent` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL,
  `asrtime` int NULL DEFAULT NULL,
  `asrstatus` int NULL DEFAULT NULL,
  PRIMARY KEY (`asrid`) USING BTREE,
  INDEX `asruserid`(`asruserid` ASC) USING BTREE,
  INDEX `asraskid`(`asraskid` ASC) USING BTREE,
  INDEX `asrstatus`(`asrstatus` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_ask_answer
-- ----------------------------

-- ----------------------------
-- Table structure for x2_attach
-- ----------------------------
DROP TABLE IF EXISTS `x2_attach`;
CREATE TABLE `x2_attach`  (
  `attachid` bigint UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '附件主键',
  `attachkey` char(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '对外唯一标识（32位hex随机）',
  `attachscope` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT 'public' COMMENT '级别：public/private',
  `attachpath` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '相对路径，仅服务端使用',
  `attachname` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '原始文件名',
  `attachext` varchar(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '落盘扩展名',
  `attachmime` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '服务端 finfo 结果',
  `attachsize` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '字节数',
  `attachhash` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT 'sha256，用于去重',
  `attachowner` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '归属人 passport，public 可为空',
  `attachreftype` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '业务类型，如 member.photo',
  `attachrefid` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '业务主键',
  `attachstatus` tinyint UNSIGNED NOT NULL DEFAULT 1 COMMENT '1正常 0已删除',
  `attachtime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '创建时间',
  `attachupdatetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '更新时间',
  `attachdeletetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '软删时间',
  PRIMARY KEY (`attachid`) USING BTREE,
  UNIQUE INDEX `uniq_attachkey`(`attachkey` ASC) USING BTREE,
  INDEX `idx_owner_scope`(`attachowner` ASC, `attachscope` ASC) USING BTREE,
  INDEX `idx_ref`(`attachreftype` ASC, `attachrefid` ASC) USING BTREE,
  INDEX `idx_status_time`(`attachstatus` ASC, `attachtime` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 7 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = '附件登记' ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of x2_attach
-- ----------------------------
INSERT INTO `x2_attach` VALUES (5, 'b1edccc3b62292665a6b88497a41bc03', 'public', 'storage/attach/public/20261230/8e4c8db5f40294b0627284b466177e40.pdf', '讲义-0单元(2)_修复版.pdf', 'pdf', 'application/pdf', 1480329, 'eba148b7236a858212a96b69d424348956e8100634096b8ff2e7882902885126', '0025896gd42safx0001', '', '', 1, 1798594366, 1798594366, 0);
INSERT INTO `x2_attach` VALUES (6, '6f86ba8537436ab2803096c26d1a4732', 'public', 'storage/attach/public/20261230/dd9c2386c952d5ab9dab0ce28e0fc161.png', '1dd1c5cea4c0213ecec6678d4c5ee3d7.png', 'png', 'image/png', 170900, '11311e23112d003fff9075ab61b861037bd3dd085b597061752e102c74910eb9', '0025896gd42safx0001', '', '', 1, 1798595637, 1798595637, 0);

-- ----------------------------
-- Table structure for x2_attach_log
-- ----------------------------
DROP TABLE IF EXISTS `x2_attach_log`;
CREATE TABLE `x2_attach_log`  (
  `logid` bigint UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '日志主键',
  `logattachid` bigint UNSIGNED NOT NULL DEFAULT 0 COMMENT '附件ID',
  `logkey` char(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '附件key',
  `logpassport` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '访问者 passport',
  `logip` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '访问者IP',
  `logaction` varchar(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT 'open' COMMENT '动作：open/download',
  `logtime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '访问时间',
  PRIMARY KEY (`logid`) USING BTREE,
  INDEX `idx_attach`(`logattachid` ASC) USING BTREE,
  INDEX `idx_time`(`logtime` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 4 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = '私有附件访问日志' ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of x2_attach_log
-- ----------------------------

-- ----------------------------
-- Table structure for x2_audit_chain
-- ----------------------------
DROP TABLE IF EXISTS `x2_audit_chain`;
CREATE TABLE `x2_audit_chain`  (
  `chainid` tinyint UNSIGNED NOT NULL DEFAULT 1,
  `chainlastid` bigint UNSIGNED NOT NULL DEFAULT 0,
  `chainhash` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `chaincount` bigint UNSIGNED NOT NULL DEFAULT 0,
  `chainanchortime` int UNSIGNED NOT NULL DEFAULT 0,
  `chainanchorhash` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `chainanchorsig` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,
  PRIMARY KEY (`chainid`) USING BTREE
) ENGINE = InnoDB CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci COMMENT = '安全审计哈希链头' ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of x2_audit_chain
-- ----------------------------

-- ----------------------------
-- Table structure for x2_audit_log
-- ----------------------------
DROP TABLE IF EXISTS `x2_audit_log`;
CREATE TABLE `x2_audit_log`  (
  `logid` bigint UNSIGNED NOT NULL,
  `logtraceid` char(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `loguserid` int UNSIGNED NOT NULL DEFAULT 0,
  `logusername` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `logrole` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `logip` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `logua` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `logmodule` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `logaction` varchar(96) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `logtargettype` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `logtargetid` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `logresult` varchar(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'success',
  `logrisk` varchar(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'low',
  `logdetail` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,
  `logprevhash` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `loghash` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `loghashalgo` varchar(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'sha256',
  `logtime` int UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`logid`) USING BTREE,
  INDEX `idx_audit_time`(`logtime` ASC) USING BTREE,
  INDEX `idx_audit_user`(`loguserid` ASC) USING BTREE,
  INDEX `idx_audit_action`(`logmodule` ASC, `logaction` ASC) USING BTREE,
  INDEX `idx_audit_target`(`logtargettype` ASC, `logtargetid` ASC) USING BTREE,
  INDEX `idx_audit_result_risk`(`logresult` ASC, `logrisk` ASC) USING BTREE
) ENGINE = InnoDB CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci COMMENT = '安全审计日志' ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of x2_audit_log
-- ----------------------------

-- ----------------------------
-- Table structure for x2_cert
-- ----------------------------
DROP TABLE IF EXISTS `x2_cert`;
CREATE TABLE `x2_cert`  (
  `ceid` int NOT NULL AUTO_INCREMENT,
  `cetitle` varchar(72) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `ceicon` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  `cethumb` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  `cedays` int NULL DEFAULT NULL,
  `cetime` int NULL DEFAULT NULL,
  `cenumber` int NULL DEFAULT NULL,
  `cetpl` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  `cetags` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL,
  `cedescribe` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `cetext` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL,
  PRIMARY KEY (`ceid`) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 2 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_cert
-- ----------------------------

-- ----------------------------
-- Table structure for x2_cert_member
-- ----------------------------
DROP TABLE IF EXISTS `x2_cert_member`;
CREATE TABLE `x2_cert_member`  (
  `cemid` int NOT NULL AUTO_INCREMENT,
  `cemceid` int NOT NULL,
  `cempassport` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `cemtime` int NOT NULL,
  `cemstatus` tinyint(1) NOT NULL,
  `cemsn` varchar(48) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  `cemexpirytime` int NULL DEFAULT NULL,
  PRIMARY KEY (`cemid`) USING BTREE,
  INDEX `cempassport`(`cempassport` ASC) USING BTREE,
  INDEX `cemtime`(`cemtime` ASC) USING BTREE,
  INDEX `cemstatus`(`cemstatus` ASC) USING BTREE,
  INDEX `cemsn`(`cemsn` ASC) USING BTREE,
  INDEX `cemceid`(`cemceid` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 5 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_cert_member
-- ----------------------------
INSERT INTO `x2_cert_member` VALUES (4, 1, '00000d69ad4e72d9e9801269', 1797675511, 1, 'TESTSN0001', 1829211511);

-- ----------------------------
-- Table structure for x2_coach_enrollment
-- ----------------------------
DROP TABLE IF EXISTS `x2_coach_enrollment`;
CREATE TABLE `x2_coach_enrollment`  (
  `ceid` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '报名ID',
  `ceprojectid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '项目ID',
  `cepassport` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '学员账号',
  `ceuserid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '学员用户ID',
  `ceprojectversion` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '报名时项目版本',
  `cestarttime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '报名开始时间',
  `ceendtime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '项目完成时间',
  `cestatus` tinyint UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1进行中 2已完成 3已退出',
  `cecreatetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '创建时间',
  `ceupdatetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '更新时间',
  PRIMARY KEY (`ceid`) USING BTREE,
  UNIQUE INDEX `uk_ceproject_passport`(`ceprojectid` ASC, `cepassport` ASC) USING BTREE,
  INDEX `idx_cepassport`(`cepassport` ASC) USING BTREE,
  INDEX `idx_cestatus`(`cestatus` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 5 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = '辅导报名' ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of x2_coach_enrollment
-- ----------------------------
INSERT INTO `x2_coach_enrollment` VALUES (3, 1, '0025896gd42safx0001', 1, 1, 1798617530, 0, 1, 1798617530, 1798617530);
INSERT INTO `x2_coach_enrollment` VALUES (4, 1, '00000d69ad4e72d9e9801269', 2, 1, 1798619410, 0, 1, 1798619410, 1798619410);

-- ----------------------------
-- Table structure for x2_coach_exam_attempt
-- ----------------------------
DROP TABLE IF EXISTS `x2_coach_exam_attempt`;
CREATE TABLE `x2_coach_exam_attempt`  (
  `ceaid` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '考试尝试ID',
  `ceaenrollid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '报名ID',
  `ceastageid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '阶段ID',
  `ceapapermode` tinyint UNSIGNED NOT NULL DEFAULT 1 COMMENT '组卷方式：1手动 2随机',
  `ceapaperid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '试卷ID',
  `ceasessionid` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '答题会话ID',
  `ceaehid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '成绩记录ID',
  `ceascore` decimal(6, 2) NOT NULL DEFAULT 0.00 COMMENT '本次得分',
  `ceaispass` tinyint UNSIGNED NOT NULL DEFAULT 0 COMMENT '是否通过',
  `ceapassseq` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '通过序号',
  `ceastartedat` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '开始时间',
  `ceafinishedat` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '结束时间',
  `ceastatus` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT 'started' COMMENT '状态：started/reviewing/finished/abandoned',
  `ceacreatetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '创建时间',
  `ceaupdatetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '更新时间',
  PRIMARY KEY (`ceaid`) USING BTREE,
  INDEX `idx_ceaenroll_stage`(`ceaenrollid` ASC, `ceastageid` ASC) USING BTREE,
  INDEX `idx_ceasessionid`(`ceasessionid` ASC) USING BTREE,
  INDEX `idx_ceaehid`(`ceaehid` ASC) USING BTREE,
  INDEX `idx_ceastatus`(`ceastatus` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 12 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = '阶段考试尝试' ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of x2_coach_exam_attempt
-- ----------------------------
INSERT INTO `x2_coach_exam_attempt` VALUES (11, 4, 3, 0, 2, '4df80ffacb8130eb1a74a16159ca164206f9cbad618406c30084f037b53d5997', 11, 12.90, 0, 0, 1798619477, 1798619488, 'reviewing', 1798619477, 1798619488);

-- ----------------------------
-- Table structure for x2_coach_exam_history
-- ----------------------------
DROP TABLE IF EXISTS `x2_coach_exam_history`;
CREATE TABLE `x2_coach_exam_history`  (
  `cehid` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '成绩ID',
  `cehattemptid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '考试尝试ID',
  `cehenrollid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '报名ID',
  `cehstageid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '阶段ID',
  `cehpaperid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '试卷ID',
  `cehpassport` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '通行证',
  `cehexam` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '考试名称',
  `cehscore` decimal(6, 2) NOT NULL DEFAULT 0.00 COMMENT '得分',
  `cehispass` tinyint UNSIGNED NOT NULL DEFAULT 0 COMMENT '是否通过',
  `cehstatus` tinyint UNSIGNED NOT NULL DEFAULT 0 COMMENT '状态：0待阅卷 1已阅卷',
  `cehneedresit` tinyint UNSIGNED NOT NULL DEFAULT 0 COMMENT '是否作废',
  `cehteacher` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '阅卷人',
  `cehdecidetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '阅卷时间',
  `cehstarttime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '开始时间',
  `cehendtime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '结束时间',
  `cehtime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '用时（秒）',
  `cehstats` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL COMMENT '统计快照',
  `cehstartip` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '开始IP',
  `cehendip` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '结束IP',
  `cehstartclient` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '开始客户端',
  `cehendclient` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '结束客户端',
  `cehcreatetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '创建时间',
  `cehupdatetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '更新时间',
  PRIMARY KEY (`cehid`) USING BTREE,
  UNIQUE INDEX `uk_cehattemptid`(`cehattemptid` ASC) USING BTREE,
  INDEX `idx_cehenroll_stage`(`cehenrollid` ASC, `cehstageid` ASC) USING BTREE,
  INDEX `idx_cehpassport`(`cehpassport` ASC) USING BTREE,
  INDEX `idx_cehstatus`(`cehstatus` ASC) USING BTREE,
  INDEX `idx_cehendtime`(`cehendtime` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 12 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = '辅导阶段考试成绩' ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of x2_coach_exam_history
-- ----------------------------
INSERT INTO `x2_coach_exam_history` VALUES (11, 11, 4, 3, 2, '00000d69ad4e72d9e9801269', '历史七上复习', 12.90, 0, 0, 0, '', 0, 1798619477, 1798619488, 11, '', '127.0.0.1', '127.0.0.1', '电脑:Edge', '电脑:Edge', 1798619488, 1798619488);

-- ----------------------------
-- Table structure for x2_coach_exam_history_detail
-- ----------------------------
DROP TABLE IF EXISTS `x2_coach_exam_history_detail`;
CREATE TABLE `x2_coach_exam_history_detail`  (
  `cehdid` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '明细ID',
  `cehdehid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '成绩ID',
  `cehdscores` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL COMMENT '逐题得分',
  `cehdsetting` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL COMMENT '试卷设置快照',
  `cehdquestion` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL COMMENT '题目快照',
  `cehdanswer` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL COMMENT '考生答案',
  `cehdtimes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL COMMENT '答题时间轨迹',
  `cehdcreatetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '创建时间',
  `cehdupdatetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '更新时间',
  PRIMARY KEY (`cehdid`) USING BTREE,
  UNIQUE INDEX `uk_cehdehid`(`cehdehid` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 12 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = '辅导阶段考试成绩明细' ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of x2_coach_exam_history_detail
-- ----------------------------
INSERT INTO `x2_coach_exam_history_detail` VALUES (11, 11, '{\"448\":4.3,\"449\":4.3,\"454\":0,\"455\":4.3,\"461\":0,\"464\":0,\"451\":0,\"452\":0,\"457\":0,\"458\":0,\"460\":0,\"969\":0}', '{\"totalScore\":100,\"totalTime\":60,\"passMark\":60,\"shuffleOptions\":0,\"questionTypeSort\":[1,7],\"scaleModel\":0,\"type\":1,\"questionTypes\":{\"1\":{\"number\":\"20\",\"score\":\"2\",\"describe\":\"\",\"easyNumber\":\"8\",\"middleNumber\":\"10\",\"hardNumber\":\"2\"},\"7\":{\"number\":\"20\",\"score\":\"3\",\"describe\":\"\",\"easyNumber\":\"8\",\"middleNumber\":\"8\",\"hardNumber\":\"4\"}},\"questionScore\":{\"448\":2,\"449\":2,\"454\":2,\"455\":2,\"461\":2,\"464\":2,\"451\":2,\"452\":2,\"457\":2,\"458\":2,\"460\":2,\"450\":3,\"453\":3,\"459\":3,\"463\":3,\"465\":3,\"1027\":3,\"968\":3,\"969\":3}}', '{\"1\":{\"questions\":[{\"questionid\":448,\"questiontype\":1,\"question\":\"我国境内目前已知最早的古人类之一，距今约170万年，发现于云南元谋的是（　）\",\"questionhtml\":[\"元谋人\",\"蓝田人\",\"北京人\",\"山顶洞人\"],\"questionisparent\":0,\"questionanswer\":\"A\",\"questionselecttype\":0,\"points\":[89]},{\"questionid\":449,\"questiontype\":1,\"question\":\"元谋人距今约多少年（　）\",\"questionhtml\":[\"170万年\",\"70万—20万年\",\"3万年\",\"5300年\"],\"questionisparent\":0,\"questionanswer\":\"A\",\"questionselecttype\":0,\"points\":[89]},{\"questionid\":454,\"questiontype\":1,\"question\":\"北京人生活在距今约70万—20万年，其遗址位于（　）\",\"questionhtml\":[\"北京周口店龙骨山\",\"云南元谋县\",\"陕西蓝田\",\"浙江余杭\"],\"questionisparent\":0,\"questionanswer\":\"A\",\"questionselecttype\":0,\"points\":[91]},{\"questionid\":455,\"questiontype\":1,\"question\":\"北京人使用的火是（　）\",\"questionhtml\":[\"天然火\",\"人工取火\",\"钻木取火\",\"击石取火\"],\"questionisparent\":0,\"questionanswer\":\"A\",\"questionselecttype\":0,\"points\":[91]},{\"questionid\":461,\"questiontype\":1,\"question\":\"山顶洞人距今约（　）\",\"questionhtml\":[\"3万年\",\"70万年\",\"170万年\",\"1万年\"],\"questionisparent\":0,\"questionanswer\":\"A\",\"questionselecttype\":0,\"points\":[93]},{\"questionid\":464,\"questiontype\":1,\"question\":\"研究古人类历史和古环境变迁的重要依据是（　）\",\"questionhtml\":[\"化石\",\"神话传说\",\"甲骨卜辞\",\"青铜铭文\"],\"questionisparent\":0,\"questionanswer\":\"A\",\"questionselecttype\":0,\"points\":[94]},{\"questionid\":451,\"questiontype\":1,\"question\":\"亚洲北部迄今所知最古老的直立人是（　）\",\"questionhtml\":[\"蓝田人\",\"元谋人\",\"北京人\",\"山顶洞人\"],\"questionisparent\":0,\"questionanswer\":\"A\",\"questionselecttype\":0,\"points\":[90]},{\"questionid\":452,\"questiontype\":1,\"question\":\"蓝田人在人类进化中属于（　）\",\"questionhtml\":[\"直立人\",\"早期智人\",\"晚期智人\",\"现代人\"],\"questionisparent\":0,\"questionanswer\":\"A\",\"questionselecttype\":0,\"points\":[90]},{\"questionid\":457,\"questiontype\":1,\"question\":\"下列关于周口店北京人遗址地位的说法，正确的是（　）\",\"questionhtml\":[\"是迄今所知世界上内涵最丰富、材料最齐全的直立人遗址之一\",\"是我国已发现年代最早的直立人遗址\",\"是世界上最早使用人工取火的遗址\",\"是我国第一个奴隶制王朝的都城遗址\"],\"questionisparent\":0,\"questionanswer\":\"A\",\"questionselecttype\":0,\"points\":[92]},{\"questionid\":458,\"questiontype\":1,\"question\":\"周口店北京人遗址对研究人类起源的重要意义在于（　）\",\"questionhtml\":[\"是内涵最丰富、材料最齐全的直立人遗址之一\",\"出土了世界上最早的水稻\",\"发现了最早的青铜礼器\",\"保存了最早的宫殿建筑\"],\"questionisparent\":0,\"questionanswer\":\"A\",\"questionselecttype\":0,\"points\":[92]},{\"questionid\":460,\"questiontype\":1,\"question\":\"下列属于山顶洞人生活特点的是（　）\",\"questionhtml\":[\"知道人工取火，掌握磨光和钻孔技术\",\"只会使用天然火，不会取火\",\"使用磨制石器并最早种植水稻\",\"会制造陶器但不会缝制衣服\"],\"questionisparent\":0,\"questionanswer\":\"A\",\"questionselecttype\":0,\"points\":[93]}],\"rowsQuestions\":[]},\"7\":{\"questions\":[{\"questionid\":450,\"questiontype\":7,\"question\":\"元谋人发现于何地？在我国人类起源研究中有何地位？\",\"questionhtml\":[],\"questionisparent\":0,\"questionanswer\":\"发现于云南元谋县。距今约170万年，是我国境内目前已知最早的古人类之一。\",\"questionselecttype\":0,\"points\":[89]},{\"questionid\":453,\"questiontype\":7,\"question\":\"蓝田人在人类进化史上处于什么阶段？\",\"questionhtml\":[],\"questionisparent\":0,\"questionanswer\":\"处于直立人阶段，是亚洲北部迄今所知最古老的直立人。\",\"questionselecttype\":0,\"points\":[90]},{\"questionid\":459,\"questiontype\":7,\"question\":\"为什么说周口店北京人遗址具有重要价值？\",\"questionhtml\":[],\"questionisparent\":0,\"questionanswer\":\"它是迄今所知世界上内涵最丰富、材料最齐全的直立人遗址之一，为研究人类的起源和古人类演化的历史提供了丰富材料，具有重要意义。\",\"questionselecttype\":0,\"points\":[92]},{\"questionid\":463,\"questiontype\":7,\"question\":\"化石对研究人类历史有什么作用？\",\"questionhtml\":[],\"questionisparent\":0,\"questionanswer\":\"化石是研究古人类历史和古环境变迁的重要依据。通过化石可以推断古人类的体质特征、生活年代和生存环境，从而了解人类的起源和演化过程。\",\"questionselecttype\":0,\"points\":[94]},{\"questionid\":465,\"questiontype\":7,\"question\":\"为什么说化石是研究古人类历史的重要依据？\",\"questionhtml\":[],\"questionisparent\":0,\"questionanswer\":\"化石保存了古人类的遗骸和活动遗迹，据此可以推断古人类的体质特征、生活年代和生存环境，从而认识人类的起源与演化。\",\"questionselecttype\":0,\"points\":[94]},{\"questionid\":1027,\"questiontype\":7,\"question\":\"蓝田人与北京人在体质特征上有什么共同点？\",\"questionhtml\":[],\"questionisparent\":0,\"questionanswer\":\"都保留了猿的某些特征，但已经能够直立行走，会制作和使用打制石器；其中北京人的上肢与现代人基本相同，能够用手进行劳动。\",\"questionselecttype\":0,\"points\":[90]}],\"rowsQuestions\":[{\"questionid\":967,\"questiontype\":7,\"question\":\"材料一：在北京人遗址中，考古工作者发现了大量打制石器、成堆的灰烬层、烧骨和烧石，有的灰烬层厚达6米。材料二：北京人遗址出土的动物化石种类繁多，既有鹿、马等食草动物，也有虎、豹等猛兽。请结合材料回答：\",\"questionhtml\":\"[]\",\"questionisparent\":1,\"questionanswer\":\"\",\"questionselecttype\":0,\"points\":[91],\"children\":[{\"questionid\":968,\"questiontype\":7,\"question\":\"材料一中的灰烬层和烧骨说明了什么？用火对北京人的生存有什么意义？\",\"questionhtml\":null,\"questionlevel\":3,\"questionparent\":967,\"questionanswer\":\"说明北京人已经会使用火，并且会长时间保存火种。用火可以烧烤食物、照明、取暖、驱赶野兽，改善了生存条件，增强了人类适应自然的能力，是人类进化过程中的重要标志。\",\"questionselecttype\":0},{\"questionid\":969,\"questiontype\":1,\"question\":\"北京人生活的年代距今约（　）\",\"questionhtml\":[\"70万—20万年\",\"170万年\",\"3万年\",\"1万年\"],\"questionlevel\":1,\"questionparent\":967,\"questionanswer\":\"A\",\"questionselecttype\":0}]}]}}', '{\"448\":\"A\",\"449\":\"A\",\"454\":\"B\",\"455\":\"A\"}', '[]', 1798619488, 1798619488);

-- ----------------------------
-- Table structure for x2_coach_exam_session
-- ----------------------------
DROP TABLE IF EXISTS `x2_coach_exam_session`;
CREATE TABLE `x2_coach_exam_session`  (
  `cesid` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '会话ID',
  `cesattemptid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '考试尝试ID',
  `cesenrollid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '报名ID',
  `cesstageid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '阶段ID',
  `cespaperid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '试卷ID',
  `cespassport` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '通行证',
  `cessessionid` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '会话标识',
  `cesexam` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '考试名称',
  `cesquestions` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL COMMENT '题目快照',
  `cessetting` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL COMMENT '试卷设置快照',
  `cesanswers` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL COMMENT '考生答案',
  `cessigns` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL COMMENT '题目标记',
  `cesstarttime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '开始时间',
  `cesstatus` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT 'answering' COMMENT '状态：answering/finished/abandoned',
  `cestoken` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '会话令牌',
  `cesip` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '开始IP',
  `cesclient` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '开始客户端',
  `cescreatetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '创建时间',
  `cesupdatetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '更新时间',
  PRIMARY KEY (`cesid`) USING BTREE,
  UNIQUE INDEX `uk_cessessionid`(`cessessionid` ASC) USING BTREE,
  INDEX `idx_cesattemptid`(`cesattemptid` ASC) USING BTREE,
  INDEX `idx_cesenroll_stage`(`cesenrollid` ASC, `cesstageid` ASC) USING BTREE,
  INDEX `idx_cespassport`(`cespassport` ASC) USING BTREE,
  INDEX `idx_cesstatus`(`cesstatus` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 12 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = '辅导阶段考试会话' ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of x2_coach_exam_session
-- ----------------------------

-- ----------------------------
-- Table structure for x2_coach_lesson_point
-- ----------------------------
DROP TABLE IF EXISTS `x2_coach_lesson_point`;
CREATE TABLE `x2_coach_lesson_point`  (
  `clpid` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '映射ID',
  `clpcourseid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '原课时ID',
  `clppointid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '考试知识点ID',
  `clpweight` int UNSIGNED NOT NULL DEFAULT 1 COMMENT '权重',
  `clprequired` tinyint UNSIGNED NOT NULL DEFAULT 1 COMMENT '是否必修映射',
  `clpversion` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '映射版本',
  `clpstatus` tinyint UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1启用 0停用',
  `clpcreatetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '创建时间',
  `clpupdatetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '更新时间',
  PRIMARY KEY (`clpid`) USING BTREE,
  UNIQUE INDEX `uk_clpcourse_point_version`(`clpcourseid` ASC, `clppointid` ASC, `clpversion` ASC) USING BTREE,
  INDEX `idx_clppointid`(`clppointid` ASC) USING BTREE,
  INDEX `idx_clpstatus`(`clpstatus` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = '课时与考试知识点映射' ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of x2_coach_lesson_point
-- ----------------------------

-- ----------------------------
-- Table structure for x2_coach_lesson_progress
-- ----------------------------
DROP TABLE IF EXISTS `x2_coach_lesson_progress`;
CREATE TABLE `x2_coach_lesson_progress`  (
  `clspid` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '计划课时进度ID',
  `clspenrollid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '报名ID',
  `clspstageid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '阶段ID',
  `clspcourseid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '原课时ID',
  `clspstatus` tinyint UNSIGNED NOT NULL DEFAULT 0 COMMENT '状态：1已完成 0未完成',
  `clspprogress` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '视频播放位置（秒）',
  `clspfinishtime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '完成时间',
  `clspcourselogid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '全局学习记录ID',
  `clspcreatetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '创建时间',
  `clspupdatetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '更新时间',
  PRIMARY KEY (`clspid`) USING BTREE,
  UNIQUE INDEX `uk_clspenroll_stage_course`(`clspenrollid` ASC, `clspstageid` ASC, `clspcourseid` ASC) USING BTREE,
  INDEX `idx_clspstatus`(`clspstatus` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 9 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = '计划内课时完成进度' ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of x2_coach_lesson_progress
-- ----------------------------
INSERT INTO `x2_coach_lesson_progress` VALUES (7, 3, 3, 8, 0, 0, 0, 0, 1798619164, 1798619164);
INSERT INTO `x2_coach_lesson_progress` VALUES (8, 4, 3, 8, 1, 100, 1798619440, 0, 1798619410, 1798619440);

-- ----------------------------
-- Table structure for x2_coach_project
-- ----------------------------
DROP TABLE IF EXISTS `x2_coach_project`;
CREATE TABLE `x2_coach_project`  (
  `cpid` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '项目ID',
  `cpname` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '项目名称',
  `cpsubjectid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '主考试科目ID',
  `cpcover` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '项目封面',
  `cpintro` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL COMMENT '项目简介',
  `cpgoal` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL COMMENT '学习目标',
  `cpaudience` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '适合人群',
  `cpdays` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '总周期天数',
  `cpversion` int UNSIGNED NOT NULL DEFAULT 1 COMMENT '项目版本',
  `cpstatus` tinyint UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1上架 0下架',
  `cpcreatetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '创建时间',
  `cpupdatetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '更新时间',
  PRIMARY KEY (`cpid`) USING BTREE,
  INDEX `idx_cpstatus`(`cpstatus` ASC) USING BTREE,
  INDEX `idx_cpsubjectid`(`cpsubjectid` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 2 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = '辅导项目模板' ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of x2_coach_project
-- ----------------------------
INSERT INTO `x2_coach_project` VALUES (1, '植物学细胞结构辅导', 1, '', '面向植物学基础的第一阶段辅导，覆盖细胞结构与组织类型。', '掌握植物细胞壁、质体、液泡与组织类型', '植物学初学者', 30, 1, 1, 1797524150, 1797524150);

-- ----------------------------
-- Table structure for x2_coach_project_teacher
-- ----------------------------
DROP TABLE IF EXISTS `x2_coach_project_teacher`;
CREATE TABLE `x2_coach_project_teacher`  (
  `cptid` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '授权ID',
  `cptprojectid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '辅导项目ID',
  `cptuserid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '教师用户ID',
  `cptoperatorid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '授权管理员ID',
  `cptcreatetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '授权时间',
  PRIMARY KEY (`cptid`) USING BTREE,
  UNIQUE INDEX `uk_coach_project_teacher`(`cptprojectid` ASC, `cptuserid` ASC) USING BTREE,
  INDEX `idx_coach_project_teacher_user`(`cptuserid` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 6 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = '辅导项目管理教师' ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of x2_coach_project_teacher
-- ----------------------------

-- ----------------------------
-- Table structure for x2_coach_question_exposure
-- ----------------------------
DROP TABLE IF EXISTS `x2_coach_question_exposure`;
CREATE TABLE `x2_coach_question_exposure`  (
  `cqeid` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '曝光ID',
  `cqeenrollid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '报名ID',
  `cqequestionid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '题目ID',
  `cqelaststageid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '最近阶段ID',
  `cqelastattemptid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '最近考试尝试ID',
  `cqeseencount` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '累计出现次数',
  `cqelastseenat` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '最近出现时间',
  PRIMARY KEY (`cqeid`) USING BTREE,
  UNIQUE INDEX `uk_cqeenroll_question`(`cqeenrollid` ASC, `cqequestionid` ASC) USING BTREE,
  INDEX `idx_cqelastseenat`(`cqelastseenat` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 34 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = '学员题目曝光' ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of x2_coach_question_exposure
-- ----------------------------
INSERT INTO `x2_coach_question_exposure` VALUES (15, 4, 448, 3, 11, 1, 1798619477);
INSERT INTO `x2_coach_question_exposure` VALUES (16, 4, 449, 3, 11, 1, 1798619477);
INSERT INTO `x2_coach_question_exposure` VALUES (17, 4, 454, 3, 11, 1, 1798619477);
INSERT INTO `x2_coach_question_exposure` VALUES (18, 4, 455, 3, 11, 1, 1798619477);
INSERT INTO `x2_coach_question_exposure` VALUES (19, 4, 461, 3, 11, 1, 1798619477);
INSERT INTO `x2_coach_question_exposure` VALUES (20, 4, 464, 3, 11, 1, 1798619477);
INSERT INTO `x2_coach_question_exposure` VALUES (21, 4, 451, 3, 11, 1, 1798619477);
INSERT INTO `x2_coach_question_exposure` VALUES (22, 4, 452, 3, 11, 1, 1798619477);
INSERT INTO `x2_coach_question_exposure` VALUES (23, 4, 457, 3, 11, 1, 1798619477);
INSERT INTO `x2_coach_question_exposure` VALUES (24, 4, 458, 3, 11, 1, 1798619477);
INSERT INTO `x2_coach_question_exposure` VALUES (25, 4, 460, 3, 11, 1, 1798619477);
INSERT INTO `x2_coach_question_exposure` VALUES (26, 4, 450, 3, 11, 1, 1798619477);
INSERT INTO `x2_coach_question_exposure` VALUES (27, 4, 453, 3, 11, 1, 1798619477);
INSERT INTO `x2_coach_question_exposure` VALUES (28, 4, 459, 3, 11, 1, 1798619477);
INSERT INTO `x2_coach_question_exposure` VALUES (29, 4, 463, 3, 11, 1, 1798619477);
INSERT INTO `x2_coach_question_exposure` VALUES (30, 4, 465, 3, 11, 1, 1798619477);
INSERT INTO `x2_coach_question_exposure` VALUES (31, 4, 1027, 3, 11, 1, 1798619477);
INSERT INTO `x2_coach_question_exposure` VALUES (32, 4, 968, 3, 11, 1, 1798619477);
INSERT INTO `x2_coach_question_exposure` VALUES (33, 4, 969, 3, 11, 1, 1798619477);

-- ----------------------------
-- Table structure for x2_coach_stage
-- ----------------------------
DROP TABLE IF EXISTS `x2_coach_stage`;
CREATE TABLE `x2_coach_stage`  (
  `csid` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '阶段ID',
  `csprojectid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '所属项目ID',
  `csname` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '阶段名称',
  `csgoal` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL COMMENT '阶段学习目标',
  `cssequence` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '阶段顺序',
  `csdays` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '阶段时限天数',
  `csallowoverdue` tinyint UNSIGNED NOT NULL DEFAULT 1 COMMENT '逾期后是否允许继续学习',
  `csstatus` tinyint UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1启用 0停用',
  `cscreatetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '创建时间',
  `csupdatetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '更新时间',
  PRIMARY KEY (`csid`) USING BTREE,
  INDEX `idx_csprojectid_sequence`(`csprojectid` ASC, `cssequence` ASC) USING BTREE,
  INDEX `idx_csstatus`(`csstatus` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 4 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = '辅导阶段' ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of x2_coach_stage
-- ----------------------------
INSERT INTO `x2_coach_stage` VALUES (3, 1, '结构入门', '', 1, 7, 0, 1, 1798617594, 1798617594);

-- ----------------------------
-- Table structure for x2_coach_stage_exam
-- ----------------------------
DROP TABLE IF EXISTS `x2_coach_stage_exam`;
CREATE TABLE `x2_coach_stage_exam`  (
  `cseid` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '阶段考试配置ID',
  `csestageid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '阶段ID',
  `csesubjectid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '考试科目ID',
  `csepapermode` tinyint UNSIGNED NOT NULL DEFAULT 1 COMMENT '组卷方式：1手动固定卷 2随机卷',
  `csepaperid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '固定卷试卷ID',
  `csepointset` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL COMMENT '阶段知识点快照',
  `csepointversion` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '知识点快照版本',
  `cseblueprint` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL COMMENT '随机卷蓝图（题型/难度/section配额）',
  `cserequiredpass` int UNSIGNED NOT NULL DEFAULT 2 COMMENT '要求通过次数',
  `csemaxattempts` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '最多考试次数，0不限',
  `csecooldown` int UNSIGNED NOT NULL DEFAULT 10 COMMENT '两次考试冷却分钟',
  `csepassmark` decimal(6, 2) NOT NULL DEFAULT 0.00 COMMENT '阶段及格线，0取试卷默认',
  `cseduration` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '阶段考试时长分钟，0取试卷默认',
  `csestatus` tinyint UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1启用 0停用',
  `csecreatetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '创建时间',
  `cseupdatetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '更新时间',
  PRIMARY KEY (`cseid`) USING BTREE,
  UNIQUE INDEX `uk_csestageid`(`csestageid` ASC) USING BTREE,
  INDEX `idx_csepaperid`(`csepaperid` ASC) USING BTREE,
  INDEX `idx_csestatus`(`csestatus` ASC) USING BTREE,
  INDEX `idx_csesubjectid`(`csesubjectid` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 4 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = '阶段考试配置' ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of x2_coach_stage_exam
-- ----------------------------
INSERT INTO `x2_coach_stage_exam` VALUES (3, 3, 4, 1, 2, '[89,90,91,92,93,94]', 1, NULL, 2, 0, 0, 0.00, 0, 1, 1798617641, 1798619468);

-- ----------------------------
-- Table structure for x2_coach_stage_lesson
-- ----------------------------
DROP TABLE IF EXISTS `x2_coach_stage_lesson`;
CREATE TABLE `x2_coach_stage_lesson`  (
  `cslid` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '阶段课时ID',
  `cslstageid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '阶段ID',
  `cslcourseid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '原课时ID',
  `cslsourcesubjectid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '原课程科目ID',
  `cslsequence` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '阶段内顺序',
  `cslrequired` tinyint UNSIGNED NOT NULL DEFAULT 1 COMMENT '是否必修：1是 0否',
  `csltitle` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '课时标题快照',
  `cslmodule` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '课时类型快照',
  `csltime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '预计学习分钟',
  `cslstatus` tinyint UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：1启用 0停用',
  `cslcreatetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '创建时间',
  `cslupdatetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '更新时间',
  PRIMARY KEY (`cslid`) USING BTREE,
  UNIQUE INDEX `uk_cslstage_course`(`cslstageid` ASC, `cslcourseid` ASC) USING BTREE,
  INDEX `idx_cslstage_sequence`(`cslstageid` ASC, `cslsequence` ASC) USING BTREE,
  INDEX `idx_cslcourseid`(`cslcourseid` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 7 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = '阶段课时编排' ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of x2_coach_stage_lesson
-- ----------------------------
INSERT INTO `x2_coach_stage_lesson` VALUES (6, 3, 8, 2, 1, 1, '内部课程', 'pdf', 0, 1, 1798617803, 1798617803);

-- ----------------------------
-- Table structure for x2_coach_stage_progress
-- ----------------------------
DROP TABLE IF EXISTS `x2_coach_stage_progress`;
CREATE TABLE `x2_coach_stage_progress`  (
  `cspid` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '阶段进度ID',
  `cspenrollid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '报名ID',
  `cspstageid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '阶段ID',
  `csplessoncompleted` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '已完成必修课时数',
  `csplessontotal` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '必修课时总数',
  `csppasscount` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '已通过次数',
  `cspattemptcount` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '已考试次数',
  `cspstatus` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT 'locked' COMMENT '状态：locked/learning/exam_ready/passed/overdue',
  `cspstartedat` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '解锁时间',
  `cspdeadline` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '截止时间',
  `csppassedat` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '通过时间',
  `cspupdatetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '更新时间',
  PRIMARY KEY (`cspid`) USING BTREE,
  UNIQUE INDEX `uk_cspenroll_stage`(`cspenrollid` ASC, `cspstageid` ASC) USING BTREE,
  INDEX `idx_cspstatus`(`cspstatus` ASC) USING BTREE,
  INDEX `idx_cspdeadline`(`cspdeadline` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 7 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = '学员阶段进度' ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of x2_coach_stage_progress
-- ----------------------------
INSERT INTO `x2_coach_stage_progress` VALUES (5, 3, 3, 0, 1, 0, 0, 'learning', 1798619164, 1799223964, 0, 1798619164);
INSERT INTO `x2_coach_stage_progress` VALUES (6, 4, 3, 1, 1, 0, 1, 'exam_ready', 1798619410, 1799224210, 0, 1798619477);

-- ----------------------------
-- Table structure for x2_content
-- ----------------------------
DROP TABLE IF EXISTS `x2_content`;
CREATE TABLE `x2_content`  (
  `contentid` int NOT NULL AUTO_INCREMENT,
  `contentcatid` int NOT NULL DEFAULT 0,
  `contentmoduleid` int NOT NULL DEFAULT 0,
  `contentuserid` int NOT NULL DEFAULT 0,
  `contentusername` varchar(48) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `contentmodifier` varchar(48) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `contenttitle` varchar(240) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `contenttags` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `contentkeywords` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `contentthumb` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `contentlink` varchar(240) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `contentinputtime` int NOT NULL DEFAULT 0,
  `contentmodifytime` int NOT NULL DEFAULT 0,
  `contentsequence` int NOT NULL DEFAULT 0,
  `contentdescribe` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `contentinfo` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `contentstatus` int NOT NULL DEFAULT 0,
  `contenttemplate` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `contenttext` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `contentview` int NULL DEFAULT NULL,
  PRIMARY KEY (`contentid`) USING BTREE,
  INDEX `contentuserid`(`contentuserid` ASC, `contentinputtime` ASC, `contentmodifytime` ASC, `contentsequence` ASC) USING BTREE,
  INDEX `contentmoduleid`(`contentmoduleid` ASC) USING BTREE,
  INDEX `contentcatid`(`contentcatid` ASC) USING BTREE,
  INDEX `contentstatus`(`contentstatus` ASC) USING BTREE,
  INDEX `contenttags`(`contenttags` ASC) USING BTREE,
  FULLTEXT INDEX `contentkeywords`(`contentkeywords`)
) ENGINE = InnoDB AUTO_INCREMENT = 3 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_content
-- ----------------------------
INSERT INTO `x2_content` VALUES (2, 1, 0, 1, 'peadmin', '', '阿瑟东撒的飒飒打撒', '撒旦撒旦', '', '', '', 1791598812, 0, 0, '', '', 1, '', '<p>阿斯顿萨达萨达萨达萨达萨达打撒</p>', 26);

-- ----------------------------
-- Table structure for x2_content_category
-- ----------------------------
DROP TABLE IF EXISTS `x2_content_category`;
CREATE TABLE `x2_content_category`  (
  `catid` int NOT NULL AUTO_INCREMENT,
  `catlite` int NOT NULL DEFAULT 0,
  `catname` varchar(240) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `catthumb` varchar(240) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `caturl` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `catuseurl` int NOT NULL DEFAULT 0,
  `catparent` int NULL DEFAULT 0,
  `catdes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  PRIMARY KEY (`catid`) USING BTREE,
  INDEX `catlite`(`catlite` ASC, `catparent` ASC) USING BTREE,
  INDEX `catuseurl`(`catuseurl` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 3 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_content_category
-- ----------------------------

-- ----------------------------
-- Table structure for x2_course
-- ----------------------------
DROP TABLE IF EXISTS `x2_course`;
CREATE TABLE `x2_course`  (
  `courseid` int NOT NULL AUTO_INCREMENT,
  `coursetitle` varchar(240) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  `coursemodule` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  `coursecsid` int NULL DEFAULT NULL,
  `coursedirid` int NULL DEFAULT NULL,
  `coursethumb` varchar(240) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  `courseuserid` int NULL DEFAULT NULL,
  `courseinputtime` int NULL DEFAULT NULL,
  `coursemodifytime` int NULL DEFAULT NULL,
  `coursesequence` int NULL DEFAULT NULL,
  `coursedescribe` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL,
  `coursepath` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `coursepasstime` int NOT NULL,
  PRIMARY KEY (`courseid`) USING BTREE,
  INDEX `coursemodule`(`coursemodule` ASC) USING BTREE,
  INDEX `coursecsid`(`coursecsid` ASC) USING BTREE,
  INDEX `coursedirid`(`coursedirid` ASC) USING BTREE,
  INDEX `coursesequence`(`coursesequence` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 9 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_course
-- ----------------------------
INSERT INTO `x2_course` VALUES (8, '内部课程', 'pdf', 2, 0, '', 1, 1798594377, 1798594377, 0, '', 'storage/attach/public/20261230/8e4c8db5f40294b0627284b466177e40.pdf', 0);

-- ----------------------------
-- Table structure for x2_course_category
-- ----------------------------
DROP TABLE IF EXISTS `x2_course_category`;
CREATE TABLE `x2_course_category`  (
  `catid` int NOT NULL AUTO_INCREMENT,
  `catname` varchar(240) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `catthumb` varchar(240) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `catparent` int NULL DEFAULT 0,
  `catlite` int NOT NULL DEFAULT 0,
  `caturl` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `catuseurl` int NOT NULL DEFAULT 0,
  `catdes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  PRIMARY KEY (`catid`) USING BTREE,
  INDEX `catlite`(`catlite` ASC, `catparent` ASC) USING BTREE,
  INDEX `catuseurl`(`catuseurl` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 9 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_course_category
-- ----------------------------
INSERT INTO `x2_course_category` VALUES (8, '编程学习', '', 0, 0, '', 0, '');

-- ----------------------------
-- Table structure for x2_course_log
-- ----------------------------
DROP TABLE IF EXISTS `x2_course_log`;
CREATE TABLE `x2_course_log`  (
  `logid` int NOT NULL AUTO_INCREMENT,
  `logpassport` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT '0',
  `logplanid` int NOT NULL,
  `logcourseid` int NULL DEFAULT 0,
  `logtime` int NULL DEFAULT 0,
  `logstatus` int NULL DEFAULT NULL,
  `logendtime` int NULL DEFAULT NULL,
  `logprogress` int NULL DEFAULT NULL,
  `logfaces` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL,
  PRIMARY KEY (`logid`) USING BTREE,
  INDEX `loguserid`(`logpassport` ASC, `logcourseid` ASC) USING BTREE,
  INDEX `logtime`(`logtime` ASC) USING BTREE,
  INDEX `logplanid`(`logplanid` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 9 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_course_log
-- ----------------------------
INSERT INTO `x2_course_log` VALUES (8, '0025896gd42safx0001', 0, 8, 1798595503, 1, 0, 0, NULL);

-- ----------------------------
-- Table structure for x2_course_member
-- ----------------------------
DROP TABLE IF EXISTS `x2_course_member`;
CREATE TABLE `x2_course_member`  (
  `cmid` int NOT NULL AUTO_INCREMENT,
  `cmpassport` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  `cmcsid` int NULL DEFAULT NULL,
  `cmstarttime` int NULL DEFAULT NULL,
  `cmendtime` int NULL DEFAULT NULL,
  PRIMARY KEY (`cmid`) USING BTREE,
  INDEX `cmpassport`(`cmpassport` ASC) USING BTREE,
  INDEX `cmcsid`(`cmcsid` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 5 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_course_member
-- ----------------------------
INSERT INTO `x2_course_member` VALUES (4, '0025896gd42safx0001', 2, 1798596049, 1801188049);

-- ----------------------------
-- Table structure for x2_course_price
-- ----------------------------
DROP TABLE IF EXISTS `x2_course_price`;
CREATE TABLE `x2_course_price`  (
  `cpid` int NOT NULL AUTO_INCREMENT,
  `cpcsid` int NULL DEFAULT NULL,
  `cpdays` int NULL DEFAULT NULL,
  `cpamount` int NULL DEFAULT NULL,
  PRIMARY KEY (`cpid`) USING BTREE,
  INDEX `cpcsid`(`cpcsid` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 3 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_course_price
-- ----------------------------
INSERT INTO `x2_course_price` VALUES (2, 2, 30, 30);

-- ----------------------------
-- Table structure for x2_course_progress
-- ----------------------------
DROP TABLE IF EXISTS `x2_course_progress`;
CREATE TABLE `x2_course_progress`  (
  `cpid` int NOT NULL AUTO_INCREMENT,
  `cppassport` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  `cpcsid` int NULL DEFAULT NULL,
  `cpstatus` int NULL DEFAULT NULL,
  PRIMARY KEY (`cpid`) USING BTREE,
  INDEX `cppassport`(`cppassport` ASC) USING BTREE,
  INDEX `cpcsid`(`cpcsid` ASC) USING BTREE,
  INDEX `cpstatus`(`cpstatus` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 10 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_course_progress
-- ----------------------------

-- ----------------------------
-- Table structure for x2_course_session
-- ----------------------------
DROP TABLE IF EXISTS `x2_course_session`;
CREATE TABLE `x2_course_session`  (
  `csnid` int NOT NULL AUTO_INCREMENT,
  `csnpassport` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  `csncsid` int NULL DEFAULT NULL,
  `csnfadtime` int NULL DEFAULT NULL,
  PRIMARY KEY (`csnid`) USING BTREE,
  UNIQUE INDEX `csnpassport`(`csnpassport` ASC) USING BTREE,
  INDEX `csncsid`(`csncsid` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 4 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_course_session
-- ----------------------------
INSERT INTO `x2_course_session` VALUES (3, '0025896gd42safx0001', 2, 0);

-- ----------------------------
-- Table structure for x2_course_subject
-- ----------------------------
DROP TABLE IF EXISTS `x2_course_subject`;
CREATE TABLE `x2_course_subject`  (
  `csid` int NOT NULL AUTO_INCREMENT,
  `cstitle` varchar(240) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT '',
  `cscatid` int NULL DEFAULT NULL,
  `csuserid` int NULL DEFAULT 0,
  `cstime` int NULL DEFAULT 0,
  `csthumb` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT '',
  `cssequence` int NULL DEFAULT NULL,
  `csnumber` tinyint(1) NULL DEFAULT NULL,
  `csprogress` tinyint(1) NULL DEFAULT NULL,
  `csfacetime` int NULL DEFAULT NULL,
  `csdescribe` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL,
  `cstext` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL,
  PRIMARY KEY (`csid`) USING BTREE,
  INDEX `csbasicid`(`cstime` ASC) USING BTREE,
  INDEX `cscatid`(`cscatid` ASC) USING BTREE,
  INDEX `cuserid`(`csuserid` ASC) USING BTREE,
  INDEX `cssequence`(`cssequence` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 3 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_course_subject
-- ----------------------------
INSERT INTO `x2_course_subject` VALUES (2, 'Rust编程', 8, 1, 1798594351, '/phpemsvue/index.php/attach/app/download/index?key=6f86ba8537436ab2803096c26d1a4732', 0, 0, 0, 0, '', '');

-- ----------------------------
-- Table structure for x2_demo_note
-- ----------------------------
DROP TABLE IF EXISTS `x2_demo_note`;
CREATE TABLE `x2_demo_note`  (
  `noteid` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键',
  `notetitle` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT '' COMMENT '标题',
  `notecontent` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NULL COMMENT '内容',
  `noteplugin` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT 'demo' COMMENT '所属插件',
  `notetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '创建时间',
  PRIMARY KEY (`noteid`) USING BTREE,
  INDEX `idx_plugin_time`(`noteplugin` ASC, `notetime` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci COMMENT = '示例插件便签表' ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of x2_demo_note
-- ----------------------------

-- ----------------------------
-- Table structure for x2_discuss_audit
-- ----------------------------
DROP TABLE IF EXISTS `x2_discuss_audit`;
CREATE TABLE `x2_discuss_audit`  (
  `auditid` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '审核记录主键',
  `auditpostid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '留言ID',
  `auditadminid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '审核人ID',
  `auditaction` tinyint UNSIGNED NOT NULL DEFAULT 0 COMMENT '1通过 2拒绝 3删除',
  `auditnote` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '审核备注',
  `audittime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '审核时间',
  PRIMARY KEY (`auditid`) USING BTREE,
  INDEX `idx_post_time`(`auditpostid` ASC, `audittime` ASC) USING BTREE,
  INDEX `idx_admin_time`(`auditadminid` ASC, `audittime` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 6 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = '课后练习讨论审核记录' ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of x2_discuss_audit
-- ----------------------------

-- ----------------------------
-- Table structure for x2_discuss_post
-- ----------------------------
DROP TABLE IF EXISTS `x2_discuss_post`;
CREATE TABLE `x2_discuss_post`  (
  `discussid` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '留言主键',
  `discussbasicid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '考场ID',
  `discussquestionid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '题目ID',
  `discusspointid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '知识点ID',
  `discussuserid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '留言用户ID',
  `discussparentid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '父留言ID，0为一级留言',
  `discusscontent` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL COMMENT '留言正文',
  `discussstatus` tinyint UNSIGNED NOT NULL DEFAULT 0 COMMENT '0待审核 1已通过 2已拒绝 3已删除',
  `discussaudituserid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '审核人ID',
  `discussaudittime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '审核时间',
  `discussauditnote` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '审核备注/拒绝原因',
  `discussip` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '留言IP，用于审核追溯',
  `discussua` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT 'User-Agent，用于审核追溯',
  `discusscreatetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '创建时间',
  `discussupdatetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '更新时间',
  `discussdeletetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '作者删除时间',
  PRIMARY KEY (`discussid`) USING BTREE,
  INDEX `idx_question_status_time`(`discussbasicid` ASC, `discussquestionid` ASC, `discussstatus` ASC, `discussparentid` ASC, `discusscreatetime` ASC) USING BTREE,
  INDEX `idx_user_time`(`discussuserid` ASC, `discusscreatetime` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 8 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = '课后练习讨论留言' ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of x2_discuss_post
-- ----------------------------

-- ----------------------------
-- Table structure for x2_exam_answer
-- ----------------------------
DROP TABLE IF EXISTS `x2_exam_answer`;
CREATE TABLE `x2_exam_answer`  (
  `eanswerid` int NOT NULL AUTO_INCREMENT COMMENT '主键',
  `eansweruserid` int NOT NULL COMMENT '用户ID',
  `eanswerbasicid` int NOT NULL COMMENT '考场/科目ID',
  `eanswerpointid` int NOT NULL COMMENT '知识点ID',
  `eanswerquestionid` int NOT NULL COMMENT '题目ID',
  `eanswermaterialid` int NOT NULL DEFAULT 0 COMMENT '材料题父题ID，0表示无材料',
  `eanswerlasttext` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL COMMENT '最近一次作答内容：选择题存选项字母，主观题存原文或自评值',
  `eanswerlastcorrect` tinyint NULL DEFAULT NULL COMMENT '最近一次判定：1正确、0错误、NULL未判定',
  `eanswerfirstcorrect` tinyint NULL DEFAULT NULL COMMENT '第一次判定：1正确、0错误、NULL未判定',
  `eanswertimes` int NOT NULL DEFAULT 0 COMMENT '累计作答次数',
  `eanswerrightcount` int NOT NULL DEFAULT 0 COMMENT '累计判定正确次数',
  `eanswerwrongcount` int NOT NULL DEFAULT 0 COMMENT '累计判定错误次数',
  `eanswerfirsttime` int NOT NULL DEFAULT 0 COMMENT '首次作答时间',
  `eanswerlasttime` int NOT NULL DEFAULT 0 COMMENT '最后作答时间',
  PRIMARY KEY (`eanswerid`) USING BTREE,
  UNIQUE INDEX `uk_answer_user_basic_point_question`(`eansweruserid` ASC, `eanswerbasicid` ASC, `eanswerpointid` ASC, `eanswerquestionid` ASC) USING BTREE,
  INDEX `idx_answer_user_basic_result`(`eansweruserid` ASC, `eanswerbasicid` ASC, `eanswerlastcorrect` ASC, `eanswerlasttime` ASC) USING BTREE,
  INDEX `idx_answer_basic_point`(`eanswerbasicid` ASC, `eanswerpointid` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 33 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = '练习答题明细' ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_exam_answer
-- ----------------------------
INSERT INTO `x2_exam_answer` VALUES (25, 1, 1, 89, 448, 0, 'A', 1, 1, 1, 1, 0, 1798198963, 1798198963);
INSERT INTO `x2_exam_answer` VALUES (26, 1, 1, 89, 449, 0, 'A', 1, 1, 1, 1, 0, 1798198967, 1798198967);
INSERT INTO `x2_exam_answer` VALUES (27, 1, 1, 89, 450, 0, '', NULL, NULL, 1, 0, 0, 1798198971, 1798198971);
INSERT INTO `x2_exam_answer` VALUES (28, 1, 1, 90, 451, 0, 'A', 1, 1, 1, 1, 0, 1798202961, 1798202961);
INSERT INTO `x2_exam_answer` VALUES (29, 1, 1, 90, 452, 0, 'B', 0, 0, 1, 0, 1, 1798202968, 1798202968);
INSERT INTO `x2_exam_answer` VALUES (30, 1, 1, 90, 453, 0, 'A', NULL, NULL, 1, 0, 0, 1798202977, 1798202977);
INSERT INTO `x2_exam_answer` VALUES (31, 1, 1, 90, 1027, 0, 'A', NULL, NULL, 1, 0, 0, 1798202987, 1798202987);
INSERT INTO `x2_exam_answer` VALUES (32, 1, 1, 91, 454, 0, 'B', 0, 0, 1, 0, 1, 1798290718, 1798290718);

-- ----------------------------
-- Table structure for x2_exam_basic
-- ----------------------------
DROP TABLE IF EXISTS `x2_exam_basic`;
CREATE TABLE `x2_exam_basic`  (
  `basicid` int NOT NULL AUTO_INCREMENT,
  `basic` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `basiccatid` int NULL DEFAULT NULL,
  `basicsubjectid` int NOT NULL DEFAULT 0,
  `basicnumber` int NULL DEFAULT NULL,
  `basicfacetime` int NULL DEFAULT NULL,
  `basicpoint` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `basicexam` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `basicthumb` varchar(240) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `basicdescribe` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `basictext` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL,
  PRIMARY KEY (`basicid`) USING BTREE,
  INDEX `basicsubjectid`(`basicsubjectid` ASC) USING BTREE,
  INDEX `basiccatid`(`basiccatid` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 2 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_exam_basic
-- ----------------------------
INSERT INTO `x2_exam_basic` VALUES (1, '七年级历史', 2, 4, 4, 0, '{\"21\":[\"89\",\"90\",\"91\",\"92\",\"93\",\"94\",\"95\"],\"22\":[\"96\",\"97\",\"98\",\"99\",\"100\",\"101\",\"102\",\"103\",\"104\"],\"23\":[\"105\",\"106\",\"107\",\"108\",\"109\",\"110\",\"111\",\"112\",\"113\"],\"24\":[\"114\",\"115\",\"116\",\"117\",\"118\",\"119\",\"120\",\"121\",\"122\",\"123\",\"124\",\"125\"],\"25\":[\"126\",\"127\",\"128\",\"129\",\"130\",\"131\",\"132\",\"133\"],\"26\":[\"134\",\"135\",\"136\",\"137\",\"138\",\"139\",\"140\",\"141\",\"142\",\"143\",\"144\",\"145\"],\"27\":[\"146\",\"147\",\"148\",\"149\",\"150\",\"151\",\"152\"],\"28\":[\"153\",\"154\",\"155\",\"156\",\"157\",\"158\",\"159\",\"160\",\"161\",\"162\",\"163\",\"164\",\"165\"],\"29\":[\"166\",\"167\",\"168\",\"169\",\"170\",\"171\",\"172\",\"173\"],\"30\":[\"174\",\"175\",\"176\",\"177\",\"178\",\"179\",\"180\",\"181\",\"182\",\"183\"],\"31\":[\"184\",\"185\",\"186\",\"187\",\"188\",\"189\",\"190\",\"191\"],\"32\":[\"192\",\"193\",\"194\",\"195\",\"196\",\"197\",\"198\",\"199\",\"200\"],\"33\":[\"201\",\"202\",\"203\",\"204\",\"205\",\"206\",\"207\",\"208\",\"209\"],\"34\":[\"210\",\"211\",\"212\",\"213\",\"214\",\"215\",\"216\",\"217\",\"218\",\"219\"],\"35\":[\"220\",\"221\",\"222\",\"223\",\"224\",\"225\",\"226\",\"227\"],\"36\":[\"228\",\"229\",\"230\",\"231\",\"232\",\"233\"],\"37\":[\"234\",\"235\",\"236\",\"237\",\"238\",\"239\"],\"38\":[\"240\",\"241\",\"242\",\"243\",\"244\",\"245\",\"246\"],\"39\":[\"247\",\"248\",\"249\",\"250\",\"251\",\"252\",\"253\",\"254\"],\"40\":[\"255\",\"256\",\"257\",\"258\",\"259\",\"260\",\"261\"]}', '{\"rulemodel\":0,\"model\":0,\"changesequence\":0,\"auto\":[\"2\"],\"autotemplate\":\"1\",\"self\":[\"2\"],\"selftemplate\":\"0\",\"selectrule\":0,\"fullsubmit\":0,\"unjointime\":\"0\",\"examnumber\":\"0\",\"screennumber\":\"0\",\"notviewscore\":0}', 'storage/attach/public/20260720/6f1fa7eca89ecdc9e24b01186f1a11bb.png', '历史', '');

-- ----------------------------
-- Table structure for x2_exam_category
-- ----------------------------
DROP TABLE IF EXISTS `x2_exam_category`;
CREATE TABLE `x2_exam_category`  (
  `catid` int NOT NULL AUTO_INCREMENT,
  `catlite` int NOT NULL DEFAULT 0,
  `catname` varchar(240) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `catthumb` varchar(240) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `caturl` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `catuseurl` int NOT NULL DEFAULT 0,
  `catparent` int NULL DEFAULT 0,
  `catdes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  PRIMARY KEY (`catid`) USING BTREE,
  INDEX `catlite`(`catlite` ASC, `catparent` ASC) USING BTREE,
  INDEX `catuseurl`(`catuseurl` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 3 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_exam_category
-- ----------------------------
INSERT INTO `x2_exam_category` VALUES (1, 0, '主科', '', '', 0, 0, '');
INSERT INTO `x2_exam_category` VALUES (2, 1, '小四门', '', '', 0, 0, '');

-- ----------------------------
-- Table structure for x2_exam_exercise
-- ----------------------------
DROP TABLE IF EXISTS `x2_exam_exercise`;
CREATE TABLE `x2_exam_exercise`  (
  `exerid` int NOT NULL AUTO_INCREMENT,
  `exeruserid` int NOT NULL,
  `exerplanid` int NULL DEFAULT NULL,
  `exerbasicid` int NOT NULL,
  `exerpointid` int NOT NULL,
  `exernumber` int NOT NULL,
  `exerqutype` int NOT NULL,
  PRIMARY KEY (`exerid`) USING BTREE,
  INDEX `exeruserid`(`exeruserid` ASC) USING BTREE,
  INDEX `exerbasicid`(`exerbasicid` ASC) USING BTREE,
  INDEX `exerknowsid`(`exerpointid` ASC) USING BTREE,
  INDEX `exerplanid`(`exerplanid` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 23 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_exam_exercise
-- ----------------------------
INSERT INTO `x2_exam_exercise` VALUES (20, 1, 0, 1, 89, 3, 0);
INSERT INTO `x2_exam_exercise` VALUES (21, 1, 0, 1, 90, 4, 0);
INSERT INTO `x2_exam_exercise` VALUES (22, 1, 0, 1, 91, 2, 0);

-- ----------------------------
-- Table structure for x2_exam_favor
-- ----------------------------
DROP TABLE IF EXISTS `x2_exam_favor`;
CREATE TABLE `x2_exam_favor`  (
  `favorid` int NOT NULL AUTO_INCREMENT,
  `favorpassport` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '0',
  `favorsubjectid` int NOT NULL DEFAULT 0,
  `favorquestionid` int NOT NULL DEFAULT 0,
  `favortime` int NOT NULL DEFAULT 0,
  PRIMARY KEY (`favorid`) USING BTREE,
  INDEX `favoruserid`(`favorpassport` ASC, `favorquestionid` ASC, `favortime` ASC) USING BTREE,
  INDEX `favorsubjectid`(`favorsubjectid` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 9 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_exam_favor
-- ----------------------------
INSERT INTO `x2_exam_favor` VALUES (7, '0025896gd42safx0001', 4, 454, 1798290731);
INSERT INTO `x2_exam_favor` VALUES (8, '0025896gd42safx0001', 4, 455, 1798290733);

-- ----------------------------
-- Table structure for x2_exam_feedback
-- ----------------------------
DROP TABLE IF EXISTS `x2_exam_feedback`;
CREATE TABLE `x2_exam_feedback`  (
  `fbid` int NOT NULL AUTO_INCREMENT,
  `fbquestionid` int NOT NULL,
  `fbtype` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `fbcontent` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `fbuserid` int NOT NULL,
  `fbtime` int NOT NULL,
  `fbstatus` tinyint NOT NULL,
  `fbdoneuserid` int NOT NULL,
  `fbdonetime` int NOT NULL,
  PRIMARY KEY (`fbid`) USING BTREE,
  INDEX `fbquestionid`(`fbquestionid` ASC, `fbuserid` ASC) USING BTREE,
  INDEX `fbtype`(`fbtype` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 3 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_exam_feedback
-- ----------------------------

-- ----------------------------
-- Table structure for x2_exam_history
-- ----------------------------
DROP TABLE IF EXISTS `x2_exam_history`;
CREATE TABLE `x2_exam_history`  (
  `ehid` int NOT NULL AUTO_INCREMENT,
  `ehplanid` int NOT NULL,
  `ehpaperid` int NOT NULL DEFAULT 0,
  `ehexam` varchar(240) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `ehtype` int NOT NULL DEFAULT 0,
  `ehbasicid` int NOT NULL DEFAULT 0,
  `ehtime` int NOT NULL DEFAULT 0,
  `ehscore` decimal(10, 2) NOT NULL DEFAULT 0.00,
  `ehpassport` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `ehstarttime` int NOT NULL DEFAULT 0,
  `ehendtime` int NOT NULL,
  `ehstatus` int NOT NULL DEFAULT 1,
  `ehdecide` int NOT NULL DEFAULT 0,
  `ehneedresit` tinyint NOT NULL,
  `ehispass` tinyint NULL DEFAULT NULL,
  `ehteacher` varchar(72) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  `ehdecidetime` int NULL DEFAULT NULL,
  `ehstats` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL,
  `ehstartip` varchar(72) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  `ehendip` varchar(72) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  `ehstartclient` varchar(72) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  `ehendclient` varchar(72) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  PRIMARY KEY (`ehid`) USING BTREE,
  INDEX `ehtype`(`ehtype` ASC, `ehbasicid` ASC, `ehtime` ASC) USING BTREE,
  INDEX `ehdecide`(`ehdecide` ASC) USING BTREE,
  INDEX `ehexamid`(`ehpaperid` ASC) USING BTREE,
  INDEX `ehneedresit`(`ehneedresit` ASC) USING BTREE,
  INDEX `ehispass`(`ehispass` ASC) USING BTREE,
  INDEX `ehplanid`(`ehplanid` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 27 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_exam_history
-- ----------------------------

-- ----------------------------
-- Table structure for x2_exam_history_detail
-- ----------------------------
DROP TABLE IF EXISTS `x2_exam_history_detail`;
CREATE TABLE `x2_exam_history_detail`  (
  `ehdid` int NOT NULL AUTO_INCREMENT,
  `ehdehid` int NULL DEFAULT NULL,
  `ehdscores` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL,
  `ehdsetting` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL,
  `ehdquestion` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL,
  `ehdanswer` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL,
  `ehdfacelist` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL,
  `ehdtimes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL,
  PRIMARY KEY (`ehdid`) USING BTREE,
  UNIQUE INDEX `ehdehid`(`ehdehid` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 27 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_exam_history_detail
-- ----------------------------

-- ----------------------------
-- Table structure for x2_exam_history_log
-- ----------------------------
DROP TABLE IF EXISTS `x2_exam_history_log`;
CREATE TABLE `x2_exam_history_log`  (
  `ehlid` int NOT NULL AUTO_INCREMENT,
  `ehlehid` int NULL DEFAULT NULL,
  `ehlusername` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  `ehltype` int NULL DEFAULT NULL,
  `ehlinfo` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL,
  `ehltime` int NULL DEFAULT NULL,
  PRIMARY KEY (`ehlid`) USING BTREE,
  INDEX `ehlusername`(`ehlusername` ASC) USING BTREE,
  INDEX `ehltype`(`ehltype` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_exam_history_log
-- ----------------------------

-- ----------------------------
-- Table structure for x2_exam_member
-- ----------------------------
DROP TABLE IF EXISTS `x2_exam_member`;
CREATE TABLE `x2_exam_member`  (
  `emid` int NOT NULL AUTO_INCREMENT,
  `empassport` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  `embasicid` int NULL DEFAULT NULL,
  `emstarttime` int NULL DEFAULT NULL,
  `emendtime` int NULL DEFAULT NULL,
  PRIMARY KEY (`emid`) USING BTREE,
  INDEX `empassport`(`empassport` ASC) USING BTREE,
  INDEX `embasicid`(`embasicid` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 5 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_exam_member
-- ----------------------------
INSERT INTO `x2_exam_member` VALUES (1, '0025896gd42safx0001', 1, 1784558436, 1816094436);
INSERT INTO `x2_exam_member` VALUES (2, '0045c699d234336630dd18e4', 1, 1789910162, 1792598400);
INSERT INTO `x2_exam_member` VALUES (3, '0020024bd46bef7c597f8475', 1, 1795876316, 1827412316);
INSERT INTO `x2_exam_member` VALUES (4, '00000d69ad4e72d9e9801269', 1, 1797519523, 1829055523);

-- ----------------------------
-- Table structure for x2_exam_paper
-- ----------------------------
DROP TABLE IF EXISTS `x2_exam_paper`;
CREATE TABLE `x2_exam_paper`  (
  `examid` int NOT NULL AUTO_INCREMENT,
  `examsubject` int NOT NULL DEFAULT 0,
  `exam` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `examtotalscore` int NULL DEFAULT NULL,
  `examtotaltime` int NULL DEFAULT NULL,
  `exampassmark` decimal(10, 2) NULL DEFAULT NULL,
  `examscalemodel` tinyint NULL DEFAULT NULL,
  `examsetting` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `examquestions` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `examscore` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `examstatus` int NOT NULL DEFAULT 0,
  `examtype` int NOT NULL DEFAULT 0,
  `examauthorid` int NOT NULL DEFAULT 0,
  `examauthor` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `examtime` int NOT NULL DEFAULT 0,
  `examkeyword` varchar(240) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `examdecide` int NOT NULL DEFAULT 0,
  PRIMARY KEY (`examid`) USING BTREE,
  INDEX `examstatus`(`examstatus` ASC) USING BTREE,
  INDEX `examtype`(`examtype` ASC, `examauthorid` ASC) USING BTREE,
  INDEX `examtime`(`examtime` ASC) USING BTREE,
  INDEX `examsubject`(`examsubject` ASC) USING BTREE,
  INDEX `examdecide`(`examdecide` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 3 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_exam_paper
-- ----------------------------
INSERT INTO `x2_exam_paper` VALUES (2, 4, '历史七上复习', 100, 60, 60.00, 0, '{\"lite\":[1,7],\"questionTypes\":{\"1\":{\"number\":\"20\",\"score\":\"2\",\"describe\":\"\",\"easyNumber\":\"8\",\"middleNumber\":\"10\",\"hardNumber\":\"2\"},\"7\":{\"number\":\"20\",\"score\":\"3\",\"describe\":\"\",\"easyNumber\":\"8\",\"middleNumber\":\"8\",\"hardNumber\":\"4\"}},\"examScale\":[],\"shuffleOptions\":0}', '{\"1\":{\"questions\":[],\"rowsquestions\":[]},\"7\":{\"questions\":[],\"rowsquestions\":[]}}', '', 0, 1, 0, 'peadmin', 1798198719, '', 0);

-- ----------------------------
-- Table structure for x2_exam_paper_session
-- ----------------------------
DROP TABLE IF EXISTS `x2_exam_paper_session`;
CREATE TABLE `x2_exam_paper_session`  (
  `esid` int NOT NULL AUTO_INCREMENT,
  `examsessionid` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `examsessionplanid` int NOT NULL,
  `examsessionpassport` varchar(48) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '0',
  `examsession` varchar(240) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `examsessionsetting` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `examsessionsign` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `examsessionbasicid` int NOT NULL DEFAULT 0,
  `examsessiontype` int NOT NULL,
  `examsessionpaperid` int UNSIGNED NOT NULL,
  `examsessionquestion` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `examsessionuseranswer` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `examsessionstarttime` int NOT NULL DEFAULT 0,
  `examsessiontime` int NOT NULL DEFAULT 0,
  `examsessiontimelist` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `examsessiontoken` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL COMMENT '答题会话token（HMAC-SHA256 hex）',
  `examsessionfacelist` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL,
  `examsessionip` varchar(72) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  `examsessionclient` varchar(72) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  PRIMARY KEY (`esid`) USING BTREE,
  UNIQUE INDEX `examsessionhandle`(`examsessionplanid` ASC, `examsessionpassport` ASC, `examsessionbasicid` ASC, `examsessiontype` ASC) USING BTREE,
  UNIQUE INDEX `examsessionid`(`examsessionid` ASC) USING BTREE,
  INDEX `examsessionstarttime`(`examsessionstarttime` ASC) USING BTREE,
  INDEX `examsessiontype`(`examsessiontype` ASC) USING BTREE,
  INDEX `examsessionkey`(`examsessionpaperid` ASC) USING BTREE,
  INDEX `examsessionbasic`(`examsessionbasicid` ASC) USING BTREE,
  INDEX `examsessionpassport`(`examsessionpassport` ASC) USING BTREE,
  INDEX `examsessiontoken`(`examsessiontoken` ASC) USING BTREE,
  INDEX `examsessionplanid`(`examsessionplanid` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 35 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_exam_paper_session
-- ----------------------------

-- ----------------------------
-- Table structure for x2_exam_point
-- ----------------------------
DROP TABLE IF EXISTS `x2_exam_point`;
CREATE TABLE `x2_exam_point`  (
  `pointid` int NOT NULL AUTO_INCREMENT,
  `point` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `pointsectionid` int NOT NULL DEFAULT 0,
  `pointdescribe` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `pointstatus` int NOT NULL DEFAULT 1,
  `pointsequence` int NOT NULL,
  `pointnumber` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `pointquestions` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  PRIMARY KEY (`pointid`) USING BTREE,
  INDEX `pointstatus`(`pointstatus` ASC) USING BTREE,
  INDEX `pointsequence`(`pointsequence` ASC) USING BTREE,
  INDEX `pointsectionid`(`pointsectionid` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 262 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_exam_point
-- ----------------------------
INSERT INTO `x2_exam_point` VALUES (89, '元谋人', 21, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[448,449]},\"7\":{\"2\":[450]}}');
INSERT INTO `x2_exam_point` VALUES (90, '蓝田人', 21, '', 1, 0, '{\"1\":2,\"7\":2}', '{\"1\":{\"2\":[451,452]},\"7\":{\"2\":[453,1027]}}');
INSERT INTO `x2_exam_point` VALUES (91, '北京人', 21, '', 1, 0, '{\"1\":2,\"7\":3}', '{\"1\":{\"1\":[454,455]},\"7\":{\"2\":[456,967]}}');
INSERT INTO `x2_exam_point` VALUES (92, '北京人遗址的地位', 21, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[457,458]},\"7\":{\"2\":[459]}}');
INSERT INTO `x2_exam_point` VALUES (93, '山顶洞人', 21, '', 1, 0, '{\"1\":2,\"7\":2}', '{\"1\":{\"2\":[460],\"1\":[461]},\"7\":{\"2\":[462,1028]}}');
INSERT INTO `x2_exam_point` VALUES (94, '化石的研究价值', 21, '', 1, 0, '{\"7\":3,\"1\":1}', '{\"7\":{\"2\":[463,465,1029]},\"1\":{\"1\":[464]}}');
INSERT INTO `x2_exam_point` VALUES (95, '人与动物的根本区别', 21, '', 1, 0, '{\"7\":2,\"1\":1}', '{\"7\":{\"2\":[466,468]},\"1\":{\"1\":[467]}}');
INSERT INTO `x2_exam_point` VALUES (96, '农业起源与定居生活', 22, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[469,470]},\"7\":{\"2\":[471]}}');
INSERT INTO `x2_exam_point` VALUES (97, '原始社会生产力发展的标志', 22, '', 1, 0, '{\"1\":2,\"7\":2}', '{\"1\":{\"2\":[472,473]},\"7\":{\"1\":[474],\"2\":[1030]}}');
INSERT INTO `x2_exam_point` VALUES (98, '原始农业发展的意义', 22, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[475],\"2\":[476]},\"7\":{\"2\":[477]}}');
INSERT INTO `x2_exam_point` VALUES (99, '我国最早的栽培作物', 22, '', 1, 0, '{\"1\":2,\"7\":2}', '{\"1\":{\"1\":[478],\"2\":[479]},\"7\":{\"2\":[480,1031]}}');
INSERT INTO `x2_exam_point` VALUES (100, '河姆渡人与干栏式房屋', 22, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[481,482]},\"7\":{\"2\":[483]}}');
INSERT INTO `x2_exam_point` VALUES (101, '半坡人与半地穴式房屋', 22, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[484,485]},\"7\":{\"2\":[486]}}');
INSERT INTO `x2_exam_point` VALUES (102, '房屋样式差异的原因', 22, '', 1, 0, '{\"7\":4,\"1\":1}', '{\"7\":{\"2\":[487,970],\"3\":[489]},\"1\":{\"2\":[488]}}');
INSERT INTO `x2_exam_point` VALUES (103, '因地制宜的启示', 22, '', 1, 0, '{\"7\":2,\"1\":1}', '{\"7\":{\"2\":[490,492]},\"1\":{\"2\":[491]}}');
INSERT INTO `x2_exam_point` VALUES (104, '新石器文化遗存分布特点', 22, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[493,494]},\"7\":{\"1\":[495]}}');
INSERT INTO `x2_exam_point` VALUES (105, '人类进入文明社会的重要标志', 23, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[496],\"2\":[497]},\"7\":{\"3\":[498]}}');
INSERT INTO `x2_exam_point` VALUES (106, '良渚古城', 23, '', 1, 0, '{\"1\":2,\"7\":2}', '{\"1\":{\"2\":[499],\"1\":[500]},\"7\":{\"2\":[501],\"3\":[1032]}}');
INSERT INTO `x2_exam_point` VALUES (107, '良渚古城发现的意义', 23, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[502,503]},\"7\":{\"2\":[504]}}');
INSERT INTO `x2_exam_point` VALUES (108, '陶寺都城', 23, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[505],\"1\":[506]},\"7\":{\"2\":[507]}}');
INSERT INTO `x2_exam_point` VALUES (109, '中华文明起源的多元一体特征', 23, '', 1, 0, '{\"7\":4,\"1\":1}', '{\"7\":{\"3\":[508,973],\"2\":[510]},\"1\":{\"2\":[509]}}');
INSERT INTO `x2_exam_point` VALUES (110, '炎黄联盟与阪泉、涿鹿之战', 23, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[511,512]},\"7\":{\"2\":[513]}}');
INSERT INTO `x2_exam_point` VALUES (111, '华夏族的形成与人文初祖', 23, '', 1, 0, '{\"1\":2,\"7\":2}', '{\"1\":{\"1\":[514],\"2\":[515]},\"7\":{\"2\":[516,1033]}}');
INSERT INTO `x2_exam_point` VALUES (112, '禅让制', 23, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[517,518]},\"7\":{\"2\":[519]}}');
INSERT INTO `x2_exam_point` VALUES (113, '大禹治水与大禹精神', 23, '', 1, 0, '{\"7\":2,\"1\":1}', '{\"7\":{\"2\":[520],\"1\":[522]},\"1\":{\"1\":[521]}}');
INSERT INTO `x2_exam_point` VALUES (114, '夏朝的建立与地位', 24, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[523],\"2\":[524]},\"7\":{\"2\":[525]}}');
INSERT INTO `x2_exam_point` VALUES (115, '世袭制取代禅让制', 24, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[526],\"1\":[527]},\"7\":{\"2\":[528]}}');
INSERT INTO `x2_exam_point` VALUES (116, '商朝的建立', 24, '', 1, 0, '{\"1\":2,\"7\":2}', '{\"1\":{\"1\":[529,530]},\"7\":{\"2\":[531],\"3\":[1034]}}');
INSERT INTO `x2_exam_point` VALUES (117, '盘庚迁殷及原因', 24, '', 1, 0, '{\"7\":2,\"1\":1}', '{\"7\":{\"2\":[532,534]},\"1\":{\"1\":[533]}}');
INSERT INTO `x2_exam_point` VALUES (118, '武王伐纣与牧野之战', 24, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[535,536]},\"7\":{\"2\":[537]}}');
INSERT INTO `x2_exam_point` VALUES (119, '西周的建立', 24, '', 1, 0, '{\"1\":2,\"7\":2}', '{\"1\":{\"1\":[538,539]},\"7\":{\"2\":[540],\"3\":[1035]}}');
INSERT INTO `x2_exam_point` VALUES (120, '分封制的目的与对象', 24, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[541],\"1\":[542]},\"7\":{\"1\":[543]}}');
INSERT INTO `x2_exam_point` VALUES (121, '分封制的内容', 24, '', 1, 0, '{\"7\":2,\"1\":1}', '{\"7\":{\"3\":[544,546]},\"1\":{\"2\":[545]}}');
INSERT INTO `x2_exam_point` VALUES (122, '分封制的特点与作用', 24, '', 1, 0, '{\"7\":4,\"1\":1}', '{\"7\":{\"3\":[547,549,976]},\"1\":{\"2\":[548]}}');
INSERT INTO `x2_exam_point` VALUES (123, '礼乐制', 24, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[550,551]},\"7\":{\"2\":[552]}}');
INSERT INTO `x2_exam_point` VALUES (124, '西周的衰亡', 24, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[553,554]},\"7\":{\"3\":[555]}}');
INSERT INTO `x2_exam_point` VALUES (125, '夏商周灭亡的共同原因与启示', 24, '', 1, 0, '{\"7\":2,\"1\":1}', '{\"7\":{\"2\":[556,558]},\"1\":{\"2\":[557]}}');
INSERT INTO `x2_exam_point` VALUES (126, '春秋战国的起止时间与名称由来', 25, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[559,560]},\"7\":{\"2\":[561]}}');
INSERT INTO `x2_exam_point` VALUES (127, '王室衰微的原因与表现', 25, '', 1, 0, '{\"7\":3,\"1\":1}', '{\"7\":{\"3\":[562,564,1036]},\"1\":{\"2\":[563]}}');
INSERT INTO `x2_exam_point` VALUES (128, '分封制的逐步瓦解', 25, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[565,566]},\"7\":{\"2\":[567]}}');
INSERT INTO `x2_exam_point` VALUES (129, '诸侯争霸的原因', 25, '', 1, 0, '{\"7\":2,\"1\":1}', '{\"7\":{\"2\":[568],\"1\":[570]},\"1\":{\"2\":[569]}}');
INSERT INTO `x2_exam_point` VALUES (130, '尊王攘夷', 25, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[571],\"2\":[572]},\"7\":{\"3\":[573]}}');
INSERT INTO `x2_exam_point` VALUES (131, '春秋霸主与齐桓公首霸', 25, '', 1, 0, '{\"1\":2,\"7\":3}', '{\"1\":{\"1\":[574,575]},\"7\":{\"1\":[576],\"3\":[979]}}');
INSERT INTO `x2_exam_point` VALUES (132, '诸侯争霸的影响', 25, '', 1, 0, '{\"7\":2,\"1\":1}', '{\"7\":{\"2\":[577],\"1\":[579]},\"1\":{\"2\":[578]}}');
INSERT INTO `x2_exam_point` VALUES (133, '春秋时期的经济发展', 25, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[580,581]},\"7\":{\"2\":[582]}}');
INSERT INTO `x2_exam_point` VALUES (134, '战国七雄的形成', 26, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[583],\"2\":[584]},\"7\":{\"3\":[585]}}');
INSERT INTO `x2_exam_point` VALUES (135, '战国著名战役', 26, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[586,587]},\"7\":{\"2\":[588]}}');
INSERT INTO `x2_exam_point` VALUES (136, '战国战争的特点与性质', 26, '', 1, 0, '{\"7\":3,\"1\":1}', '{\"7\":{\"2\":[589],\"3\":[591,1037]},\"1\":{\"1\":[590]}}');
INSERT INTO `x2_exam_point` VALUES (137, '商鞅变法的背景与目的', 26, '', 1, 0, '{\"7\":2,\"1\":1}', '{\"7\":{\"3\":[592],\"2\":[594]},\"1\":{\"2\":[593]}}');
INSERT INTO `x2_exam_point` VALUES (138, '商鞅变法的时间与人物', 26, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[595,596]},\"7\":{\"1\":[597]}}');
INSERT INTO `x2_exam_point` VALUES (139, '商鞅变法的政治措施', 26, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[598,599]},\"7\":{\"3\":[600]}}');
INSERT INTO `x2_exam_point` VALUES (140, '商鞅变法的经济措施', 26, '', 1, 0, '{\"1\":2,\"7\":3}', '{\"1\":{\"2\":[601,602]},\"7\":{\"3\":[603,982]}}');
INSERT INTO `x2_exam_point` VALUES (141, '商鞅变法的军事措施', 26, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[604],\"2\":[605]},\"7\":{\"3\":[606]}}');
INSERT INTO `x2_exam_point` VALUES (142, '商鞅变法的性质与影响', 26, '', 1, 0, '{\"7\":2,\"1\":1}', '{\"7\":{\"3\":[607],\"2\":[609]},\"1\":{\"2\":[608]}}');
INSERT INTO `x2_exam_point` VALUES (143, '变法成功的原因与启示', 26, '', 1, 0, '{\"7\":2,\"1\":1}', '{\"7\":{\"3\":[610,612]},\"1\":{\"2\":[611]}}');
INSERT INTO `x2_exam_point` VALUES (144, '战国时期的经济发展', 26, '', 1, 0, '{\"1\":2,\"7\":2}', '{\"1\":{\"2\":[613,614]},\"7\":{\"2\":[615],\"3\":[1038]}}');
INSERT INTO `x2_exam_point` VALUES (145, '都江堰', 26, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[616,617]},\"7\":{\"2\":[618]}}');
INSERT INTO `x2_exam_point` VALUES (146, '百家争鸣的含义与争论焦点', 27, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[619],\"1\":[620]},\"7\":{\"2\":[621]}}');
INSERT INTO `x2_exam_point` VALUES (147, '百家争鸣的时代背景', 27, '', 1, 0, '{\"7\":2,\"1\":1}', '{\"7\":{\"3\":[622,624]},\"1\":{\"2\":[623]}}');
INSERT INTO `x2_exam_point` VALUES (148, '百家争鸣的根本原因', 27, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[625,626]},\"7\":{\"3\":[627]}}');
INSERT INTO `x2_exam_point` VALUES (149, '主要学派与代表人物', 27, '', 1, 0, '{\"1\":2,\"7\":3}', '{\"1\":{\"1\":[628],\"2\":[629]},\"7\":{\"2\":[630],\"3\":[985]}}');
INSERT INTO `x2_exam_point` VALUES (150, '孔子的思想与教育贡献', 27, '', 1, 0, '{\"7\":3,\"1\":1}', '{\"7\":{\"2\":[631,633],\"3\":[1039]},\"1\":{\"1\":[632]}}');
INSERT INTO `x2_exam_point` VALUES (151, '百家争鸣的影响', 27, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[634],\"1\":[635]},\"7\":{\"2\":[636]}}');
INSERT INTO `x2_exam_point` VALUES (152, '对待传统文化的正确态度', 27, '', 1, 0, '{\"7\":2,\"1\":1}', '{\"7\":{\"2\":[637,639]},\"1\":{\"1\":[638]}}');
INSERT INTO `x2_exam_point` VALUES (153, '天文观测记载', 28, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[640,641]},\"7\":{\"2\":[642]}}');
INSERT INTO `x2_exam_point` VALUES (154, '历法与干支纪日', 28, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[643],\"3\":[644]},\"7\":{\"3\":[645]}}');
INSERT INTO `x2_exam_point` VALUES (155, '二十四节气', 28, '', 1, 0, '{\"1\":2,\"7\":2}', '{\"1\":{\"2\":[646,647]},\"7\":{\"2\":[648,1040]}}');
INSERT INTO `x2_exam_point` VALUES (156, '扁鹊与四诊法', 28, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[649,650]},\"7\":{\"2\":[651]}}');
INSERT INTO `x2_exam_point` VALUES (157, '黄帝内经', 28, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[652,653]},\"7\":{\"1\":[654]}}');
INSERT INTO `x2_exam_point` VALUES (158, '甲骨文的含义与发现', 28, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[655],\"1\":[656]},\"7\":{\"2\":[657]}}');
INSERT INTO `x2_exam_point` VALUES (159, '甲骨文的地位与史学价值', 28, '', 1, 0, '{\"7\":4,\"1\":1}', '{\"7\":{\"3\":[658],\"2\":[660,988]},\"1\":{\"1\":[659]}}');
INSERT INTO `x2_exam_point` VALUES (160, '甲骨文的造字法', 28, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[661,662]},\"7\":{\"3\":[663]}}');
INSERT INTO `x2_exam_point` VALUES (161, '青铜器的铸造与代表', 28, '', 1, 0, '{\"1\":2,\"7\":2}', '{\"1\":{\"2\":[664,665]},\"7\":{\"3\":[666,1041]}}');
INSERT INTO `x2_exam_point` VALUES (162, '金文', 28, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[667],\"2\":[668]},\"7\":{\"1\":[669]}}');
INSERT INTO `x2_exam_point` VALUES (163, '三星堆遗址', 28, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[670],\"3\":[671]},\"7\":{\"2\":[672]}}');
INSERT INTO `x2_exam_point` VALUES (164, '诗经', 28, '', 1, 0, '{\"1\":2,\"7\":2}', '{\"1\":{\"2\":[673,674]},\"7\":{\"2\":[675],\"3\":[1042]}}');
INSERT INTO `x2_exam_point` VALUES (165, '楚辞与屈原', 28, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[676,677]},\"7\":{\"2\":[678]}}');
INSERT INTO `x2_exam_point` VALUES (166, '秦灭六国的背景', 29, '', 1, 0, '{\"7\":2,\"1\":1}', '{\"7\":{\"3\":[679,681]},\"1\":{\"1\":[680]}}');
INSERT INTO `x2_exam_point` VALUES (167, '统一的时间与顺序', 29, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[682],\"1\":[683]},\"7\":{\"2\":[684]}}');
INSERT INTO `x2_exam_point` VALUES (168, '秦朝的建立', 29, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[685,686]},\"7\":{\"1\":[687]}}');
INSERT INTO `x2_exam_point` VALUES (169, '秦统一的意义与地位', 29, '', 1, 0, '{\"7\":3,\"1\":1}', '{\"7\":{\"2\":[688,690],\"3\":[1043]},\"1\":{\"1\":[689]}}');
INSERT INTO `x2_exam_point` VALUES (170, '皇帝制度与三公九卿制', 29, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[691,692]},\"7\":{\"3\":[693]}}');
INSERT INTO `x2_exam_point` VALUES (171, '郡县制及作用', 29, '', 1, 0, '{\"7\":4,\"1\":1}', '{\"7\":{\"2\":[694,696,991]},\"1\":{\"1\":[695]}}');
INSERT INTO `x2_exam_point` VALUES (172, '中央集权制度的影响', 29, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[697,698]},\"7\":{\"3\":[699]}}');
INSERT INTO `x2_exam_point` VALUES (173, '巩固统一的措施', 29, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[700,701]},\"7\":{\"2\":[702]}}');
INSERT INTO `x2_exam_point` VALUES (174, '对秦始皇的评价', 30, '', 1, 0, '{\"7\":2,\"1\":1}', '{\"7\":{\"3\":[703,705]},\"1\":{\"2\":[704]}}');
INSERT INTO `x2_exam_point` VALUES (175, '秦的暴政表现', 30, '', 1, 0, '{\"1\":2,\"7\":2}', '{\"1\":{\"2\":[706,707]},\"7\":{\"1\":[708],\"2\":[1044]}}');
INSERT INTO `x2_exam_point` VALUES (176, '焚书坑儒的目的与影响', 30, '', 1, 0, '{\"7\":2,\"1\":1}', '{\"7\":{\"2\":[709,711]},\"1\":{\"1\":[710]}}');
INSERT INTO `x2_exam_point` VALUES (177, '秦二世的暴政', 30, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[712,713]},\"7\":{\"2\":[714]}}');
INSERT INTO `x2_exam_point` VALUES (178, '陈胜吴广起义的原因', 30, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[715,716]},\"7\":{\"2\":[717]}}');
INSERT INTO `x2_exam_point` VALUES (179, '大泽乡起义', 30, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[718,719]},\"7\":{\"1\":[720]}}');
INSERT INTO `x2_exam_point` VALUES (180, '陈胜吴广起义的地位与影响', 30, '', 1, 0, '{\"7\":4,\"1\":1}', '{\"7\":{\"2\":[721,723],\"3\":[994]},\"1\":{\"1\":[722]}}');
INSERT INTO `x2_exam_point` VALUES (181, '巨鹿之战', 30, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[724,725]},\"7\":{\"2\":[726]}}');
INSERT INTO `x2_exam_point` VALUES (182, '秦朝的灭亡', 30, '', 1, 0, '{\"1\":2,\"7\":2}', '{\"1\":{\"2\":[727,728]},\"7\":{\"2\":[729,1045]}}');
INSERT INTO `x2_exam_point` VALUES (183, '秦亡的历史启示', 30, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[730,731]},\"7\":{\"2\":[732]}}');
INSERT INTO `x2_exam_point` VALUES (184, '楚汉之争', 31, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[733,734]},\"7\":{\"1\":[735]}}');
INSERT INTO `x2_exam_point` VALUES (185, '楚汉之争的性质', 31, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[736,737]},\"7\":{\"3\":[738]}}');
INSERT INTO `x2_exam_point` VALUES (186, '西汉的建立', 31, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[739,740]},\"7\":{\"1\":[741]}}');
INSERT INTO `x2_exam_point` VALUES (187, '休养生息政策的背景与目的', 31, '', 1, 0, '{\"7\":2,\"1\":1}', '{\"7\":{\"2\":[742,744]},\"1\":{\"2\":[743]}}');
INSERT INTO `x2_exam_point` VALUES (188, '汉高祖的治国措施', 31, '', 1, 0, '{\"1\":2,\"7\":2}', '{\"1\":{\"2\":[745,746]},\"7\":{\"2\":[747,1046]}}');
INSERT INTO `x2_exam_point` VALUES (189, '文景之治的措施与结果', 31, '', 1, 0, '{\"1\":2,\"7\":3}', '{\"1\":{\"2\":[748],\"1\":[749]},\"7\":{\"2\":[750,997]}}');
INSERT INTO `x2_exam_point` VALUES (190, '文景之治的作用与地位', 31, '', 1, 0, '{\"7\":2,\"1\":1}', '{\"7\":{\"3\":[751],\"2\":[753]},\"1\":{\"2\":[752]}}');
INSERT INTO `x2_exam_point` VALUES (191, '秦亡汉兴的比较与启示', 31, '', 1, 0, '{\"7\":2,\"1\":1}', '{\"7\":{\"3\":[754,756]},\"1\":{\"2\":[755]}}');
INSERT INTO `x2_exam_point` VALUES (192, '大一统的含义与目的', 32, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[757,758]},\"7\":{\"3\":[759]}}');
INSERT INTO `x2_exam_point` VALUES (193, '推恩令', 32, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[760,761]},\"7\":{\"3\":[762]}}');
INSERT INTO `x2_exam_point` VALUES (194, '统一铸币与盐铁官营', 32, '', 1, 0, '{\"1\":2,\"7\":2}', '{\"1\":{\"1\":[763,764]},\"7\":{\"3\":[765,1047]}}');
INSERT INTO `x2_exam_point` VALUES (195, '平抑物价的措施', 32, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[766,767]},\"7\":{\"2\":[768]}}');
INSERT INTO `x2_exam_point` VALUES (196, '罢黜百家尊崇儒术', 32, '', 1, 0, '{\"1\":2,\"7\":3}', '{\"1\":{\"1\":[769,770]},\"7\":{\"3\":[771,1000]}}');
INSERT INTO `x2_exam_point` VALUES (197, '儒学成为正统思想的影响', 32, '', 1, 0, '{\"7\":2,\"1\":1}', '{\"7\":{\"2\":[772,774]},\"1\":{\"2\":[773]}}');
INSERT INTO `x2_exam_point` VALUES (198, '北击匈奴与漠北战役', 32, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[775,776]},\"7\":{\"2\":[777]}}');
INSERT INTO `x2_exam_point` VALUES (199, '河西四郡与丝绸之路的畅通', 32, '', 1, 0, '{\"7\":2,\"1\":1}', '{\"7\":{\"3\":[778],\"2\":[780]},\"1\":{\"3\":[779]}}');
INSERT INTO `x2_exam_point` VALUES (200, '评价汉武帝', 32, '', 1, 0, '{\"7\":2,\"1\":1}', '{\"7\":{\"3\":[781,783]},\"1\":{\"2\":[782]}}');
INSERT INTO `x2_exam_point` VALUES (201, '东汉的建立', 33, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[784,785]},\"7\":{\"3\":[786]}}');
INSERT INTO `x2_exam_point` VALUES (202, '光武中兴的措施', 33, '', 1, 0, '{\"1\":2,\"7\":2}', '{\"1\":{\"2\":[787,788]},\"7\":{\"3\":[789,1048]}}');
INSERT INTO `x2_exam_point` VALUES (203, '东汉社会发展的表现', 33, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[790,791]},\"7\":{\"2\":[792]}}');
INSERT INTO `x2_exam_point` VALUES (204, '外戚宦官交替专权', 33, '', 1, 0, '{\"7\":2,\"1\":1}', '{\"7\":{\"2\":[793],\"3\":[795]},\"1\":{\"1\":[794]}}');
INSERT INTO `x2_exam_point` VALUES (205, '豪强大族势力的膨胀', 33, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[796,797]},\"7\":{\"3\":[798]}}');
INSERT INTO `x2_exam_point` VALUES (206, '黄巾起义的原因', 33, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[799,800]},\"7\":{\"2\":[801]}}');
INSERT INTO `x2_exam_point` VALUES (207, '黄巾起义', 33, '', 1, 0, '{\"1\":2,\"7\":3}', '{\"1\":{\"2\":[802],\"1\":[803]},\"7\":{\"3\":[804],\"2\":[1003]}}');
INSERT INTO `x2_exam_point` VALUES (208, '黄巾起义的影响', 33, '', 1, 0, '{\"7\":2,\"1\":1}', '{\"7\":{\"2\":[805,807]},\"1\":{\"2\":[806]}}');
INSERT INTO `x2_exam_point` VALUES (209, '大泽乡起义与黄巾起义的比较', 33, '', 1, 0, '{\"7\":2,\"1\":1}', '{\"7\":{\"3\":[808,810]},\"1\":{\"3\":[809]}}');
INSERT INTO `x2_exam_point` VALUES (210, '西域的地理范围', 34, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[811],\"2\":[812]},\"7\":{\"1\":[813]}}');
INSERT INTO `x2_exam_point` VALUES (211, '张骞第一次出使西域', 34, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[814],\"2\":[815]},\"7\":{\"3\":[816]}}');
INSERT INTO `x2_exam_point` VALUES (212, '张骞第二次出使西域', 34, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[817,818]},\"7\":{\"2\":[819]}}');
INSERT INTO `x2_exam_point` VALUES (213, '张骞的精神品质', 34, '', 1, 0, '{\"1\":2,\"7\":2}', '{\"1\":{\"2\":[820],\"1\":[821]},\"7\":{\"2\":[822],\"1\":[1049]}}');
INSERT INTO `x2_exam_point` VALUES (214, '丝绸之路的路线', 34, '', 1, 0, '{\"1\":2,\"7\":3}', '{\"1\":{\"1\":[823,824]},\"7\":{\"2\":[825],\"3\":[1006]}}');
INSERT INTO `x2_exam_point` VALUES (215, '丝绸之路的交流内容', 34, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[826,827]},\"7\":{\"3\":[828]}}');
INSERT INTO `x2_exam_point` VALUES (216, '丝绸之路的意义', 34, '', 1, 0, '{\"7\":2,\"1\":1}', '{\"7\":{\"2\":[829,831]},\"1\":{\"1\":[830]}}');
INSERT INTO `x2_exam_point` VALUES (217, '海上丝绸之路', 34, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[832,833]},\"7\":{\"3\":[834]}}');
INSERT INTO `x2_exam_point` VALUES (218, '西域都护府的设置', 34, '', 1, 0, '{\"1\":2,\"7\":2}', '{\"1\":{\"2\":[835,836]},\"7\":{\"2\":[837,1050]}}');
INSERT INTO `x2_exam_point` VALUES (219, '班超经营西域', 34, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[838],\"1\":[839]},\"7\":{\"2\":[840]}}');
INSERT INTO `x2_exam_point` VALUES (220, '造纸术的发明与改进', 35, '', 1, 0, '{\"1\":2,\"7\":3}', '{\"1\":{\"1\":[841,842]},\"7\":{\"2\":[843,1009]}}');
INSERT INTO `x2_exam_point` VALUES (221, '张仲景与伤寒杂病论', 35, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[844,845]},\"7\":{\"2\":[846]}}');
INSERT INTO `x2_exam_point` VALUES (222, '华佗与麻沸散五禽戏', 35, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[847,848]},\"7\":{\"2\":[849]}}');
INSERT INTO `x2_exam_point` VALUES (223, '九章算术', 35, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[850,851]},\"7\":{\"2\":[852]}}');
INSERT INTO `x2_exam_point` VALUES (224, '氾胜之书', 35, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[853],\"1\":[854]},\"7\":{\"2\":[855]}}');
INSERT INTO `x2_exam_point` VALUES (225, '司马迁与史记', 35, '', 1, 0, '{\"1\":2,\"7\":2}', '{\"1\":{\"1\":[856,857]},\"7\":{\"2\":[858],\"3\":[1051]}}');
INSERT INTO `x2_exam_point` VALUES (226, '道教', 35, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[859],\"1\":[860]},\"7\":{\"2\":[861]}}');
INSERT INTO `x2_exam_point` VALUES (227, '佛教的传入', 35, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[862,863]},\"7\":{\"2\":[864]}}');
INSERT INTO `x2_exam_point` VALUES (228, '官渡之战', 36, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[865,866]},\"7\":{\"3\":[867]}}');
INSERT INTO `x2_exam_point` VALUES (229, '赤壁之战', 36, '', 1, 0, '{\"1\":2,\"7\":3}', '{\"1\":{\"1\":[868,869]},\"7\":{\"2\":[870,1012]}}');
INSERT INTO `x2_exam_point` VALUES (230, '曹操统一北方的原因', 36, '', 1, 0, '{\"7\":2,\"1\":1}', '{\"7\":{\"2\":[871],\"3\":[873]},\"1\":{\"2\":[872]}}');
INSERT INTO `x2_exam_point` VALUES (231, '三国鼎立的形成', 36, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[874],\"2\":[875]},\"7\":{\"2\":[876]}}');
INSERT INTO `x2_exam_point` VALUES (232, '三国鼎立的历史影响', 36, '', 1, 0, '{\"7\":2,\"1\":1}', '{\"7\":{\"2\":[877],\"3\":[879]},\"1\":{\"2\":[878]}}');
INSERT INTO `x2_exam_point` VALUES (233, '三国时期经济的发展', 36, '', 1, 0, '{\"1\":2,\"7\":2}', '{\"1\":{\"2\":[880,881]},\"7\":{\"3\":[882,1052]}}');
INSERT INTO `x2_exam_point` VALUES (234, '西晋的建立', 37, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[883,884]},\"7\":{\"2\":[885]}}');
INSERT INTO `x2_exam_point` VALUES (235, '西晋统一全国', 37, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[886,887]},\"7\":{\"2\":[888]}}');
INSERT INTO `x2_exam_point` VALUES (236, '八王之乱', 37, '', 1, 0, '{\"7\":4,\"1\":1}', '{\"7\":{\"3\":[889,891,1015]},\"1\":{\"2\":[890]}}');
INSERT INTO `x2_exam_point` VALUES (237, '西晋的灭亡', 37, '', 1, 0, '{\"1\":2,\"7\":2}', '{\"1\":{\"2\":[892,893]},\"7\":{\"2\":[894],\"3\":[1053]}}');
INSERT INTO `x2_exam_point` VALUES (238, '北方各族的内迁', 37, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[895],\"1\":[896]},\"7\":{\"2\":[897]}}');
INSERT INTO `x2_exam_point` VALUES (239, '内迁的特点与影响', 37, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[898,899]},\"7\":{\"3\":[900]}}');
INSERT INTO `x2_exam_point` VALUES (240, '东晋的建立', 38, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[901,902]},\"7\":{\"1\":[903]}}');
INSERT INTO `x2_exam_point` VALUES (241, '门阀政治', 38, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[904,905]},\"7\":{\"3\":[906]}}');
INSERT INTO `x2_exam_point` VALUES (242, '祖逖北伐', 38, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[907,908]},\"7\":{\"2\":[909]}}');
INSERT INTO `x2_exam_point` VALUES (243, '南朝的更替', 38, '', 1, 0, '{\"1\":2,\"7\":2}', '{\"1\":{\"1\":[910,911]},\"7\":{\"1\":[912],\"3\":[1054]}}');
INSERT INTO `x2_exam_point` VALUES (244, '江南地区开发的原因', 38, '', 1, 0, '{\"7\":4,\"1\":1}', '{\"7\":{\"3\":[913,915],\"2\":[1018]},\"1\":{\"3\":[914]}}');
INSERT INTO `x2_exam_point` VALUES (245, '江南地区开发的表现', 38, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[916,917]},\"7\":{\"3\":[918]}}');
INSERT INTO `x2_exam_point` VALUES (246, '江南地区开发的意义', 38, '', 1, 0, '{\"7\":2,\"1\":1}', '{\"7\":{\"3\":[919],\"2\":[921]},\"1\":{\"2\":[920]}}');
INSERT INTO `x2_exam_point` VALUES (247, '淝水之战', 39, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[922,923]},\"7\":{\"3\":[924]}}');
INSERT INTO `x2_exam_point` VALUES (248, '北魏统一北方', 39, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[925],\"1\":[926]},\"7\":{\"2\":[927]}}');
INSERT INTO `x2_exam_point` VALUES (249, '北魏孝文帝改革的措施', 39, '', 1, 0, '{\"7\":4,\"1\":1}', '{\"7\":{\"2\":[928],\"3\":[930,1021]},\"1\":{\"2\":[929]}}');
INSERT INTO `x2_exam_point` VALUES (250, '孝文帝改革的作用', 39, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[931],\"1\":[932]},\"7\":{\"2\":[933]}}');
INSERT INTO `x2_exam_point` VALUES (251, '商鞅变法与孝文帝改革比较', 39, '', 1, 0, '{\"7\":2,\"1\":1}', '{\"7\":{\"3\":[934,936]},\"1\":{\"3\":[935]}}');
INSERT INTO `x2_exam_point` VALUES (252, '北方民族交融的表现', 39, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[937,938]},\"7\":{\"3\":[939]}}');
INSERT INTO `x2_exam_point` VALUES (253, '民族交融的影响', 39, '', 1, 0, '{\"7\":3,\"1\":1}', '{\"7\":{\"2\":[940,942],\"3\":[1055]},\"1\":{\"2\":[941]}}');
INSERT INTO `x2_exam_point` VALUES (254, '政权更替线索', 39, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[943,944]},\"7\":{\"3\":[945]}}');
INSERT INTO `x2_exam_point` VALUES (255, '齐民要术', 40, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[946,947]},\"7\":{\"2\":[948]}}');
INSERT INTO `x2_exam_point` VALUES (256, '祖冲之与圆周率', 40, '', 1, 0, '{\"1\":2,\"7\":3}', '{\"1\":{\"1\":[949],\"2\":[950]},\"7\":{\"2\":[951,1024]}}');
INSERT INTO `x2_exam_point` VALUES (257, '书法成就', 40, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[952,953]},\"7\":{\"2\":[954]}}');
INSERT INTO `x2_exam_point` VALUES (258, '绘画成就', 40, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[955],\"2\":[956]},\"7\":{\"2\":[957]}}');
INSERT INTO `x2_exam_point` VALUES (259, '石窟艺术', 40, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"2\":[958],\"1\":[959]},\"7\":{\"2\":[960]}}');
INSERT INTO `x2_exam_point` VALUES (260, '文学成就', 40, '', 1, 0, '{\"1\":2,\"7\":2}', '{\"1\":{\"2\":[961,962]},\"7\":{\"2\":[963],\"3\":[1056]}}');
INSERT INTO `x2_exam_point` VALUES (261, '水经注', 40, '', 1, 0, '{\"1\":2,\"7\":1}', '{\"1\":{\"1\":[964,965]},\"7\":{\"2\":[966]}}');

-- ----------------------------
-- Table structure for x2_exam_price
-- ----------------------------
DROP TABLE IF EXISTS `x2_exam_price`;
CREATE TABLE `x2_exam_price`  (
  `epid` int NOT NULL AUTO_INCREMENT,
  `epbasicid` int NULL DEFAULT NULL,
  `epdays` int NULL DEFAULT NULL,
  `epamount` int NULL DEFAULT NULL,
  PRIMARY KEY (`epid`) USING BTREE,
  INDEX `epbasicid`(`epbasicid` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 2 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_exam_price
-- ----------------------------
INSERT INTO `x2_exam_price` VALUES (1, 1, 365, 30);

-- ----------------------------
-- Table structure for x2_exam_question
-- ----------------------------
DROP TABLE IF EXISTS `x2_exam_question`;
CREATE TABLE `x2_exam_question`  (
  `questionid` int NOT NULL AUTO_INCREMENT,
  `questiontype` int NOT NULL DEFAULT 0,
  `question` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `questionuserid` int NOT NULL DEFAULT 0,
  `questionusername` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `questionlastmodifyuser` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `questionselect` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `questionselectnumber` tinyint NOT NULL DEFAULT 0,
  `questionselecttype` tinyint NULL DEFAULT 0,
  `questionanswer` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `questiondescribe` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `questioncreatetime` int NOT NULL DEFAULT 0,
  `questionhtml` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `questionparent` int NOT NULL DEFAULT 0,
  `questionisparent` int NULL DEFAULT NULL,
  `questionchildnumber` int NULL DEFAULT NULL,
  `questionchildren` varchar(240) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  `questionsequence` int NOT NULL DEFAULT 0,
  `questionlevel` int NOT NULL DEFAULT 0,
  PRIMARY KEY (`questionid`) USING BTREE,
  INDEX `questioncreatetime`(`questioncreatetime` ASC) USING BTREE,
  INDEX `questiontype`(`questiontype` ASC) USING BTREE,
  INDEX `questionuserid`(`questionuserid` ASC) USING BTREE,
  INDEX `questionparent`(`questionparent` ASC) USING BTREE,
  INDEX `questionlevel`(`questionlevel` ASC) USING BTREE,
  INDEX `questionchildnumber`(`questionchildnumber` ASC) USING BTREE,
  INDEX `questionisparent`(`questionisparent` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 1057 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_exam_question
-- ----------------------------
INSERT INTO `x2_exam_question` VALUES (448, 1, '我国境内目前已知最早的古人类之一，距今约170万年，发现于云南元谋的是（　）', 0, '', '', '元谋人\n蓝田人\n北京人\n山顶洞人', 0, 0, 'A', '元谋人距今约170万年，发现于云南元谋县，是我国境内目前已知最早的古人类之一。', 0, '[\"元谋人\",\"蓝田人\",\"北京人\",\"山顶洞人\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (449, 1, '元谋人距今约多少年（　）', 0, '', '', '170万年\n70万—20万年\n3万年\n5300年', 0, 0, 'A', '元谋人距今约170万年，是我国境内目前已知最早的古人类之一。', 0, '[\"170万年\",\"70万—20万年\",\"3万年\",\"5300年\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (450, 7, '元谋人发现于何地？在我国人类起源研究中有何地位？', 0, '', '', '', 0, 0, '发现于云南元谋县。距今约170万年，是我国境内目前已知最早的古人类之一。', '考查元谋人的发现地点与地位。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (451, 1, '亚洲北部迄今所知最古老的直立人是（　）', 0, '', '', '蓝田人\n元谋人\n北京人\n山顶洞人', 0, 0, 'A', '蓝田人是亚洲北部迄今所知最古老的直立人。', 0, '[\"蓝田人\",\"元谋人\",\"北京人\",\"山顶洞人\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (452, 1, '蓝田人在人类进化中属于（　）', 0, '', '', '直立人\n早期智人\n晚期智人\n现代人', 0, 0, 'A', '蓝田人是亚洲北部迄今所知最古老的直立人。', 0, '[\"直立人\",\"早期智人\",\"晚期智人\",\"现代人\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (453, 7, '蓝田人在人类进化史上处于什么阶段？', 0, '', '', '', 0, 0, '处于直立人阶段，是亚洲北部迄今所知最古老的直立人。', '考查蓝田人的进化阶段。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (454, 1, '北京人生活在距今约70万—20万年，其遗址位于（　）', 0, '', '', '北京周口店龙骨山\n云南元谋县\n陕西蓝田\n浙江余杭', 0, 0, 'A', '北京人生活在距今约70万—20万年，遗址在北京周口店龙骨山上。', 0, '[\"北京周口店龙骨山\",\"云南元谋县\",\"陕西蓝田\",\"浙江余杭\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (455, 1, '北京人使用的火是（　）', 0, '', '', '天然火\n人工取火\n钻木取火\n击石取火', 0, 0, 'A', '北京人会使用天然火；人工取火是山顶洞人的成就。', 0, '[\"天然火\",\"人工取火\",\"钻木取火\",\"击石取火\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (456, 7, '北京人的生活情况如何？', 0, '', '', '', 0, 0, '①采集狩猎；②过群居生活；③会使用天然火；④制作和使用工具。', '考查北京人的生活状况，按四点归纳。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (457, 1, '下列关于周口店北京人遗址地位的说法，正确的是（　）', 0, '', '', '是迄今所知世界上内涵最丰富、材料最齐全的直立人遗址之一\n是我国已发现年代最早的直立人遗址\n是世界上最早使用人工取火的遗址\n是我国第一个奴隶制王朝的都城遗址', 0, 0, 'A', '周口店北京人遗址是迄今所知世界上内涵最丰富、材料最齐全的直立人遗址之一，对研究人类起源和古人类演化具有重要意义。', 0, '[\"是迄今所知世界上内涵最丰富、材料最齐全的直立人遗址之一\",\"是我国已发现年代最早的直立人遗址\",\"是世界上最早使用人工取火的遗址\",\"是我国第一个奴隶制王朝的都城遗址\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (458, 1, '周口店北京人遗址对研究人类起源的重要意义在于（　）', 0, '', '', '是内涵最丰富、材料最齐全的直立人遗址之一\n出土了世界上最早的水稻\n发现了最早的青铜礼器\n保存了最早的宫殿建筑', 0, 0, 'A', '北京人遗址内涵丰富、材料齐全，对研究人类起源和古人类演化具有重要意义。', 0, '[\"是内涵最丰富、材料最齐全的直立人遗址之一\",\"出土了世界上最早的水稻\",\"发现了最早的青铜礼器\",\"保存了最早的宫殿建筑\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (459, 7, '为什么说周口店北京人遗址具有重要价值？', 0, '', '', '', 0, 0, '它是迄今所知世界上内涵最丰富、材料最齐全的直立人遗址之一，为研究人类的起源和古人类演化的历史提供了丰富材料，具有重要意义。', '考查北京人遗址的价值。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (460, 1, '下列属于山顶洞人生活特点的是（　）', 0, '', '', '知道人工取火，掌握磨光和钻孔技术\n只会使用天然火，不会取火\n使用磨制石器并最早种植水稻\n会制造陶器但不会缝制衣服', 0, 0, 'A', '山顶洞人距今约3万年，使用打制石器、制作骨器，掌握磨光和钻孔技术，知道人工取火，有爱美意识。', 0, '[\"知道人工取火，掌握磨光和钻孔技术\",\"只会使用天然火，不会取火\",\"使用磨制石器并最早种植水稻\",\"会制造陶器但不会缝制衣服\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (461, 1, '山顶洞人距今约（　）', 0, '', '', '3万年\n70万年\n170万年\n1万年', 0, 0, 'A', '山顶洞人距今约3万年，遗址在北京周口店龙骨山顶部洞穴。', 0, '[\"3万年\",\"70万年\",\"170万年\",\"1万年\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (462, 7, '山顶洞人在工具制作和用火方面有哪些进步？', 0, '', '', '', 0, 0, '使用打制石器，会制作骨器；掌握磨光和钻孔技术；知道人工取火。', '考查山顶洞人的技术进步。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (463, 7, '化石对研究人类历史有什么作用？', 0, '', '', '', 0, 0, '化石是研究古人类历史和古环境变迁的重要依据。通过化石可以推断古人类的体质特征、生活年代和生存环境，从而了解人类的起源和演化过程。', '本题考查化石的研究价值，属教材基础结论。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (464, 1, '研究古人类历史和古环境变迁的重要依据是（　）', 0, '', '', '化石\n神话传说\n甲骨卜辞\n青铜铭文', 0, 0, 'A', '化石是研究古人类历史和古环境变迁的重要依据。', 0, '[\"化石\",\"神话传说\",\"甲骨卜辞\",\"青铜铭文\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (465, 7, '为什么说化石是研究古人类历史的重要依据？', 0, '', '', '', 0, 0, '化石保存了古人类的遗骸和活动遗迹，据此可以推断古人类的体质特征、生活年代和生存环境，从而认识人类的起源与演化。', '考查化石的研究价值。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (466, 7, '人与动物最根本的区别有哪些？', 0, '', '', '', 0, 0, '主要有：能否制作和使用工具、能否直立行走、脑容量的多少等。其中能否制作和使用工具是人与动物最根本的区别。人类是由古猿演化而来的。', '本题考查人与动物的根本区别，注意区分“使用工具”与“制作工具”的层次。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (467, 1, '人与动物最根本的区别是（　）', 0, '', '', '能否制作和使用工具\n能否奔跑\n能否群居生活\n能否发出声音', 0, 0, 'A', '人与动物的区别有能否制作和使用工具、能否直立行走、脑容量多少等，其中制作和使用工具最根本。', 0, '[\"能否制作和使用工具\",\"能否奔跑\",\"能否群居生活\",\"能否发出声音\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (468, 7, '人类是由什么演化而来的？人与动物有哪些区别？', 0, '', '', '', 0, 0, '人类是由古猿演化而来的。区别主要有：能否制作和使用工具、能否直立行走、脑容量的多少，其中能否制作和使用工具是最根本的区别。', '考查人类起源与人与动物的区别。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (469, 1, '原始农业的起源与人类生活方式的哪一变化直接相关（　）', 0, '', '', '由迁徙走向定居\n由定居走向游牧\n由采集走向狩猎\n由群居走向独居', 0, 0, 'A', '农业的起源和发展促进了人类的定居生活，人类由迁徙走向定居。', 0, '[\"由迁徙走向定居\",\"由定居走向游牧\",\"由采集走向狩猎\",\"由群居走向独居\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (470, 1, '原始农业产生后，人类生活方式发生的变化是（　）', 0, '', '', '由迁徙走向定居\n由定居走向迁徙\n由农耕走向游牧\n由定居走向城市化', 0, 0, 'A', '农业的起源和发展促进人类由迁徙走向定居。', 0, '[\"由迁徙走向定居\",\"由定居走向迁徙\",\"由农耕走向游牧\",\"由定居走向城市化\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (471, 7, '原始农业的起源与人类定居生活有什么关系？', 0, '', '', '', 0, 0, '原始农业的起源和发展促使人们定居下来以便照料农作物、饲养家畜，定居生活又反过来推动农业的发展，二者相互促进。', '考查农业与定居的相互关系。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (472, 1, '下列不属于原始社会生产力发展标志的是（　）', 0, '', '', '铁制农具的使用\n定居生活\n磨制石器\n制作陶器', 0, 0, 'A', '原始社会生产力发展的标志是定居生活、磨制石器、制作陶器、饲养家畜和农作物的出现；铁制农具出现于春秋时期。', 0, '[\"铁制农具的使用\",\"定居生活\",\"磨制石器\",\"制作陶器\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (473, 1, '下列属于原始社会生产力发展标志的是（　）', 0, '', '', '磨制石器和制作陶器\n铁犁牛耕\n青铜铸造\n曲辕犁和筒车', 0, 0, 'A', '原始社会生产力发展的标志包括定居生活、磨制石器、制作陶器、饲养家畜和农作物的出现。', 0, '[\"磨制石器和制作陶器\",\"铁犁牛耕\",\"青铜铸造\",\"曲辕犁和筒车\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (474, 7, '原始社会生产力发展有哪些标志？', 0, '', '', '', 0, 0, '①定居生活；②磨制石器；③制作陶器；④饲养家畜；⑤农作物的出现。', '考查原始社会生产力发展标志。', 0, '[]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (475, 1, '原始农业的发展对中华文明的意义是（　）', 0, '', '', '为古代文明社会的形成奠定了重要基础\n标志着国家的产生\n使中国进入封建社会\n直接导致私有制消亡', 0, 0, 'A', '原始农业为古代文明社会的形成奠定了重要基础。', 0, '[\"为古代文明社会的形成奠定了重要基础\",\"标志着国家的产生\",\"使中国进入封建社会\",\"直接导致私有制消亡\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (476, 1, '原始农业为哪一社会阶段的形成奠定了重要基础（　）', 0, '', '', '古代文明社会\n封建社会\n资本主义社会\n工业社会', 0, 0, 'A', '原始农业为古代文明社会的形成奠定了重要基础。', 0, '[\"古代文明社会\",\"封建社会\",\"资本主义社会\",\"工业社会\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (477, 7, '原始农业的发展有什么历史意义？', 0, '', '', '', 0, 0, '原始农业为古代文明社会的形成奠定了重要基础，同时促进了人类的定居生活和社会组织的发展。', '考查原始农业的意义。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (478, 1, '世界上最早的栽培水稻、粟、黍均发现于（　）', 0, '', '', '中国\n印度\n埃及\n两河流域', 0, 0, 'A', '世界上最早的栽培水稻、粟、黍均发现于我国，是我国祖先为人类文明作出的重要贡献。', 0, '[\"中国\",\"印度\",\"埃及\",\"两河流域\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (479, 1, '下列不属于我国最早栽培的农作物是（　）', 0, '', '', '玉米\n水稻\n粟\n黍', 0, 0, 'A', '世界上最早的栽培水稻、粟、黍均发现于我国；玉米原产美洲，明代传入。', 0, '[\"玉米\",\"水稻\",\"粟\",\"黍\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (480, 7, '我国祖先在农作物栽培方面为人类文明作出了什么贡献？', 0, '', '', '', 0, 0, '世界上最早的栽培水稻、粟、黍均发现于我国，这是我国祖先为人类文明作出的重要贡献。', '考查我国农作物栽培的贡献。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (481, 1, '河姆渡人居住的房屋样式是（　）', 0, '', '', '干栏式房屋\n半地穴式房屋\n窑洞\n四合院', 0, 0, 'A', '河姆渡人生活在长江流域，居住干栏式房屋，可以防潮并防蛇虫猛兽之害。', 0, '[\"干栏式房屋\",\"半地穴式房屋\",\"窑洞\",\"四合院\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (482, 1, '河姆渡人主要生活的流域是（　）', 0, '', '', '长江流域\n黄河流域\n辽河流域\n珠江流域', 0, 0, 'A', '河姆渡人生活在长江流域，气候湿热，居住干栏式房屋。', 0, '[\"长江流域\",\"黄河流域\",\"辽河流域\",\"珠江流域\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (483, 7, '河姆渡人的房屋样式是什么？为什么这样建造？', 0, '', '', '', 0, 0, '干栏式房屋。河姆渡人生活在长江流域，气候湿热，干栏式房屋可以防潮，还可以防蛇虫猛兽之害。', '考查河姆渡人的房屋及原因。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (484, 1, '半坡人居住的房屋样式是（　）', 0, '', '', '半地穴式房屋\n干栏式房屋\n吊脚楼\n木结构水井房', 0, 0, 'A', '半坡人生活在黄河流域，居住半地穴式房屋，可以御寒保暖。', 0, '[\"半地穴式房屋\",\"干栏式房屋\",\"吊脚楼\",\"木结构水井房\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (485, 1, '半坡人主要生活的流域是（　）', 0, '', '', '黄河流域\n长江流域\n淮河流域\n辽河流域', 0, 0, 'A', '半坡人生活在黄河流域，风大、干旱寒冷，居住半地穴式房屋。', 0, '[\"黄河流域\",\"长江流域\",\"淮河流域\",\"辽河流域\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (486, 7, '半坡人的房屋样式是什么？为什么这样建造？', 0, '', '', '', 0, 0, '半地穴式房屋。半坡人生活在黄河流域，风大、干旱寒冷，半地穴式房屋可以御寒保暖。', '考查半坡人的房屋及原因。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (487, 7, '河姆渡人和半坡人的房屋样式为什么不同？', 0, '', '', '', 0, 0, '河姆渡人居住在长江流域，气候湿热，干栏式房屋可以防潮，还可以防蛇虫猛兽之害；半坡人居住在黄河流域，风大、干旱寒冷，半地穴式房屋可以御寒保暖。根本原因是两地自然环境不同。', '本题考查房屋样式差异的原因，答题要落到“自然环境不同”上。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (488, 1, '河姆渡人与半坡人房屋样式不同的根本原因是（　）', 0, '', '', '自然环境不同\n生产力水平不同\n宗教信仰不同\n人口数量不同', 0, 0, 'A', '两地气候、地理条件不同，决定了房屋样式的差异。', 0, '[\"自然环境不同\",\"生产力水平不同\",\"宗教信仰不同\",\"人口数量不同\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (489, 7, '河姆渡人与半坡人的房屋样式差异说明了什么？', 0, '', '', '', 0, 0, '说明房屋建筑形式受当地自然环境的制约，人们根据气候、地理条件选择合适的生活方式，体现了因地制宜的智慧。', '考查房屋差异反映的规律。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (490, 7, '河姆渡人与半坡人房屋样式的差异给我们什么启示？', 0, '', '', '', 0, 0, '人类在利用自然时要因地制宜，根据当地的自然环境特点安排生产和生活。', '本题考查因地制宜的启示，属于情感态度价值观类设问。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (491, 1, '河姆渡人和半坡人不同的房屋样式反映出中华先民（　）', 0, '', '', '因地制宜的智慧\n统一规划的布局\n等级森严的制度\n重视商业的传统', 0, 0, 'A', '不同房屋样式是因地制宜利用自然的结果。', 0, '[\"因地制宜的智慧\",\"统一规划的布局\",\"等级森严的制度\",\"重视商业的传统\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (492, 7, '先民因地制宜建造房屋给我们今天的建设什么启示？', 0, '', '', '', 0, 0, '进行生产和建设要尊重自然规律、因地制宜，合理利用自然资源，实现人与自然和谐相处。', '考查因地制宜的现实启示。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (493, 1, '我国新石器时代文化遗存的分布特点是（　）', 0, '', '', '数量多，分布广泛，多元一体，以中原为核心\n集中在长江流域，单一发展\n只分布于北方草原地区\n零星分布，彼此孤立', 0, 0, 'A', '新石器文化遗存分布的特点是数量多、分布广泛、多元一体，以中原为核心。', 0, '[\"数量多，分布广泛，多元一体，以中原为核心\",\"集中在长江流域，单一发展\",\"只分布于北方草原地区\",\"零星分布，彼此孤立\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (494, 1, '新石器文化遗存“以中原为核心”说明（　）', 0, '', '', '中原地区在中华文明起源中居于核心地位\n中原文化单一无变化\n其他地区没有文化遗存\n中华文明起源于西方', 0, 0, 'A', '我国新石器文化遗存数量多、分布广泛、多元一体，以中原为核心。', 0, '[\"中原地区在中华文明起源中居于核心地位\",\"中原文化单一无变化\",\"其他地区没有文化遗存\",\"中华文明起源于西方\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (495, 7, '我国新石器文化遗存的分布有什么特点？', 0, '', '', '', 0, 0, '数量多，分布广泛，多元一体，以中原为核心。', '考查新石器文化遗存分布特点。', 0, '[]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (496, 1, '人类进入文明社会的重要标志是（　）', 0, '', '', '私有制、阶级和国家的产生\n磨制石器的使用\n农业和畜牧业的出现\n文字的发明', 0, 0, 'A', '私有制、阶级和国家的产生是人类进入文明社会的重要标志。', 0, '[\"私有制、阶级和国家的产生\",\"磨制石器的使用\",\"农业和畜牧业的出现\",\"文字的发明\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (497, 1, '下列属于人类进入文明社会重要标志的是（　）', 0, '', '', '阶级和国家的产生\n使用打制石器\n学会使用天然火\n开始种植水稻', 0, 0, 'A', '私有制、阶级和国家的产生是人类进入文明社会的重要标志。', 0, '[\"阶级和国家的产生\",\"使用打制石器\",\"学会使用天然火\",\"开始种植水稻\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (498, 7, '为什么说私有制、阶级和国家的产生是进入文明社会的重要标志？', 0, '', '', '', 0, 0, '私有制出现后社会分化为不同阶级，阶级对立推动了国家的产生；国家是阶级统治的工具，它的出现标志着原始社会解体、文明社会开始。', '考查文明社会标志的理解。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (499, 1, '位于浙江余杭、距今约5300—4300年的良渚古城，其规模在当时世界上（　）', 0, '', '', '首屈一指\n位居第二\n规模很小\n无从比较', 0, 0, 'A', '良渚古城规模在当时世界上首屈一指，其水利系统是同期世界上规模最大的水利工程。', 0, '[\"首屈一指\",\"位居第二\",\"规模很小\",\"无从比较\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (500, 1, '良渚古城距今约（　）', 0, '', '', '5300—4300年\n4300—4000年\n7000年\n3000年', 0, 0, 'A', '良渚古城位于浙江余杭，距今约5300—4300年。', 0, '[\"5300—4300年\",\"4300—4000年\",\"7000年\",\"3000年\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (501, 7, '良渚古城的规模和水利系统各有什么特点？', 0, '', '', '', 0, 0, '古城规模在当时世界上首屈一指；其水利系统是同期世界上规模最大的水利工程。', '考查良渚古城的规模与水利成就。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (502, 1, '良渚古城的考古发现证实，距今约5000年哪一地区已经出现早期国家（　）', 0, '', '', '长江下游地区\n黄河中游地区\n辽河流域\n珠江三角洲', 0, 0, 'A', '良渚古城的考古发现证实距今约5000年，长江下游地区已经出现早期国家。', 0, '[\"长江下游地区\",\"黄河中游地区\",\"辽河流域\",\"珠江三角洲\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (503, 1, '良渚古城的发现证明长江下游地区出现早期国家的时间是（　）', 0, '', '', '距今约5000年\n距今约4000年\n距今约3000年\n距今约7000年', 0, 0, 'A', '良渚古城的考古发现证实距今约5000年长江下游地区已经出现早期国家。', 0, '[\"距今约5000年\",\"距今约4000年\",\"距今约3000年\",\"距今约7000年\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (504, 7, '良渚古城的考古发现有什么意义？', 0, '', '', '', 0, 0, '证实距今约5000年长江下游地区已经出现早期国家，为研究中华文明的起源和形成提供了重要证据。', '考查良渚古城发现的意义。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (505, 1, '陶寺都城遗址的发现表明，距今约4300—4000年哪一地区已经出现早期国家（　）', 0, '', '', '黄河中游地区\n长江下游地区\n长江上游地区\n淮河流域', 0, 0, 'A', '陶寺都城位于山西襄汾，其发现表明当时黄河中游地区已经出现早期国家。', 0, '[\"黄河中游地区\",\"长江下游地区\",\"长江上游地区\",\"淮河流域\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (506, 1, '陶寺都城位于（　）', 0, '', '', '山西襄汾\n浙江余杭\n四川广汉\n河南安阳', 0, 0, 'A', '陶寺都城位于山西襄汾，距今约4300—4000年。', 0, '[\"山西襄汾\",\"浙江余杭\",\"四川广汉\",\"河南安阳\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (507, 7, '陶寺都城遗址的发现说明了什么？', 0, '', '', '', 0, 0, '表明距今约4300—4000年，黄河中游地区已经出现了早期国家。', '考查陶寺都城的历史意义。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (508, 7, '如何理解中华文明起源的“多元一体”特征？', 0, '', '', '', 0, 0, '多元指文明起源分布广泛、各具特色；一体指各地区文明相互融合、相互影响。距今5000年左右，黄河、长江、西辽河流域都发展出了各具特色的史前文明，它们彼此之间不断交流和融合，共同构成了早期中华文明的主体。良渚古城、陶寺都城等考古发现表明中华文明的起源、形成和发展具有“多元一体”的特征。', '本题考查中华文明起源特征，需分别解释“多元”与“一体”。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (509, 1, '中华文明起源中“一体”指的是（　）', 0, '', '', '各地区文明相互融合、相互影响\n各地区文化完全相同\n只有一个文明起源地\n各地区彼此孤立发展', 0, 0, 'A', '多元指分布广泛、各具特色，一体指相互融合、相互影响。', 0, '[\"各地区文明相互融合、相互影响\",\"各地区文化完全相同\",\"只有一个文明起源地\",\"各地区彼此孤立发展\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (510, 7, '距今5000年左右，哪几个流域发展出了各具特色的史前文明？', 0, '', '', '', 0, 0, '黄河、长江、西辽河流域都发展出了各具特色的史前文明，它们彼此不断交流和融合，共同构成早期中华文明的主体。', '考查中华文明起源的地域范围。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (511, 1, '炎黄部落联盟最终战胜蚩尤部落的战役是（　）', 0, '', '', '涿鹿之战\n阪泉之战\n牧野之战\n巨鹿之战', 0, 0, 'A', '涿鹿之战中炎黄部落联盟战胜蚩尤部落，蚩尤战败归附；阪泉之战是炎帝与黄帝之战。', 0, '[\"涿鹿之战\",\"阪泉之战\",\"牧野之战\",\"巨鹿之战\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (512, 1, '阪泉之战的交战双方是（　）', 0, '', '', '炎帝与黄帝\n炎黄部落与蚩尤\n商与周\n秦与赵', 0, 0, 'A', '阪泉之战炎帝失败归顺黄帝，两大部落结成联盟。', 0, '[\"炎帝与黄帝\",\"炎黄部落与蚩尤\",\"商与周\",\"秦与赵\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (513, 7, '炎黄部落联盟是怎样形成并壮大的？', 0, '', '', '', 0, 0, '阪泉之战中炎帝失败归顺黄帝，两大部落结成联盟；涿鹿之战中炎黄部落联盟打败蚩尤，蚩尤归附，联盟进一步壮大。', '考查炎黄联盟的形成过程。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (514, 1, '被后人尊崇为中华民族人文初祖的是（　）', 0, '', '', '炎帝和黄帝\n尧和舜\n大禹和启\n蚩尤和黄帝', 0, 0, 'A', '炎黄部落联盟逐渐演化为华夏族，后人尊崇炎帝和黄帝为中华民族的人文初祖，海内外华人以“炎黄子孙”自称。', 0, '[\"炎帝和黄帝\",\"尧和舜\",\"大禹和启\",\"蚩尤和黄帝\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (515, 1, '“炎黄子孙”这一称呼的由来是（　）', 0, '', '', '炎黄部落联盟逐渐演化为华夏族\n夏朝的建立\n商朝甲骨文的出现\n西周实行分封制', 0, 0, 'A', '炎黄部落联盟逐渐演化为华夏族，后人尊崇炎帝、黄帝为人文初祖，海内外华人自称“炎黄子孙”。', 0, '[\"炎黄部落联盟逐渐演化为华夏族\",\"夏朝的建立\",\"商朝甲骨文的出现\",\"西周实行分封制\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (516, 7, '华夏族是怎样形成的？有什么特点？', 0, '', '', '', 0, 0, '华夏族是由错居杂处的众多民族在不断交流、交往的过程中逐渐融合而成的，具有多元一体的特点。', '考查华夏族的形成与特点。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (517, 1, '尧、舜、禹时期部落联盟首领传位给贤德之人的制度是（　）', 0, '', '', '禅让制\n世袭制\n分封制\n郡县制', 0, 0, 'A', '禅让制是部落联盟首领传位给贤德之人的制度，原则是贤德，特点是天下为公、选贤举能。', 0, '[\"禅让制\",\"世袭制\",\"分封制\",\"郡县制\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (518, 1, '禅让制下首领传位的原则是（　）', 0, '', '', '贤德\n血缘\n军功\n财富', 0, 0, 'A', '禅让制按贤德传位，特点是天下为公、选贤举能。', 0, '[\"贤德\",\"血缘\",\"军功\",\"财富\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (519, 7, '禅让制的原则和特点是什么？', 0, '', '', '', 0, 0, '原则是贤德；特点是天下为公、选贤举能，部落联盟首领传位给贤德之人。', '考查禅让制。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (520, 7, '大禹治水体现了怎样的精神品质？', 0, '', '', '', 0, 0, '体现了勇于创新、不屈不挠、坚持不懈的斗争精神，无私奉献、刻苦耐劳的敬业精神以及高度的社会责任感。“三过家门而不入”正是这种舍小家为大家精神的体现。', '本题考查大禹精神品质，可结合“三过家门而不入”作答。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (521, 1, '“三过家门而不入”说的是（　）', 0, '', '', '大禹\n尧\n舜\n启', 0, 0, 'A', '大禹治水三过家门而不入，后人以此形容舍小家为大家的奉献精神。', 0, '[\"大禹\",\"尧\",\"舜\",\"启\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (522, 7, '大禹为什么被民众尊称为“大禹”？', 0, '', '', '', 0, 0, '因为大禹治水有功，解除了水患，受到民众的拥戴，被尊称为“大禹”。', '考查大禹治水。', 0, '[]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (523, 1, '我国历史上第一个奴隶制王朝是（　）', 0, '', '', '夏朝\n商朝\n西周\n秦朝', 0, 0, 'A', '夏朝是我国历史上第一个奴隶制王朝，标志着中国早期国家的产生。', 0, '[\"夏朝\",\"商朝\",\"西周\",\"秦朝\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (524, 1, '夏朝的建立者和历史地位分别是（　）', 0, '', '', '禹；我国历史上第一个奴隶制王朝\n启；我国历史上第二个奴隶制王朝\n汤；我国历史上第一个奴隶制王朝\n周武王；我国历史上第一个统一王朝', 0, 0, 'A', '禹建立夏朝，夏朝是我国历史上第一个奴隶制王朝。', 0, '[\"禹；我国历史上第一个奴隶制王朝\",\"启；我国历史上第二个奴隶制王朝\",\"汤；我国历史上第一个奴隶制王朝\",\"周武王；我国历史上第一个统一王朝\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (525, 7, '夏朝的建立标志着什么？', 0, '', '', '', 0, 0, '标志着中国早期国家的产生。夏朝是我国历史上第一个奴隶制王朝。', '考查夏朝建立的意义。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (526, 1, '世袭制取代禅让制、“公天下”变为“家天下”开始于（　）', 0, '', '', '启继承禹的王位\n禹建立夏朝\n汤建立商朝\n武王建立西周', 0, 0, 'A', '启直接继承了禹的王位，从此世袭制取代禅让制，“公天下”变为“家天下”。', 0, '[\"启继承禹的王位\",\"禹建立夏朝\",\"汤建立商朝\",\"武王建立西周\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (527, 1, '“家天下”的局面从谁开始（　）', 0, '', '', '启\n禹\n汤\n周武王', 0, 0, 'A', '启直接继承禹的王位，“公天下”变为“家天下”。', 0, '[\"启\",\"禹\",\"汤\",\"周武王\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (528, 7, '世袭制是怎样取代禅让制的？带来什么变化？', 0, '', '', '', 0, 0, '禹死后，启直接继承了禹的王位，从此世袭制取代了禅让制，“公天下”变为“家天下”，王位在一家一姓中传承。', '考查世袭制取代禅让制的过程。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (529, 1, '约公元前1600年建立商朝、定都亳的是（　）', 0, '', '', '汤\n盘庚\n纣王\n周武王', 0, 0, 'A', '约公元前1600年，商汤建立商朝，定都亳。商朝是我国历史上第二个奴隶制王朝，也是我国历史上第一个有出土文字证实的王朝。', 0, '[\"汤\",\"盘庚\",\"纣王\",\"周武王\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (530, 1, '商朝建立的时间是（　）', 0, '', '', '约公元前1600年\n公元前1046年\n约公元前2070年\n公元前221年', 0, 0, 'A', '约公元前1600年商汤灭夏建立商朝，定都亳。', 0, '[\"约公元前1600年\",\"公元前1046年\",\"约公元前2070年\",\"公元前221年\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (531, 7, '商朝建立的基本情况如何？', 0, '', '', '', 0, 0, '约公元前1600年商汤建立商朝，定都亳。商朝是中国历史上第二个奴隶制王朝，也是我国历史上第一个有出土文字证实的王朝。', '考查商朝建立。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (532, 7, '商朝盘庚迁殷的原因和结果是什么？', 0, '', '', '', 0, 0, '原因：受战乱、环境变化等因素影响，如自然灾害严重、王室争夺权力。结果：盘庚迁到殷后，统治保持相对稳定，控制范围拓展。', '本题考查盘庚迁殷，注意区分原因与结果。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (533, 1, '商朝把都城迁到殷的国王是（　）', 0, '', '', '盘庚\n汤\n纣王\n武丁', 0, 0, 'A', '盘庚把都城迁到殷，此后商朝统治相对稳定。', 0, '[\"盘庚\",\"汤\",\"纣王\",\"武丁\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (534, 7, '盘庚迁殷后商朝的统治状况如何？', 0, '', '', '', 0, 0, '迁到殷后，商朝的统治保持相对稳定，控制范围不断拓展。', '考查盘庚迁殷的结果。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (535, 1, '公元前1046年，周武王在牧野之战中大败商军，这一事件标志着（　）', 0, '', '', '商朝灭亡、西周建立\n商朝建立\n夏朝灭亡\n西周灭亡', 0, 0, 'A', '公元前1046年牧野之战，商朝灭亡，西周建立。', 0, '[\"商朝灭亡、西周建立\",\"商朝建立\",\"夏朝灭亡\",\"西周灭亡\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (536, 1, '牧野之战发生的时间是（　）', 0, '', '', '公元前1046年\n公元前1600年\n公元前771年\n公元前841年', 0, 0, 'A', '公元前1046年，周武王在牧野之战中大败商军。', 0, '[\"公元前1046年\",\"公元前1600年\",\"公元前771年\",\"公元前841年\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (537, 7, '简述武王伐纣的过程和结果。', 0, '', '', '', 0, 0, '公元前1046年，周武王联合各部在牧野之战中大败商军，商朝灭亡，西周建立。', '考查武王伐纣。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (538, 1, '西周建立的时间、建立者和都城分别是（　）', 0, '', '', '公元前1046年、周武王、镐京\n公元前1600年、商汤、亳\n公元前202年、刘邦、长安\n公元前221年、嬴政、咸阳', 0, 0, 'A', '前1046年，周武王建立周朝，定都镐京，史称西周。', 0, '[\"公元前1046年、周武王、镐京\",\"公元前1600年、商汤、亳\",\"公元前202年、刘邦、长安\",\"公元前221年、嬴政、咸阳\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (539, 1, '西周的都城是（　）', 0, '', '', '镐京\n洛邑\n咸阳\n殷', 0, 0, 'A', '公元前1046年周武王建立周朝，定都镐京，史称西周。', 0, '[\"镐京\",\"洛邑\",\"咸阳\",\"殷\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (540, 7, '西周建立后为什么要实行分封制？', 0, '', '', '', 0, 0, '为了稳定周初的政治形势，巩固疆土（巩固统治）。', '考查西周实行分封制的目的。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (541, 1, '西周实行分封制的目的和分封对象分别是（　）', 0, '', '', '稳定周初的政治形势、巩固疆土；宗亲和功臣\n增加财政收入；商人和手工业者\n发展农业生产；平民和奴隶\n加强思想控制；士人和平民', 0, 0, 'A', '分封制的目的是稳定周初政治形势、巩固疆土；依据是血缘关系远近和功劳大小；对象是宗亲和功臣。', 0, '[\"稳定周初的政治形势、巩固疆土；宗亲和功臣\",\"增加财政收入；商人和手工业者\",\"发展农业生产；平民和奴隶\",\"加强思想控制；士人和平民\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (542, 1, '西周分封制的依据是（　）', 0, '', '', '血缘关系远近和功劳大小\n土地和人口的多少\n诸侯国兵力强弱\n考试成绩', 0, 0, 'A', '分封依据是血缘关系远近和功劳大小，对象是宗亲和功臣。', 0, '[\"血缘关系远近和功劳大小\",\"土地和人口的多少\",\"诸侯国兵力强弱\",\"考试成绩\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (543, 7, '西周分封制的对象和依据是什么？', 0, '', '', '', 0, 0, '对象是宗亲和功臣；依据是血缘关系远近和功劳大小。', '考查分封的对象与依据。', 0, '[]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (544, 7, '西周分封制下，周王授予诸侯哪些权力？诸侯对周王承担哪些义务？', 0, '', '', '', 0, 0, '周王授予诸侯的权力：建立诸侯国；管理土地和人民的权力；可以在自己的封地内再分封。诸侯对周王的义务：向周王进献贡物，服从周王调兵。', '本题考查分封制的内容，权力与义务要分开答。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (545, 1, '西周分封制下诸侯对周王承担的义务是（　）', 0, '', '', '进献贡物，服从周王调兵\n自行任命官吏\n自定历法\n自行铸造货币', 0, 0, 'A', '诸侯要向周王进献贡物、服从周王调兵；同时拥有建立诸侯国、管理土地和人民、再分封的权力。', 0, '[\"进献贡物，服从周王调兵\",\"自行任命官吏\",\"自定历法\",\"自行铸造货币\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (546, 7, '西周分封制下周王与诸侯的关系是怎样体现的？', 0, '', '', '', 0, 0, '周王授予诸侯建立诸侯国、管理土地和人民、在封地内再分封的权力；诸侯须向周王进献贡物、服从周王调兵，由此形成层层分封、上下相维的等级关系。', '考查分封制下的权力与义务关系。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (547, 7, '西周分封制有什么特点和影响？', 0, '', '', '', 0, 0, '特点：层层分封，等级森严，实质是确立了周王朝的社会等级制度。积极影响：确立了周朝内部严格的等级结构和统治秩序，加强了对地方的控制，稳定了局势，扩大了统治范围。消极影响：诸侯势力强大，拥兵自重，威胁周王室，导致周王室衰微，出现春秋战国的诸侯割据局面。', '本题考查分封制的评价，须从积极和消极两面作答。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (548, 1, '西周分封制的实质是（　）', 0, '', '', '确立了周王朝的社会等级制度\n建立了中央集权制度\n废除了贵族特权\n确立了土地私有制', 0, 0, 'A', '分封制实质是确立周王朝的社会等级制度（周天子—诸侯—卿大夫—士）。', 0, '[\"确立了周王朝的社会等级制度\",\"建立了中央集权制度\",\"废除了贵族特权\",\"确立了土地私有制\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (549, 7, '西周分封制的消极影响是什么？', 0, '', '', '', 0, 0, '诸侯势力强大，拥兵自重，威胁周王室，导致周王室衰微，出现春秋战国的诸侯割据局面。', '考查分封制的消极影响。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (550, 1, '西周礼乐制的制定者是（　）', 0, '', '', '周公旦\n周武王\n姜尚\n周厉王', 0, 0, 'A', '周公旦制定礼乐制，目的是巩固统治，周礼成为维护等级制度和分封制的工具。', 0, '[\"周公旦\",\"周武王\",\"姜尚\",\"周厉王\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (551, 1, '西周礼乐制的作用是（　）', 0, '', '', '维护等级制度和分封制\n发展农业生产\n加强军事力量\n促进商业繁荣', 0, 0, 'A', '周礼成为维护等级制度与分封制的工具，有利于统治秩序的稳定。', 0, '[\"维护等级制度和分封制\",\"发展农业生产\",\"加强军事力量\",\"促进商业繁荣\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (552, 7, '西周礼乐制是谁制定的？有什么作用？', 0, '', '', '', 0, 0, '由周公旦制定，目的是巩固统治。周礼成为维护等级制度与分封制的工具，有利于统治秩序的稳定。', '考查礼乐制。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (553, 1, '西周由盛转衰的标志性事件是（　）', 0, '', '', '公元前841年国人暴动\n公元前771年犬戎攻陷镐京\n周平王东迁洛邑\n牧野之战', 0, 0, 'A', '公元前841年周厉王与民争利引发国人暴动，是西周由盛转衰的标志；公元前771年犬戎攻陷镐京，西周灭亡。', 0, '[\"公元前841年国人暴动\",\"公元前771年犬戎攻陷镐京\",\"周平王东迁洛邑\",\"牧野之战\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (554, 1, '西周灭亡的时间和直接原因是（　）', 0, '', '', '前771年犬戎攻陷镐京\n前841年国人暴动\n前770年平王东迁\n前1046年牧野之战', 0, 0, 'A', '公元前771年犬戎攻陷镐京，西周灭亡。', 0, '[\"前771年犬戎攻陷镐京\",\"前841年国人暴动\",\"前770年平王东迁\",\"前1046年牧野之战\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (555, 7, '西周是怎样走向衰亡的？', 0, '', '', '', 0, 0, '公元前841年周厉王与民争利引发国人暴动，厉王逃亡，这是西周由盛转衰的标志；公元前771年周幽王时朝政腐败、内外矛盾激化，犬戎攻陷镐京，西周灭亡。', '考查西周衰亡过程。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (556, 7, '夏、商、西周灭亡的共同原因是什么？给我们什么启示？', 0, '', '', '', 0, 0, '共同原因：都是由于统治者的残暴统治，失去民心。启示：得民心者得天下，失民心者失天下；统治者要勤政爱民；得道者多助，失道者寡助。', '本题考查三个王朝灭亡的共同原因，落脚点是民心向背。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (557, 1, '夏、商、西周灭亡的共同原因是（　）', 0, '', '', '统治者的残暴统治，失去民心\n外族入侵\n严重自然灾害\n分封制崩溃', 0, 0, 'A', '三个王朝都因统治者残暴统治、失去民心而灭亡。', 0, '[\"统治者的残暴统治，失去民心\",\"外族入侵\",\"严重自然灾害\",\"分封制崩溃\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (558, 7, '从夏、商、西周的更替中我们能得到什么认识？', 0, '', '', '', 0, 0, '王朝兴衰取决于民心向背，得民心者得天下，失民心者失天下；统治者要勤政爱民，施行仁政，否则将被人民推翻。', '考查王朝更替的认识。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (559, 1, '春秋时期（前770年—前476年）得名于（　）', 0, '', '', '孔子编订的编年体史书《春秋》\n刘向编订的国别体史书《战国策》\n鲁国的国号\n周王室的年号', 0, 0, 'A', '春秋时期因与孔子编订的编年体史书《春秋》年代相当而得名；战国时期因刘向编订的《战国策》而得名。', 0, '[\"孔子编订的编年体史书《春秋》\",\"刘向编订的国别体史书《战国策》\",\"鲁国的国号\",\"周王室的年号\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (560, 1, '战国时期得名于（　）', 0, '', '', '刘向编订的国别体史书《战国策》\n孔子编订的《春秋》\n《左传》\n《国语》', 0, 0, 'A', '战国时期因西汉刘向编订的国别体史书《战国策》而得名。', 0, '[\"刘向编订的国别体史书《战国策》\",\"孔子编订的《春秋》\",\"《左传》\",\"《国语》\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (561, 7, '春秋和战国分别处于什么社会阶段？', 0, '', '', '', 0, 0, '春秋时期（前770—前476年）是奴隶社会瓦解时期；战国时期（前475—前221年）是封建社会形成时期。', '考查春秋战国的社会性质。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (562, 7, '春秋时期王室衰微的原因和表现是什么？', 0, '', '', '', 0, 0, '原因：周王室缺乏经济、军事实力，权威削弱，失去对诸侯的控制。表现：“礼崩乐坏”，分封制逐步被瓦解；诸侯不再分封，而是设置县郡、委派官员管理；周王室仅管辖洛邑一带；诸侯不听从周王命令，各自为政；诸侯不再定期向天子纳贡。', '本题考查王室衰微，原因与表现分开作答。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (563, 1, '春秋时期王室衰微的直接影响是（　）', 0, '', '', '诸侯崛起，竞相争霸，国家处于分裂割据状态\n周王室加强中央集权\n分封制更加巩固\n统一趋势不断加强', 0, 0, 'A', '王室衰微、诸侯崛起、竞相争霸，国家处于分裂割据状态。', 0, '[\"诸侯崛起，竞相争霸，国家处于分裂割据状态\",\"周王室加强中央集权\",\"分封制更加巩固\",\"统一趋势不断加强\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (564, 7, '王室衰微对周天子和大的诸侯国分别产生了什么影响？', 0, '', '', '', 0, 0, '对周王室：周天子失去对国家的实际统治权。对大的诸侯国：势力雄厚、影响强大，操控政治、竞相角逐，使春秋时期的政治呈现出新面貌。', '考查王室衰微的影响。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (565, 1, '西周分封制逐步走向瓦解的标志是（　）', 0, '', '', '诸侯不再分封，而是设置县郡、委派官员管理\n周平王东迁洛邑\n齐桓公称霸\n铁制农具的出现', 0, 0, 'A', '诸侯不再分封而设置县郡、委派官员管理，标志着西周时期的分封制逐步走向瓦解。', 0, '[\"诸侯不再分封，而是设置县郡、委派官员管理\",\"周平王东迁洛邑\",\"齐桓公称霸\",\"铁制农具的出现\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (566, 1, '春秋时期诸侯设置县郡、委派官员管理，反映出（　）', 0, '', '', '分封制逐步瓦解\n郡县制普遍推行\n中央集权制度确立\n世袭制取代禅让制', 0, 0, 'A', '诸侯不再分封而设置县郡、委派官员，标志着分封制逐步瓦解。', 0, '[\"分封制逐步瓦解\",\"郡县制普遍推行\",\"中央集权制度确立\",\"世袭制取代禅让制\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (567, 7, '春秋时期分封制瓦解有哪些表现？', 0, '', '', '', 0, 0, '①诸侯不再分封，而是设置县郡、委派官员管理；②周王室仅管辖洛邑一带；③诸侯不听从周王命令，各自为政；④诸侯不再定期向天子纳贡。', '考查分封制瓦解的表现。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (568, 7, '春秋时期诸侯争霸的原因有哪些？', 0, '', '', '', 0, 0, '①周王室衰微；②各诸侯国政治经济发展不平衡；③为了追逐自身的利益；④为了争夺霸主地位。', '本题考查诸侯争霸的原因，注意与王室衰微的联系。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (569, 1, '春秋时期诸侯争霸的根本原因是（　）', 0, '', '', '周王室衰微，各诸侯国政治经济发展不平衡\n铁制农具刚刚出现\n少数民族大规模入侵\n自然灾害频繁发生', 0, 0, 'A', '争霸原因包括周王室衰微、诸侯国政治经济发展不平衡、追逐自身利益、争夺霸主地位。', 0, '[\"周王室衰微，各诸侯国政治经济发展不平衡\",\"铁制农具刚刚出现\",\"少数民族大规模入侵\",\"自然灾害频繁发生\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (570, 7, '春秋时期诸侯争霸的直接目的有哪些？', 0, '', '', '', 0, 0, '为了追逐自身的利益，为了争夺霸主地位。', '考查争霸目的。', 0, '[]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (571, 1, '春秋时期诸侯争霸打出的旗号是（　）', 0, '', '', '“尊王攘夷”\n“王侯将相宁有种乎”\n“苍天已死，黄天当立”\n“罢黜百家，尊崇儒术”', 0, 0, 'A', '诸侯争霸打出“尊王攘夷”的旗号，“尊王”可挟天子以令诸侯，“攘夷”是中原诸侯国联合对付非中原诸侯国。', 0, '[\"“尊王攘夷”\",\"“王侯将相宁有种乎”\",\"“苍天已死，黄天当立”\",\"“罢黜百家，尊崇儒术”\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (572, 1, '“攘夷”的含义是（　）', 0, '', '', '中原诸侯国团结起来共同对付和打击非中原区诸侯国\n推翻周天子的统治\n消灭其他所有诸侯\n抵御北方游牧民族南下', 0, 0, 'A', '“尊王”可挟天子以令诸侯，“攘夷”是中原诸侯国联合对付非中原区诸侯国。', 0, '[\"中原诸侯国团结起来共同对付和打击非中原区诸侯国\",\"推翻周天子的统治\",\"消灭其他所有诸侯\",\"抵御北方游牧民族南下\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (573, 7, '诸侯争霸为什么要打出“尊王攘夷”的旗号？', 0, '', '', '', 0, 0, '周王室仍具有天下共主的名分，“尊王”可以挟天子以令诸侯；“攘夷”可以使中原诸侯国团结在一起，共同对付和打击非中原区诸侯国，从而使争霸名正言顺。', '考查“尊王攘夷”旗号的原因。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (574, 1, '春秋时期第一个称霸的诸侯是（　）', 0, '', '', '齐桓公\n晋文公\n楚庄王\n秦穆公', 0, 0, 'A', '齐桓公任用管仲改革，成为春秋首霸；春秋霸主还有晋文公、秦穆公、楚庄王、宋襄公、吴王夫差、越王勾践等。', 0, '[\"齐桓公\",\"晋文公\",\"楚庄王\",\"秦穆公\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (575, 1, '任用管仲改革、成为春秋首霸的是（　）', 0, '', '', '齐桓公\n晋文公\n楚庄王\n秦穆公', 0, 0, 'A', '齐桓公任用管仲改革，成为春秋首霸。', 0, '[\"齐桓公\",\"晋文公\",\"楚庄王\",\"秦穆公\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (576, 7, '春秋时期有哪些著名的霸主？', 0, '', '', '', 0, 0, '齐桓公（春秋首霸）、晋文公、秦穆公、楚庄王、宋襄公、吴王夫差、越王勾践等。', '考查春秋霸主。', 0, '[]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (577, 7, '如何评价春秋时期的诸侯争霸？', 0, '', '', '', 0, 0, '积极影响：有利于实现局部统一，促进民族交融，产生华夏认同观念。消极影响：社会动荡，给社会和人民带来巨大的灾难。', '本题考查争霸战争的双重影响，须辩证评价。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (578, 1, '春秋争霸的积极影响是（　）', 0, '', '', '有利于实现局部统一，促进民族交融，产生华夏认同观念\n彻底消除战乱\n建立中央集权制度\n实现全国统一', 0, 0, 'A', '争霸战争客观上有利于局部统一和民族交融，产生华夏认同观念。', 0, '[\"有利于实现局部统一，促进民族交融，产生华夏认同观念\",\"彻底消除战乱\",\"建立中央集权制度\",\"实现全国统一\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (579, 7, '春秋争霸给社会带来什么消极影响？', 0, '', '', '', 0, 0, '社会动荡不安，给社会和人民带来巨大的灾难。', '考查争霸的消极影响。', 0, '[]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (580, 1, '下列不属于春秋时期经济发展表现的是（　）', 0, '', '', '铁制农具和牛耕尚未出现\n铁制农具和牛耕的使用推广\n手工业分工更加细密\n商业活动逐渐活跃，出现商品交换市场', 0, 0, 'A', '春秋时期铁制农具和牛耕已经出现并推广，是生产力发展的重要表现。', 0, '[\"铁制农具和牛耕尚未出现\",\"铁制农具和牛耕的使用推广\",\"手工业分工更加细密\",\"商业活动逐渐活跃，出现商品交换市场\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (581, 1, '春秋时期生产力发展的重要标志是（　）', 0, '', '', '铁制农具和牛耕的使用推广\n青铜农具普及\n曲辕犁的出现\n筒车的使用', 0, 0, 'A', '春秋时期铁制农具和牛耕出现并推广，是生产力发展的重要标志。', 0, '[\"铁制农具和牛耕的使用推广\",\"青铜农具普及\",\"曲辕犁的出现\",\"筒车的使用\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (582, 7, '春秋时期经济发展有哪些表现？', 0, '', '', '', 0, 0, '农业上铁制农具和牛耕的使用推广；手工业分工更加细密；商业活动逐渐活跃，出现商品交换市场。', '考查春秋经济发展。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (583, 1, '战国七雄指的是（　）', 0, '', '', '齐、楚、秦、燕、赵、魏、韩\n齐、鲁、秦、燕、赵、魏、韩\n齐、楚、秦、晋、赵、魏、韩\n吴、楚、秦、燕、赵、魏、韩', 0, 0, 'A', '战国七雄为齐、楚、秦、燕、赵、魏、韩，可用“东南西北到中间”帮助记忆。', 0, '[\"齐、楚、秦、燕、赵、魏、韩\",\"齐、鲁、秦、燕、赵、魏、韩\",\"齐、楚、秦、晋、赵、魏、韩\",\"吴、楚、秦、燕、赵、魏、韩\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (584, 1, '“三家分晋”中的三家是（　）', 0, '', '', '赵、魏、韩\n齐、楚、燕\n秦、楚、齐\n韩、赵、燕', 0, 0, 'A', '赵、魏、韩三家分晋，与田氏代齐一起反映卿大夫夺权、旧制度瓦解。', 0, '[\"赵、魏、韩\",\"齐、楚、燕\",\"秦、楚、齐\",\"韩、赵、燕\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (585, 7, '战国七雄的局面是怎样形成的？', 0, '', '', '', 0, 0, '齐国由大夫田氏取代（田氏代齐），晋国被赵、魏、韩三家瓜分（三家分晋），卿大夫夺权使维系周王室统治的各种制度走向瓦解，最终形成齐、楚、秦、燕、赵、魏、韩七雄并立的局面。', '考查战国七雄的形成。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (586, 1, '下列战役与成语对应错误的是（　）', 0, '', '', '长平之战——增兵减灶\n桂陵之战——围魏救赵\n马陵之战——增兵减灶\n长平之战——纸上谈兵', 0, 0, 'A', '桂陵之战对应“围魏救赵”，马陵之战对应“增兵减灶”，长平之战对应“纸上谈兵”。', 0, '[\"长平之战——增兵减灶\",\"桂陵之战——围魏救赵\",\"马陵之战——增兵减灶\",\"长平之战——纸上谈兵\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (587, 1, '“围魏救赵”出自哪一战役（　）', 0, '', '', '桂陵之战\n马陵之战\n长平之战\n牧野之战', 0, 0, 'A', '桂陵之战对应围魏救赵，马陵之战对应增兵减灶，长平之战对应纸上谈兵。', 0, '[\"桂陵之战\",\"马陵之战\",\"长平之战\",\"牧野之战\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (588, 7, '战国时期有哪些著名战役？各对应什么成语？', 0, '', '', '', 0, 0, '桂陵之战——围魏救赵；马陵之战——增兵减灶；长平之战——纸上谈兵。', '考查战国著名战役。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (589, 7, '战国时期战争的特点和性质是什么？', 0, '', '', '', 0, 0, '特点：规模大、参兵多、区域广、时间长。性质：兼并（统一）战争，由春秋时期的争霸战争转变为兼并战争；各诸侯国致力于拓展疆域。', '本题考查战国战争的特点与性质，注意“争霸—兼并”的转变。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (590, 1, '战国时期战争的性质是（　）', 0, '', '', '兼并（统一）战争\n争霸战争\n民族战争\n农民战争', 0, 0, 'A', '由春秋时期的争霸战争转变为兼并（统一）战争。', 0, '[\"兼并（统一）战争\",\"争霸战争\",\"民族战争\",\"农民战争\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (591, 7, '战国时期的战争给社会带来哪些影响？', 0, '', '', '', 0, 0, '消极影响：给人民的生命财产带来巨大损失，给社会经济带来巨大破坏。积极影响：客观上推动了当时的政治改革，促进了民族交融和国家统一。', '考查战国战争的影响。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (592, 7, '战国时期各国实行变法的原因和目的是什么？', 0, '', '', '', 0, 0, '原因：①根本原因：铁制农具和牛耕的使用进一步推广，社会生产力不断提高；②政治原因：各诸侯国统治者要求实行变法改革，确立新的政治经济秩序；③军事原因：各诸侯国富国强兵的需要。目的：以求富国强兵，在兼并战争中取胜。', '本题考查商鞅变法的背景，需区分根本原因与目的。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (593, 1, '战国时期各国变法的根本原因是（　）', 0, '', '', '铁制农具和牛耕推广，社会生产力不断提高\n周王室彻底衰微\n战争频繁发生\n百家争鸣的影响', 0, 0, 'A', '根本原因是生产力发展；政治上要求确立新的政治经济秩序，军事上要求富国强兵。', 0, '[\"铁制农具和牛耕推广，社会生产力不断提高\",\"周王室彻底衰微\",\"战争频繁发生\",\"百家争鸣的影响\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (594, 7, '战国时期有哪些国家进行了变法改革？', 0, '', '', '', 0, 0, '魏国李悝变法、楚国吴起变法、赵国赵武灵王胡服骑射军事改革、秦国商鞅变法等。', '考查战国变法概况。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (595, 1, '公元前356年任用商鞅主持变法的是（　）', 0, '', '', '秦孝公\n秦穆公\n秦始皇\n魏文侯', 0, 0, 'A', '公元前356年，秦孝公任用商鞅主持变法。', 0, '[\"秦孝公\",\"秦穆公\",\"秦始皇\",\"魏文侯\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (596, 1, '商鞅变法开始于（　）', 0, '', '', '公元前356年\n公元前221年\n公元前475年\n公元前202年', 0, 0, 'A', '公元前356年，秦孝公任用商鞅主持变法。', 0, '[\"公元前356年\",\"公元前221年\",\"公元前475年\",\"公元前202年\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (597, 7, '商鞅变法由谁支持？何时开始？', 0, '', '', '', 0, 0, '由秦孝公支持，公元前356年开始。', '考查商鞅变法的时间与支持者。', 0, '[]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (598, 1, '商鞅变法中加强中央集权、影响最深远的措施是（　）', 0, '', '', '确立县制，由国君直接派官吏治理\n废除贵族的世袭特权\n建立户籍制度\n严明法度，禁止私斗', 0, 0, 'A', '确立县制、由国君直接派官吏治理，加强了中央集权，是政治措施中影响最深远的一项。', 0, '[\"确立县制，由国君直接派官吏治理\",\"废除贵族的世袭特权\",\"建立户籍制度\",\"严明法度，禁止私斗\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (599, 1, '商鞅变法中建立户籍制度的作用是（　）', 0, '', '', '加强对人民的管理，加强基层管理\n加强中央集权\n提高军队战斗力\n便利赋税征收', 0, 0, 'A', '户籍制度加强对人民的管理；确立县制才是加强中央集权。', 0, '[\"加强对人民的管理，加强基层管理\",\"加强中央集权\",\"提高军队战斗力\",\"便利赋税征收\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (600, 7, '商鞅变法在政治方面有哪些措施？', 0, '', '', '', 0, 0, '①确立县制，由国君直接派官吏治理（加强中央集权，影响最深远）；②废除贵族的世袭特权；③建立户籍制度，加强对人民的管理；④严明法度，禁止私斗。', '考查商鞅变法的政治措施。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (601, 1, '商鞅变法中最能体现新兴地主阶级需求的措施是（　）', 0, '', '', '废除旧的土地制度\n鼓励耕织\n统一度量衡\n奖励军功', 0, 0, 'A', '废除旧的土地制度使封建土地所有制得以建立，最能体现新兴地主阶级的需求。', 0, '[\"废除旧的土地制度\",\"鼓励耕织\",\"统一度量衡\",\"奖励军功\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (602, 1, '商鞅变法中“鼓励耕织”的直接作用是（　）', 0, '', '', '提高人民生产积极性，实现国富\n加强中央集权\n提高军队战斗力\n便利赋税征收', 0, 0, 'A', '生产粮食布帛多的人可免除徭役，有利于提高积极性，实现国富。', 0, '[\"提高人民生产积极性，实现国富\",\"加强中央集权\",\"提高军队战斗力\",\"便利赋税征收\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (603, 7, '商鞅变法的经济措施有哪些？', 0, '', '', '', 0, 0, '①废除旧的土地制度（使封建土地所有制得以建立，最能体现新兴地主阶级的需求）；②鼓励耕织，生产粮食、布帛多的人可免除徭役；③统一度量衡，便利赋税的征收。', '考查商鞅变法的经济措施。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (604, 1, '商鞅变法在军事方面采取的措施是（　）', 0, '', '', '奖励军功，对有军功者授予爵位并赏赐土地\n确立县制\n统一度量衡\n建立户籍制度', 0, 0, 'A', '奖励军功有利于提高军队战斗力，但也损害了旧贵族的利益。', 0, '[\"奖励军功，对有军功者授予爵位并赏赐土地\",\"确立县制\",\"统一度量衡\",\"建立户籍制度\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (605, 1, '商鞅变法奖励军功的直接作用是（　）', 0, '', '', '提高军队战斗力\n加强中央集权\n便利赋税征收\n增加国家财政收入', 0, 0, 'A', '奖励军功、按军功授爵赐地，提高了军队战斗力，实现兵强。', 0, '[\"提高军队战斗力\",\"加强中央集权\",\"便利赋税征收\",\"增加国家财政收入\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (606, 7, '商鞅变法的军事措施损害了谁的利益？为什么？', 0, '', '', '', 0, 0, '损害了旧贵族的利益。因为奖励军功、按军功授予爵位并赏赐土地，打破了旧贵族依靠世袭获得特权的局面，这也是后来商鞅被处死的原因之一。', '考查商鞅变法军事措施的影响。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (607, 7, '商鞅变法的性质和影响是什么？', 0, '', '', '', 0, 0, '性质：一场自上而下的封建地主阶级性质的改革运动。影响：使秦国的综合国力大为增强，提高了军队战斗力，一跃成为最强盛的诸侯国，为以后秦统一中国奠定了基础。', '本题考查商鞅变法的性质与影响，注意“为秦统一奠定基础”的表述。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (608, 1, '商鞅变法后秦国的状况是（　）', 0, '', '', '综合国力大为增强，成为最强盛的诸侯国\n实现了全国统一\n建立起中央集权制度\n废除了奴隶制度', 0, 0, 'A', '商鞅变法使秦国综合国力增强、战斗力提高，成为最强盛诸侯国，为秦统一奠定基础。', 0, '[\"综合国力大为增强，成为最强盛的诸侯国\",\"实现了全国统一\",\"建立起中央集权制度\",\"废除了奴隶制度\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (609, 7, '商鞅变法对秦国历史发展有什么作用？', 0, '', '', '', 0, 0, '使秦国的综合国力大为增强，提高了军队战斗力，一跃成为最强盛的诸侯国，为以后秦统一中国奠定了基础。', '考查商鞅变法的作用。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (610, 7, '商鞅变法成功的原因是什么？给我们什么启示？', 0, '', '', '', 0, 0, '原因：①顺应了历史发展的潮流（根本原因）；②秦孝公的支持；③商鞅个人公正无私，敢于与旧势力坚决斗争，不畏艰难、不怕牺牲。启示：改革要顺应历史发展的潮流，要有创新精神；改革不是一帆风顺的。', '本题考查变法成功的原因与启示，可结合“评判改革成败的方法”作答。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (611, 1, '商鞅变法成功的根本原因是（　）', 0, '', '', '顺应了历史发展的潮流\n秦孝公的强力支持\n商鞅个人的优秀品质\n旧贵族的主动让步', 0, 0, 'A', '根本原因是顺应历史发展潮流；秦孝公支持和商鞅品质是重要原因。', 0, '[\"顺应了历史发展的潮流\",\"秦孝公的强力支持\",\"商鞅个人的优秀品质\",\"旧贵族的主动让步\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (612, 7, '评判改革成功与否的方法是什么？', 0, '', '', '', 0, 0, '要放在特定的历史环境中考察，看其是否顺应历史发展的潮流、是否推动社会的发展。', '考查评判改革成败的标准。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (613, 1, '战国时期农业发展的主要表现是（　）', 0, '', '', '铁制农具和牛耕进一步推广，修建都江堰等水利工程\n出现曲辕犁和筒车\n开始使用青铜农具\n推广代田法', 0, 0, 'A', '战国时期铁制农具和牛耕进一步推广，各国兴修水利，秦国修都江堰。曲辕犁、筒车是唐朝的。', 0, '[\"铁制农具和牛耕进一步推广，修建都江堰等水利工程\",\"出现曲辕犁和筒车\",\"开始使用青铜农具\",\"推广代田法\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (614, 1, '战国时期手工业发展的表现是（　）', 0, '', '', '冶铁、制盐、纺织等手工业进一步发展\n出现资本主义萌芽\n机器生产取代手工劳动\n官营手工业完全消失', 0, 0, 'A', '战国时期冶铁、制盐、纺织等手工业进一步发展，商业活动更加活跃。', 0, '[\"冶铁、制盐、纺织等手工业进一步发展\",\"出现资本主义萌芽\",\"机器生产取代手工劳动\",\"官营手工业完全消失\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (615, 7, '战国时期商业发展有哪些表现？', 0, '', '', '', 0, 0, '商品交换更加频繁，出现许多商品交换市场，金属货币广泛流通，城市日益繁荣。', '考查战国商业发展。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (616, 1, '战国时期由秦国蜀郡守李冰主持修建的水利工程是（　）', 0, '', '', '都江堰\n郑国渠\n灵渠\n大运河', 0, 0, 'A', '都江堰由李冰主持修建，兼具防洪、灌溉、水运等功能，使成都平原成为“天府之国”。', 0, '[\"都江堰\",\"郑国渠\",\"灵渠\",\"大运河\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (617, 1, '都江堰的主要功能是（　）', 0, '', '', '防洪、灌溉、水运\n军事防御\n调节气候\n沟通南北水系', 0, 0, 'A', '都江堰是集防洪、灌溉、水运于一体的综合水利工程。', 0, '[\"防洪、灌溉、水运\",\"军事防御\",\"调节气候\",\"沟通南北水系\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (618, 7, '都江堰的修建有什么意义？', 0, '', '', '', 0, 0, '使成都平原成为沃野，促进了秦国农业的发展，为秦统一六国提供了物质基础；工程历经两千多年仍在发挥作用，体现了古代劳动人民的智慧。', '考查都江堰的意义。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (619, 1, '百家争鸣中各学派争论的焦点是（　）', 0, '', '', '如何治理社会，即建立什么样的社会秩序\n是否统一文字\n如何进行变法\n如何发展农业生产', 0, 0, 'A', '百家争鸣争论的焦点是如何治理社会，即建立什么样的社会秩序，争的是国家的治理方略。', 0, '[\"如何治理社会，即建立什么样的社会秩序\",\"是否统一文字\",\"如何进行变法\",\"如何发展农业生产\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (620, 1, '下列不属于“百家”中主要学派的是（　）', 0, '', '', '基督教\n儒家\n道家\n法家', 0, 0, 'A', '主要学派有儒、墨、道、法、阴阳、杂、名、纵横、兵、小说等十家。', 0, '[\"基督教\",\"儒家\",\"道家\",\"法家\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (621, 7, '“百家争鸣”的含义是什么？', 0, '', '', '', 0, 0, '“百”是泛指，意为数量多，主要分为儒家、墨家、道家、法家、阴阳家、杂家、名家、纵横家、兵家、小说家等；“争鸣”指各学派或思想家著书立说、广收门徒、相互辩难，争相发表见解、提出治国救世的主张。', '考查百家争鸣的含义。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (622, 7, '百家争鸣的时代背景是什么？', 0, '', '', '', 0, 0, '①政治大动荡：分封制瓦解，旧制度分崩离析，士阶层崛起；②经济大发展：铁犁牛耕推广，生产力提高，促进了封建经济发展，为文化繁荣提供了物质基础；③文化大繁荣：私学兴起，为学术繁荣提供了阵地。', '本题考查百家争鸣的背景，按政治、经济、文化三个维度归纳。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (623, 1, '百家争鸣中“文化大繁荣”的重要表现是（　）', 0, '', '', '私学兴起\n设立太学\n罢黜百家\n八股取士', 0, 0, 'A', '私学兴起，为学术繁荣提供了阵地。', 0, '[\"私学兴起\",\"设立太学\",\"罢黜百家\",\"八股取士\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (624, 7, '为什么说经济发展为百家争鸣提供了物质基础？', 0, '', '', '', 0, 0, '铁犁牛耕推广、生产力提高，促进了封建经济发展，使一部分人能够脱离生产从事学术文化活动，为思想文化的繁荣提供了物质基础。', '考查经济与思想文化的关系。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (625, 1, '百家争鸣出现的根本原因是（　）', 0, '', '', '春秋战国时期经济大发展、政治大动荡、社会大变革\n孔子创办私学\n各诸侯国重视人才\n铁制农具的发明', 0, 0, 'A', '百家争鸣的根本原因是春秋战国时期处于经济大发展、政治大动荡、社会大变革的时代。', 0, '[\"春秋战国时期经济大发展、政治大动荡、社会大变革\",\"孔子创办私学\",\"各诸侯国重视人才\",\"铁制农具的发明\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (626, 1, '百家争鸣反映的社会本质是（　）', 0, '', '', '社会大变革在思想文化领域的反映\n统治者提倡学术的结果\n知识分子争名夺利\n外来文化的传播', 0, 0, 'A', '百家争鸣是春秋战国社会大变革在思想文化领域的反映。', 0, '[\"社会大变革在思想文化领域的反映\",\"统治者提倡学术的结果\",\"知识分子争名夺利\",\"外来文化的传播\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (627, 7, '为什么说社会大变革是百家争鸣的根本原因？', 0, '', '', '', 0, 0, '春秋战国时期经济大发展、政治大动荡、社会大变革，各阶级、各阶层纷纷从自身利益出发提出治理社会的主张，形成思想解放的潮流，所以说社会大变革是根本原因。', '考查百家争鸣的根本原因。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (628, 1, '下列学派与代表人物对应正确的是（　）', 0, '', '', '儒家——孔子\n道家——韩非\n法家——庄子\n墨家——孙武', 0, 0, 'A', '孔子是儒家创始人；韩非是法家代表，庄子是道家代表，孙武是兵家代表。', 0, '[\"儒家——孔子\",\"道家——韩非\",\"法家——庄子\",\"墨家——孙武\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (629, 1, '主张“兼爱”“非攻”的学派是（　）', 0, '', '', '墨家\n儒家\n法家\n道家', 0, 0, 'A', '墨家主张兼爱、非攻、尚贤、节俭；儒家讲仁、礼；法家主张以法治国；道家主张无为而治。', 0, '[\"墨家\",\"儒家\",\"法家\",\"道家\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (630, 7, '列举战国时期各主要学派的代表人物（各一位）。', 0, '', '', '', 0, 0, '儒家：孟子、荀子；道家：庄子；法家：韩非；墨家：墨子；兵家：孙武、孙膑。', '考查各学派代表人物。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (631, 7, '孔子的思想和教育贡献有哪些？', 0, '', '', '', 0, 0, '思想上，核心是“仁”，主张“为政以德”，反对苛政；教育上，提出“有教无类”，创办私学、广收门徒，注重因材施教，整理《诗》《书》等文化典籍。其言论被弟子整理成《论语》。', '本题考查孔子，注意思想与教育两方面分别作答。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (632, 1, '孔子的言论被弟子整理成（　）', 0, '', '', '《论语》\n《春秋》\n《诗经》\n《道德经》', 0, 0, 'A', '孔子的言论由弟子整理成《论语》。', 0, '[\"《论语》\",\"《春秋》\",\"《诗经》\",\"《道德经》\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (633, 7, '孔子在教育方面有哪些贡献？', 0, '', '', '', 0, 0, '创办私学，广收门徒，主张“有教无类”，注重因材施教；整理《诗》《书》等文化典籍；其言行被弟子整理成《论语》。', '考查孔子的教育贡献。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (634, 1, '百家争鸣在中国思想文化史上的地位是（　）', 0, '', '', '中国古代第一次思想文化发展的高峰\n中国第一次统一思想的运动\n儒家思想开始成为正统思想的标志\n中国近代思想解放的开端', 0, 0, 'A', '百家争鸣促进了思想和学术的繁荣，成为中国古代第一次思想文化发展的高峰，为中国古代文化发展奠定基础。', 0, '[\"中国古代第一次思想文化发展的高峰\",\"中国第一次统一思想的运动\",\"儒家思想开始成为正统思想的标志\",\"中国近代思想解放的开端\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (635, 1, '百家争鸣为中国古代文化的发展（　）', 0, '', '', '奠定了基础\n画上了句号\n造成了断裂\n没有产生影响', 0, 0, 'A', '百家争鸣为中国古代文化的发展奠定了基础，对后世影响十分深远。', 0, '[\"奠定了基础\",\"画上了句号\",\"造成了断裂\",\"没有产生影响\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (636, 7, '百家争鸣对中国思想文化发展有什么深远影响？', 0, '', '', '', 0, 0, '促进了思想和学术的繁荣，成为中国古代第一次思想文化发展的高峰，为中国古代文化的发展奠定了基础，对后世有十分重要而深远的影响。', '考查百家争鸣的影响。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (637, 7, '面对优秀传统文化我们应持什么态度？', 0, '', '', '', 0, 0, '要弘扬优秀传统文化，坚定中华文化自信；取其精华、去其糟粕，继承和发扬传统文化中的优秀成果，为社会主义现代化建设和实现中华民族伟大复兴的中国梦作贡献。', '本题考查对待传统文化的态度，关键是“取其精华、去其糟粕”。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (638, 1, '对待传统文化的正确态度是（　）', 0, '', '', '取其精华，去其糟粕\n全盘肯定，照搬照抄\n全盘否定，彻底抛弃\n不加区分地兼收并蓄', 0, 0, 'A', '对待传统文化要取精去糟，继承和发扬优秀成果。', 0, '[\"取其精华，去其糟粕\",\"全盘肯定，照搬照抄\",\"全盘否定，彻底抛弃\",\"不加区分地兼收并蓄\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (639, 7, '我们应该怎样继承和弘扬中华优秀传统文化？', 0, '', '', '', 0, 0, '弘扬优秀传统文化，坚定中华文化自信；取其精华、去其糟粕，继承和发扬优秀文化成果，为社会主义现代化建设和实现中华民族伟大复兴的中国梦作贡献。', '考查对待传统文化的态度。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (640, 1, '我国历史上第一次有确切日期的日食记载出自（　）', 0, '', '', '《诗经》\n《春秋》\n《夏小正》\n《黄帝内经》', 0, 0, 'A', '商朝甲骨文已有日食、月食记载；西周《诗经》中有我国历史上第一次有确切日期的日食记载。', 0, '[\"《诗经》\",\"《春秋》\",\"《夏小正》\",\"《黄帝内经》\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (641, 1, '商朝甲骨文中已有关于什么的记载（　）', 0, '', '', '日食、月食\n二十四节气\n彗星回归周期\n太阳黑子', 0, 0, 'A', '商朝甲骨文中已有日食、月食的记载。', 0, '[\"日食、月食\",\"二十四节气\",\"彗星回归周期\",\"太阳黑子\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (642, 7, '夏商周时期的天文成就有哪些？', 0, '', '', '', 0, 0, '商朝甲骨文中有日食、月食的记载；西周《诗经》中有我国历史上第一次有确切日期的日食记载。', '考查夏商周天文成就。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (643, 1, '商朝历法的最大成就是（　）', 0, '', '', '干支纪日法\n二十四节气\n《夏小正》\n阴阳合历', 0, 0, 'A', '干支纪日法是商朝历法的最大成就，是现今已知世界最早的纪日方法。', 0, '[\"干支纪日法\",\"二十四节气\",\"《夏小正》\",\"阴阳合历\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (644, 1, '我国古代历法采用阴阳合历，以什么作为一年（　）', 0, '', '', '太阳的运动周期\n月亮的圆缺周期\n闰月的周期\n星辰的位置变化', 0, 0, 'A', '阴阳合历以太阳运动周期作为年，以月亮圆缺周期作为月，以闰月协调年月关系。', 0, '[\"太阳的运动周期\",\"月亮的圆缺周期\",\"闰月的周期\",\"星辰的位置变化\"]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (645, 7, '夏商周时期的历法成就有哪些？', 0, '', '', '', 0, 0, '夏朝已有历法《夏小正》；商朝历法逐渐完备，干支纪日法是商朝历法的最大成就，是现今已知世界最早的纪日方法；战国时期人们测定出二十四节气，中国古代历法采用阴阳合历。', '考查历法成就。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (646, 1, '二十四节气测定于（　）', 0, '', '', '战国时期\n夏朝\n商朝\n西汉', 0, 0, 'A', '战国时期人们测定出一年二十四节气，它反映了一年四季的变化，被称为中国第五大发明。', 0, '[\"战国时期\",\"夏朝\",\"商朝\",\"西汉\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (647, 1, '二十四节气被称为（　）', 0, '', '', '中国第五大发明\n中国四大发明之一\n世界第八大奇迹\n我国最早的历法', 0, 0, 'A', '二十四节气被称为中国第五大发明。', 0, '[\"中国第五大发明\",\"中国四大发明之一\",\"世界第八大奇迹\",\"我国最早的历法\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (648, 7, '二十四节气有什么作用？', 0, '', '', '', 0, 0, '反映了一年四季的变化，表明天文学与农学的重要关系以及天文观测对农业生产的巨大影响。', '考查二十四节气的意义。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (649, 1, '发明切脉诊法、使用望闻问切四诊法的名医是（　）', 0, '', '', '扁鹊\n张仲景\n华佗\n李时珍', 0, 0, 'A', '扁鹊发明切脉诊法，使用望、闻、问、切四诊法。', 0, '[\"扁鹊\",\"张仲景\",\"华佗\",\"李时珍\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (650, 1, '四诊法指的是（　）', 0, '', '', '望、闻、问、切\n望、触、叩、听\n汗、吐、下、和\n针、灸、药、石', 0, 0, 'A', '扁鹊使用望、闻、问、切四诊法诊断疾病。', 0, '[\"望、闻、问、切\",\"望、触、叩、听\",\"汗、吐、下、和\",\"针、灸、药、石\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (651, 7, '扁鹊在医学上有什么贡献？', 0, '', '', '', 0, 0, '发明切脉诊法，总结并使用望、闻、问、切四诊法诊断疾病，为我国传统医学的发展作出重要贡献。', '考查扁鹊的医学贡献。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (652, 1, '中医学的奠基之作是（　）', 0, '', '', '《黄帝内经》\n《伤寒杂病论》\n《神农本草经》\n《千金方》', 0, 0, 'A', '《黄帝内经》是一部重要的中医理论著作，是中医学的奠基之作。', 0, '[\"《黄帝内经》\",\"《伤寒杂病论》\",\"《神农本草经》\",\"《千金方》\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (653, 1, '《黄帝内经》的价值在于（　）', 0, '', '', '奠定中医学的理论基础\n记载了最早的医案\n发明了麻沸散\n创立了五禽戏', 0, 0, 'A', '《黄帝内经》是重要的中医理论著作，是中医学的奠基之作。', 0, '[\"奠定中医学的理论基础\",\"记载了最早的医案\",\"发明了麻沸散\",\"创立了五禽戏\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (654, 7, '《黄帝内经》在医学史上有什么地位？', 0, '', '', '', 0, 0, '它是一部重要的中医理论著作，是中医学的奠基之作。', '考查《黄帝内经》的地位。', 0, '[]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (655, 1, '甲骨文首次被发现于1899年，发现者是（　）', 0, '', '', '王懿荣\n王国维\n郭沫若\n罗振玉', 0, 0, 'A', '1899年清朝官员王懿荣最早发现甲骨文。甲骨文是商周时期刻写在龟甲和牛、羊等兽骨上的文字。', 0, '[\"王懿荣\",\"王国维\",\"郭沫若\",\"罗振玉\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (656, 1, '甲骨文是刻写在什么上面的文字（　）', 0, '', '', '龟甲和牛、羊等兽骨\n青铜器\n竹简\n丝帛', 0, 0, 'A', '甲骨文是商周时期刻写在龟甲和牛、羊等兽骨上的文字。', 0, '[\"龟甲和牛、羊等兽骨\",\"青铜器\",\"竹简\",\"丝帛\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (657, 7, '甲骨文是怎样被发现的？', 0, '', '', '', 0, 0, '1899年清朝官员王懿荣首先发现了甲骨文。甲骨文是商周时期刻写在龟甲和牛、羊等兽骨上的文字。', '考查甲骨文的发现。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (658, 7, '甲骨文有什么地位和史学价值？', 0, '', '', '', 0, 0, '地位：甲骨文已经具备了汉字的基本结构，是汉字发展的重要阶段，也是我国已发现的古代文字中年代最早、体系较为完整的成熟文字。史学价值：目前所知，我国有文字可考的历史从商朝开始。', '本题考查甲骨文地位与史学价值，两句结论要准确。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (659, 1, '我国有文字可考的历史从何时开始（　）', 0, '', '', '商朝\n夏朝\n西周\n春秋', 0, 0, 'A', '甲骨文是我国已发现的年代最早、体系较为完整的成熟文字，我国有文字可考的历史从商朝开始。', 0, '[\"商朝\",\"夏朝\",\"西周\",\"春秋\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (660, 7, '甲骨文为什么被认为是成熟的文字？', 0, '', '', '', 0, 0, '甲骨文已经具备了汉字的基本结构，是汉字发展的重要阶段，也是我国已发现的古代文字中年代最早、体系较为完整的成熟文字。', '考查甲骨文的地位。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (661, 1, '甲骨文中“日”“田”等字采用的造字方法是（　）', 0, '', '', '象形\n指事\n会意\n形声', 0, 0, 'A', '象形是用图形、线条把物体的外形特征勾画出来，如日、田；指事如上、下；会意如明、从；形声如河、柄。', 0, '[\"象形\",\"指事\",\"会意\",\"形声\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (662, 1, '“明”“从”等字采用的造字方法是（　）', 0, '', '', '会意\n象形\n指事\n形声', 0, 0, 'A', '会意是把两个或两个以上独体字结合起来表示新意义，如明、从、意、章。', 0, '[\"会意\",\"象形\",\"指事\",\"形声\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (663, 7, '甲骨文的主要造字方法有哪些？请各举一例。', 0, '', '', '', 0, 0, '象形（日、田）、指事（上、下）、会意（明、从）、形声（河、柄）；此外还有假借、转注等用字方法。', '考查甲骨文造字法。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (664, 1, '目前已知最重的青铜器是（　）', 0, '', '', '司母戊鼎\n四羊方尊\n何尊\n毛公鼎', 0, 0, 'A', '青铜器代表有四羊方尊、司母戊鼎（最重）、何尊等；商周时期青铜铸造已采用“泥范铸造法”。', 0, '[\"司母戊鼎\",\"四羊方尊\",\"何尊\",\"毛公鼎\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (665, 1, '商周时期青铜铸造采用的方法是（　）', 0, '', '', '泥范铸造法\n失蜡法\n翻砂法\n锻造法', 0, 0, 'A', '商周时期青铜铸造已采用“泥范铸造法”，工艺高超。', 0, '[\"泥范铸造法\",\"失蜡法\",\"翻砂法\",\"锻造法\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (666, 7, '青铜器有什么特点和功能？', 0, '', '', '', 0, 0, '特点：分布广泛、种类丰富、数量众多、规模宏大、组织严密、分工细致、工艺高超。功能：主要用于祭祀及军事等方面，成为王公贵族身份地位乃至国家权力的象征。', '考查青铜器的特点与功能。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (667, 1, '商周时期铸刻在青铜器上的文字被称为（　）', 0, '', '', '金文（铭文）\n甲骨文\n小篆\n隶书', 0, 0, 'A', '商朝中晚期开始，钟、鼎等青铜器上铸刻的文字被称为“金文”，也叫“铭文”。', 0, '[\"金文（铭文）\",\"甲骨文\",\"小篆\",\"隶书\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (668, 1, '金文开始出现于（　）', 0, '', '', '商朝中晚期\n夏朝\n西周晚期\n战国时期', 0, 0, 'A', '商朝中晚期开始，青铜器上铸刻文字，被称为金文（铭文）。', 0, '[\"商朝中晚期\",\"夏朝\",\"西周晚期\",\"战国时期\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (669, 7, '什么是金文？', 0, '', '', '', 0, 0, '商朝中晚期开始，钟、鼎等青铜器上铸刻的文字被称为“金文”，也叫“铭文”。', '考查金文的概念。', 0, '[]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (670, 1, '三星堆遗址位于（　）', 0, '', '', '四川广汉\n浙江余杭\n山西襄汾\n河南安阳', 0, 0, 'A', '三星堆遗址位于四川广汉，是夏商周时期丰富多彩的古蜀文明，表明它与中原王朝具有密切关系，体现中华文明多元一体。', 0, '[\"四川广汉\",\"浙江余杭\",\"山西襄汾\",\"河南安阳\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (671, 1, '三星堆遗址的年代是（　）', 0, '', '', '前1201—前1012年\n前2070—前1600年\n前1046—前771年\n前221—前207年', 0, 0, 'A', '三星堆遗址位于四川广汉，年代为前1201—前1012年。', 0, '[\"前1201—前1012年\",\"前2070—前1600年\",\"前1046—前771年\",\"前221—前207年\"]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (672, 7, '三星堆遗址的发现有什么意义？', 0, '', '', '', 0, 0, '表明古蜀文明与中原王朝具有密切关系，反映了中华文明多元一体的特征。', '考查三星堆的意义。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (673, 1, '《诗经》分为“风”“雅”“颂”三部分，共有诗歌（　）', 0, '', '', '305篇\n300篇\n350篇\n160篇', 0, 0, 'A', '《诗经》是我国现存第一部诗歌总集，共305篇，分为风、雅、颂三部分，保存了丰富的先秦史料。', 0, '[\"305篇\",\"300篇\",\"350篇\",\"160篇\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (674, 1, '《诗经》的内容分为（　）', 0, '', '', '风、雅、颂\n赋、比、兴\n经、史、子\n诗、书、礼', 0, 0, 'A', '《诗经》共305篇，分为“风”“雅”“颂”三部分。', 0, '[\"风、雅、颂\",\"赋、比、兴\",\"经、史、子\",\"诗、书、礼\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (675, 7, '《诗经》的地位和意义是什么？', 0, '', '', '', 0, 0, '《诗经》是我国现存第一部诗歌总集，共305篇，分为“风”“雅”“颂”三部分，反映现实、内容丰富，保存了丰富的先秦史料。', '考查《诗经》的地位。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (676, 1, '楚辞的代表人物是（　）', 0, '', '', '屈原\n孔子\n司马迁\n曹操', 0, 0, 'A', '楚辞以屈原等人为代表，吸取民歌精华、采用楚国方言创作，与《诗经》同为我国古典诗歌的两大源头。', 0, '[\"屈原\",\"孔子\",\"司马迁\",\"曹操\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (677, 1, '楚辞创作采用的语言是（　）', 0, '', '', '楚国方言\n中原雅言\n关中方言\n吴地方言', 0, 0, 'A', '楚辞吸收民歌精华、采用楚国方言创作。', 0, '[\"楚国方言\",\"中原雅言\",\"关中方言\",\"吴地方言\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (678, 7, '楚辞是怎样的一种诗体？', 0, '', '', '', 0, 0, '是吸取民歌精华、采用楚国方言、以浓郁的情感和丰富的想象创作出的新诗体，代表人物是屈原，与《诗经》同为我国古典诗歌的两大源头。', '考查楚辞。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (679, 7, '秦能够统一六国的原因有哪些？', 0, '', '', '', 0, 0, '①社会趋势：各国之间的战争影响社会稳定，广大民众期盼结束战乱、过上安定生活；②综合实力：秦国经过商鞅变法，在经济和军事上超过东方六国，具备了统一的实力；③个人因素：秦王嬴政即位后，积极筹划统一大计。', '本题考查秦统一的背景，按社会趋势、综合实力、个人因素三点归纳。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (680, 1, '秦具备统一六国的实力，主要得益于（　）', 0, '', '', '商鞅变法\n兴修都江堰\n百家争鸣\n铁制农具的出现', 0, 0, 'A', '秦国经过商鞅变法，在经济和军事上超过东方六国，具备统一的实力。', 0, '[\"商鞅变法\",\"兴修都江堰\",\"百家争鸣\",\"铁制农具的出现\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (681, 7, '秦统一六国具备哪些有利条件？', 0, '', '', '', 0, 0, '①社会趋势：各国战争影响社会稳定，民众期盼结束战乱；②综合实力：秦国经过商鞅变法，经济军事上超过东方六国；③个人因素：秦王嬴政即位后积极筹划统一大计；④秦采取远交近攻、各个击破的方针。', '考查秦统一的条件。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (682, 1, '秦灭六国的顺序是（　）', 0, '', '', '韩、赵、魏、楚、燕、齐\n齐、楚、燕、韩、赵、魏\n赵、韩、魏、燕、楚、齐\n韩、魏、赵、齐、楚、燕', 0, 0, 'A', '公元前230—前221年，秦采取远交近攻、各个击破的方针，按韩、赵、魏、楚、燕、齐的顺序灭六国。', 0, '[\"韩、赵、魏、楚、燕、齐\",\"齐、楚、燕、韩、赵、魏\",\"赵、韩、魏、燕、楚、齐\",\"韩、魏、赵、齐、楚、燕\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (683, 1, '秦灭六国、完成统一的时间是（　）', 0, '', '', '公元前221年\n公元前230年\n公元前202年\n公元前209年', 0, 0, 'A', '公元前230—前221年秦灭六国，前221年完成统一。', 0, '[\"公元前221年\",\"公元前230年\",\"公元前202年\",\"公元前209年\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (684, 7, '秦灭六国采取了什么战略方针？', 0, '', '', '', 0, 0, '采取远交近攻、各个击破的方针，从公元前230年到公元前221年，按韩、赵、魏、楚、燕、齐的顺序灭掉六国。', '考查秦统一的战略。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (685, 1, '秦朝建立于公元前221年，建立者是（　）', 0, '', '', '秦王嬴政\n秦孝公\n秦穆公\n刘邦', 0, 0, 'A', '公元前221年秦王嬴政建立秦朝，定都咸阳。', 0, '[\"秦王嬴政\",\"秦孝公\",\"秦穆公\",\"刘邦\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (686, 1, '秦朝的都城是（　）', 0, '', '', '咸阳\n长安\n洛阳\n镐京', 0, 0, 'A', '秦朝定都咸阳（今陕西咸阳）。', 0, '[\"咸阳\",\"长安\",\"洛阳\",\"镐京\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (687, 7, '秦朝建立的基本情况如何？', 0, '', '', '', 0, 0, '公元前221年，秦王嬴政（秦始皇）建立秦朝，定都咸阳（今陕西咸阳）。', '考查秦朝建立。', 0, '[]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (688, 7, '秦的统一有什么意义？秦朝的历史地位如何？', 0, '', '', '', 0, 0, '意义：结束了春秋战国长期分裂混乱的局面，是历史发展的必然结果，有利于社会稳定，促进经济的恢复和发展，有利于各民族的交流和发展。地位：秦朝是我国历史上第一个统一多民族的封建国家。', '本题考查秦统一的意义与地位，注意“第一个统一多民族的封建国家”这一结论。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (689, 1, '秦朝在我国历史上的地位是（　）', 0, '', '', '我国历史上第一个统一多民族的封建国家\n我国历史上第二个奴隶制王朝\n我国历史上第一个奴隶制王朝\n我国历史上第一个大一统的社会主义国家', 0, 0, 'A', '秦朝是我国历史上第一个统一多民族的封建国家。', 0, '[\"我国历史上第一个统一多民族的封建国家\",\"我国历史上第二个奴隶制王朝\",\"我国历史上第一个奴隶制王朝\",\"我国历史上第一个大一统的社会主义国家\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (690, 7, '秦的统一对经济发展和民族关系有什么影响？', 0, '', '', '', 0, 0, '秦的统一有利于社会稳定，促进经济的恢复和发展，也有利于各民族之间的交流和发展。', '考查秦统一的影响。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (691, 1, '秦朝中央官制中负责监察的官员是（　）', 0, '', '', '御史大夫\n丞相\n太尉\n郡守', 0, 0, 'A', '秦朝中央设丞相、太尉、御史大夫，合称“三公”，分别掌管行政、军事和监察。', 0, '[\"御史大夫\",\"丞相\",\"太尉\",\"郡守\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (692, 1, '秦朝中央“三公”中掌管行政的是（　）', 0, '', '', '丞相\n太尉\n御史大夫\n郡守', 0, 0, 'A', '丞相掌行政，太尉掌军事，御史大夫掌监察。', 0, '[\"丞相\",\"太尉\",\"御史大夫\",\"郡守\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (693, 7, '秦朝三公九卿制的内容和作用是什么？', 0, '', '', '', 0, 0, '皇帝之下设丞相、太尉、御史大夫，称为“三公”，分别掌管行政、军事和监察；丞相之下设置“九卿”。作用：减轻皇帝负担，分工明确，有利于提高行政效率。', '考查三公九卿制。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (694, 7, '秦朝推行郡县制有什么作用和历史地位？', 0, '', '', '', 0, 0, '作用：加强中央集权，维护国家统一。地位：郡县制的普遍推行，开创了此后我国历代王朝地方行政的基本模式。', '本题考查郡县制，作用与地位要分别表述。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (695, 1, '秦朝在地方推行的行政制度是（　）', 0, '', '', '郡县制\n分封制\n行省制\n三省六部制', 0, 0, 'A', '秦朝在地方推行郡县制，郡县长官由中央任免。', 0, '[\"郡县制\",\"分封制\",\"行省制\",\"三省六部制\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (696, 7, '秦朝为什么要在地方推行郡县制？', 0, '', '', '', 0, 0, '为了加强中央集权、维护国家统一。郡县制的普遍推行，开创了此后我国历代王朝地方行政的基本模式。', '考查郡县制的目的与地位。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (697, 1, '秦朝建立的中央集权制度的影响是（　）', 0, '', '', '使国家一切权力高度集中于中央政府，奠定了后世政治制度的框架\n削弱了皇权，加强了地方势力\n导致地方割据局面长期存在\n恢复了西周的分封制', 0, 0, 'A', '秦朝建立的中央集权制度使国家一切权力高度集中在中央政府，奠定了后世政治制度的框架，对以后历史发展影响深远。', 0, '[\"使国家一切权力高度集中于中央政府，奠定了后世政治制度的框架\",\"削弱了皇权，加强了地方势力\",\"导致地方割据局面长期存在\",\"恢复了西周的分封制\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (698, 1, '秦朝中央集权制度对后世的影响是（　）', 0, '', '', '奠定了后世政治制度的框架\n被后世完全废除\n阻碍了历史发展\n只对秦朝起作用', 0, 0, 'A', '秦朝中央集权制度奠定了后世政治制度的框架，对以后历史的发展影响深远。', 0, '[\"奠定了后世政治制度的框架\",\"被后世完全废除\",\"阻碍了历史发展\",\"只对秦朝起作用\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (699, 7, '秦朝中央集权制度是怎样建立起来的？', 0, '', '', '', 0, 0, '秦始皇通过建立皇帝制度、在中央设三公九卿制、在地方推行郡县制，把国家一切权力高度集中到中央政府，从而建立起中央集权制度。', '考查中央集权制度的建立。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (700, 1, '下列不属于秦始皇巩固统一措施的是（　）', 0, '', '', '颁布推恩令\n统一文字\n统一货币\n统一度量衡', 0, 0, 'A', '推恩令是汉武帝时期的措施；秦始皇统一文字、货币、度量衡，还统一车轨、修长城、开灵渠等。', 0, '[\"颁布推恩令\",\"统一文字\",\"统一货币\",\"统一度量衡\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (701, 1, '为便利中原与岭南的交通，秦始皇派人开凿了（　）', 0, '', '', '灵渠\n都江堰\n郑国渠\n大运河', 0, 0, 'A', '秦始皇派人开凿灵渠，沟通湘江和漓江，便利了中原与岭南的交通。', 0, '[\"灵渠\",\"都江堰\",\"郑国渠\",\"大运河\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (702, 7, '秦始皇为巩固统一采取了哪些措施？', 0, '', '', '', 0, 0, '统一文字、统一货币、统一度量衡，统一车轨，修驰道，开凿灵渠，北击匈奴并修筑长城等。', '考查巩固统一的措施。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (703, 7, '有人称秦始皇为“千古一帝”，也有人称其为“暴君”，请分别说明理由。', 0, '', '', '', 0, 0, '“千古一帝”的理由：①统一六国，建立我国历史上第一个统一多民族的封建国家；②首创中国历史上延续两千多年的专制主义中央集权制度；③统一文字、货币、度量衡等，巩固了统一的多民族国家。“暴君”的理由：①统治时期赋税沉重，徭役兵役繁重，刑罚残酷，人民生活困苦；②实行“焚书坑儒”，钳制思想、摧残文化。', '本题考查对秦始皇的评价，需一分为二、史论结合。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (704, 1, '下列属于秦始皇历史功绩的是（　）', 0, '', '', '建立我国历史上第一个统一多民族的封建国家\n焚书坑儒\n赋税沉重\n刑罚严酷', 0, 0, 'A', '统一六国、首创中央集权制度、统一文字货币度量衡是功绩；焚书坑儒、赋役繁重、刑罚严酷是过失。', 0, '[\"建立我国历史上第一个统一多民族的封建国家\",\"焚书坑儒\",\"赋税沉重\",\"刑罚严酷\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (705, 7, '我们应该怎样评价秦始皇？', 0, '', '', '', 0, 0, '应一分为二地评价。功绩：统一六国，建立我国历史上第一个统一多民族的封建国家；首创专制主义中央集权制度；统一文字、货币、度量衡，巩固统一。过失：赋税沉重、徭役兵役繁重、刑罚残酷，实行“焚书坑儒”。总体来看功大于过。', '考查对秦始皇的评价。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (706, 1, '下列不属于秦始皇暴政表现的是（　）', 0, '', '', '轻徭薄赋，休养生息\n赋税沉重\n徭役兵役繁重\n刑罚严苛', 0, 0, 'A', '秦始皇暴政表现为赋税沉重、徭役兵役繁重、刑罚严苛、“焚书坑儒”；轻徭薄赋、休养生息是汉初政策。', 0, '[\"轻徭薄赋，休养生息\",\"赋税沉重\",\"徭役兵役繁重\",\"刑罚严苛\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (707, 1, '秦朝“徭役兵役繁重”的直接后果是（　）', 0, '', '', '大量劳动力脱离生产，人民不堪重负\n促进了经济发展\n加强了中央集权\n提高了军队战斗力', 0, 0, 'A', '徭役兵役繁重使大量劳动力脱离农业生产，人民生活困苦。', 0, '[\"大量劳动力脱离生产，人民不堪重负\",\"促进了经济发展\",\"加强了中央集权\",\"提高了军队战斗力\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (708, 7, '秦始皇的暴政表现在哪些方面？', 0, '', '', '', 0, 0, '①赋税沉重；②徭役兵役繁重；③刑罚严苛；④“焚书坑儒”。', '考查秦的暴政表现。', 0, '[]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (709, 7, '“焚书坑儒”的目的是什么？产生了什么影响？', 0, '', '', '', 0, 0, '目的：巩固专制主义中央集权制度。影响：禁锢了人们的思想和言论，焚毁了许多文化典籍，是一场思想文化方面的浩劫，对后世产生了恶劣影响。', '本题考查“焚书坑儒”，目的与影响分点作答。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (710, 1, '“焚书坑儒”发生在哪位皇帝在位时期（　）', 0, '', '', '秦始皇\n秦二世\n汉武帝\n汉高祖', 0, 0, 'A', '“焚书坑儒”是秦始皇为巩固专制主义中央集权而采取的措施。', 0, '[\"秦始皇\",\"秦二世\",\"汉武帝\",\"汉高祖\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (711, 7, '为什么说“焚书坑儒”是一场思想文化浩劫？', 0, '', '', '', 0, 0, '它焚毁了许多文化典籍，禁锢了人们的思想和言论，摧残了文化，对后世产生了恶劣影响，因此是一场思想文化方面的浩劫。', '考查“焚书坑儒”的影响。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (712, 1, '下列属于秦二世暴政史实的是（　）', 0, '', '', '沙丘政变，逼死扶苏\n实行休养生息政策\n分封诸侯以巩固统治\n统一文字、货币和度量衡', 0, 0, 'A', '秦二世通过沙丘政变逼死扶苏，残害手足与忠良，残酷剥削民众，对民众的压迫更为残酷。', 0, '[\"沙丘政变，逼死扶苏\",\"实行休养生息政策\",\"分封诸侯以巩固统治\",\"统一文字、货币和度量衡\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (713, 1, '秦二世即位的方式是（　）', 0, '', '', '沙丘政变，逼死扶苏\n正常继承皇位\n禅让\n农民起义拥立', 0, 0, 'A', '秦二世通过沙丘政变逼死扶苏而即位。', 0, '[\"沙丘政变，逼死扶苏\",\"正常继承皇位\",\"禅让\",\"农民起义拥立\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (714, 7, '秦二世的暴政表现在哪些方面？', 0, '', '', '', 0, 0, '①沙丘政变，逼死扶苏；②残害手足，处死兄妹；③残害忠良，逼死蒙恬；④残酷剥削民众，使百姓无法生活。', '考查秦二世的暴政。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (715, 1, '陈胜、吴广起义的直接原因是（　）', 0, '', '', '遇雨误期，按律当斩\n秦的暴政\n反抗匈奴侵扰\n争夺皇位', 0, 0, 'A', '陈胜、吴广起义的根本原因是秦的暴政，直接原因是遇雨误期、按律当斩。', 0, '[\"遇雨误期，按律当斩\",\"秦的暴政\",\"反抗匈奴侵扰\",\"争夺皇位\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (716, 1, '陈胜、吴广起义的根本原因是（　）', 0, '', '', '秦的暴政\n遇雨误期\n争夺皇位\n反抗匈奴', 0, 0, 'A', '根本原因是秦的暴政，直接原因是遇雨误期、按律当斩。', 0, '[\"秦的暴政\",\"遇雨误期\",\"争夺皇位\",\"反抗匈奴\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (717, 7, '陈胜、吴广起义的根本原因和直接原因分别是什么？', 0, '', '', '', 0, 0, '根本原因（必然性）：秦的暴政；直接原因（偶然性）：遇雨误期，按律当斩。起义的目的是反抗秦的暴政。', '考查起义原因。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (718, 1, '陈胜、吴广起义爆发的地点和口号是（　）', 0, '', '', '大泽乡；“王侯将相宁有种乎”\n巨鹿；“苍天已死，黄天当立”\n陈县；“尊王攘夷”\n咸阳；“得民心者得天下”', 0, 0, 'A', '公元前209年，陈胜、吴广在大泽乡起义，提出“王侯将相宁有种乎”的口号。', 0, '[\"大泽乡；“王侯将相宁有种乎”\",\"巨鹿；“苍天已死，黄天当立”\",\"陈县；“尊王攘夷”\",\"咸阳；“得民心者得天下”\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (719, 1, '大泽乡起义爆发于（　）', 0, '', '', '公元前209年\n公元前207年\n公元前221年\n公元前202年', 0, 0, 'A', '公元前209年陈胜、吴广在大泽乡起义。', 0, '[\"公元前209年\",\"公元前207年\",\"公元前221年\",\"公元前202年\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (720, 7, '大泽乡起义的领导人、地点和口号是什么？', 0, '', '', '', 0, 0, '领导人是陈胜、吴广；地点是大泽乡；口号是“王侯将相宁有种乎”。', '考查大泽乡起义基本要素。', 0, '[]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (721, 7, '陈胜、吴广起义的历史地位和影响是什么？', 0, '', '', '', 0, 0, '地位：陈胜、吴广起义是中国历史上第一次农民大起义。影响：沉重地打击了秦王朝的统治，他们的革命首创精神鼓舞了千百万劳动人民起来反抗残暴的统治。', '本题考查大泽乡起义的地位与影响，注意“第一次农民大起义”的表述。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (722, 1, '陈胜、吴广起义的历史地位是（　）', 0, '', '', '中国历史上第一次农民大起义\n中国历史上第二次农民起义\n资产阶级革命\n奴隶反抗奴隶主的起义', 0, 0, 'A', '陈胜、吴广起义是中国历史上第一次农民大起义。', 0, '[\"中国历史上第一次农民大起义\",\"中国历史上第二次农民起义\",\"资产阶级革命\",\"奴隶反抗奴隶主的起义\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (723, 7, '陈胜、吴广起义的过程如何？', 0, '', '', '', 0, 0, '大泽乡起义→占领陈县，建立张楚政权→起义军不断壮大→直逼咸阳，在骊山与秦军交战→失败。', '考查起义过程。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (724, 1, '公元前207年在巨鹿之战中以少胜多、歼灭秦军主力的是（　）', 0, '', '', '项羽\n刘邦\n陈胜\n吴广', 0, 0, 'A', '公元前207年巨鹿之战，项羽军队以少胜多，歼灭秦军主力。', 0, '[\"项羽\",\"刘邦\",\"陈胜\",\"吴广\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (725, 1, '巨鹿之战的特点是（　）', 0, '', '', '以少胜多\n以多胜少\n不战而降\n长期相持', 0, 0, 'A', '巨鹿之战中项羽以少胜多，歼灭秦军主力。', 0, '[\"以少胜多\",\"以多胜少\",\"不战而降\",\"长期相持\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (726, 7, '巨鹿之战的时间、双方和结果是什么？', 0, '', '', '', 0, 0, '公元前207年，秦军对项羽军队，项羽以少胜多，歼灭秦军主力。', '考查巨鹿之战。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (727, 1, '秦朝灭亡的时间和标志是（　）', 0, '', '', '公元前207年，秦王子婴出城投降\n公元前209年，大泽乡起义爆发\n公元前221年，秦统一六国\n公元前202年，刘邦称帝', 0, 0, 'A', '公元前207年，刘邦直抵咸阳，秦王子婴出城投降，秦朝灭亡。', 0, '[\"公元前207年，秦王子婴出城投降\",\"公元前209年，大泽乡起义爆发\",\"公元前221年，秦统一六国\",\"公元前202年，刘邦称帝\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (728, 1, '秦朝灭亡时在位的君主是（　）', 0, '', '', '子婴\n胡亥\n嬴政\n扶苏', 0, 0, 'A', '公元前207年秦王子婴出城投降，秦朝灭亡。', 0, '[\"子婴\",\"胡亥\",\"嬴政\",\"扶苏\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (729, 7, '秦朝是怎样灭亡的？', 0, '', '', '', 0, 0, '巨鹿之战后秦军主力被歼灭，刘邦抓住时机直抵秦都咸阳，公元前207年秦王子婴出城投降，秦朝灭亡。', '考查秦朝灭亡过程。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (730, 1, '从秦朝速亡中可得出的启示是（　）', 0, '', '', '得民心者得天下，失民心者失天下\n统一必然导致王朝灭亡\n中央集权制度不可取\n严刑峻法有利于长治久安', 0, 0, 'A', '秦因暴政失去民心而速亡，说明得民心者得天下，失民心者失天下，统治者应爱惜民力。', 0, '[\"得民心者得天下，失民心者失天下\",\"统一必然导致王朝灭亡\",\"中央集权制度不可取\",\"严刑峻法有利于长治久安\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (731, 1, '秦朝速亡说明（　）', 0, '', '', '暴政必然失去民心，导致王朝灭亡\n统一不利于社会稳定\n法律越严越好\n君主不应集权', 0, 0, 'A', '秦因暴政失民心而速亡，说明得民心者得天下，失民心者失天下。', 0, '[\"暴政必然失去民心，导致王朝灭亡\",\"统一不利于社会稳定\",\"法律越严越好\",\"君主不应集权\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (732, 7, '从秦朝的兴亡中我们可以得到什么启示？', 0, '', '', '', 0, 0, '得民心者得天下，失民心者失天下。统治者要爱惜民力、施行仁政，才能长治久安。', '考查秦亡启示。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (733, 1, '楚汉之争的交战双方是（　）', 0, '', '', '项羽与刘邦\n秦国与东方六国\n秦军与项羽军队\n王莽与刘秀', 0, 0, 'A', '秦亡后，项羽、刘邦双方为争夺国家统治权展开争战，史称“楚汉之争”。', 0, '[\"项羽与刘邦\",\"秦国与东方六国\",\"秦军与项羽军队\",\"王莽与刘秀\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (734, 1, '楚汉之争发生的时间是（　）', 0, '', '', '秦亡后（公元前206—前202年）\n秦统一六国之前\n西汉末年\n东汉末年', 0, 0, 'A', '秦亡后项羽、刘邦争夺统治权，史称楚汉之争。', 0, '[\"秦亡后（公元前206—前202年）\",\"秦统一六国之前\",\"西汉末年\",\"东汉末年\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (735, 7, '楚汉之争的结果如何？', 0, '', '', '', 0, 0, '刘邦战胜项羽，于公元前202年建立西汉，定都长安。', '考查楚汉之争结果。', 0, '[]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (736, 1, '楚汉之争的性质是（　）', 0, '', '', '统治阶级争夺国家统治权的战争\n反抗暴秦的农民起义\n民族之间的战争\n诸侯争霸战争', 0, 0, 'A', '秦末农民起义是反抗暴秦的农民起义，而楚汉之争是统治阶级争夺国家统治权的战争。', 0, '[\"统治阶级争夺国家统治权的战争\",\"反抗暴秦的农民起义\",\"民族之间的战争\",\"诸侯争霸战争\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (737, 1, '秦末农民起义与楚汉之争的性质分别是（　）', 0, '', '', '反抗暴秦的农民起义；统治阶级争夺国家统治权的战争\n都是农民起义\n都是诸侯争霸战争\n都是民族战争', 0, 0, 'A', '秦末农民起义反抗暴秦，楚汉之争则是统治阶级争夺统治权的战争。', 0, '[\"反抗暴秦的农民起义；统治阶级争夺国家统治权的战争\",\"都是农民起义\",\"都是诸侯争霸战争\",\"都是民族战争\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (738, 7, '为什么说楚汉之争不是农民起义？', 0, '', '', '', 0, 0, '因为楚汉之争发生在秦朝灭亡之后，交战双方项羽和刘邦都是统治阶级的代表，目的是争夺国家统治权，因此属于统治阶级内部的战争。', '考查楚汉之争的性质。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (739, 1, '西汉建立的时间、建立者和都城分别是（　）', 0, '', '', '公元前202年、刘邦、长安\n公元前221年、嬴政、咸阳\n公元25年、刘秀、洛阳\n公元前1046年、周武王、镐京', 0, 0, 'A', '公元前202年刘邦建立西汉，定都长安，刘邦即汉高祖。', 0, '[\"公元前202年、刘邦、长安\",\"公元前221年、嬴政、咸阳\",\"公元25年、刘秀、洛阳\",\"公元前1046年、周武王、镐京\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (740, 1, '刘邦建立西汉后被尊称为（　）', 0, '', '', '汉高祖\n汉文帝\n汉武帝\n光武帝', 0, 0, 'A', '刘邦即汉高祖；汉文帝、汉景帝开创“文景之治”；光武帝建立东汉。', 0, '[\"汉高祖\",\"汉文帝\",\"汉武帝\",\"光武帝\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (741, 7, '西汉是怎样建立的？', 0, '', '', '', 0, 0, '秦亡后刘邦在楚汉之争中战胜项羽，于公元前202年称帝，建立西汉，定都长安。', '考查西汉建立。', 0, '[]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (742, 7, '汉高祖实行休养生息政策的背景和目的是什么？', 0, '', '', '', 0, 0, '背景：汉高祖吸取秦朝因暴政而亡的教训。目的：为了巩固政权和稳定社会局势。', '本题考查休养生息政策，注意“吸取秦亡教训”这一背景。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (743, 1, '汉初实行休养生息政策的直接目的是（　）', 0, '', '', '恢复生产、稳定社会、巩固政权\n扩大疆域\n加强思想控制\n增加军费开支', 0, 0, 'A', '休养生息的目的是巩固政权和稳定社会局势，恢复发展生产。', 0, '[\"恢复生产、稳定社会、巩固政权\",\"扩大疆域\",\"加强思想控制\",\"增加军费开支\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (744, 7, '汉高祖为什么采取休养生息政策？', 0, '', '', '', 0, 0, '汉高祖吸取秦朝因暴政而亡的教训，为巩固政权、稳定社会局势、恢复和发展生产，采取了休养生息政策。', '考查休养生息政策的原因。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (745, 1, '汉高祖休养生息政策中直接增加农业劳动力的措施是（　）', 0, '', '', '让士兵复员还乡务农，释放部分奴婢为平民\n减轻农民赋税\n减免徭役和兵役\n对匈奴采取和亲政策', 0, 0, 'A', '士兵复员还乡务农、释放奴婢为平民，增加了农业劳动力；轻徭薄赋稳定民心，和亲营造相对和平的环境。', 0, '[\"让士兵复员还乡务农，释放部分奴婢为平民\",\"减轻农民赋税\",\"减免徭役和兵役\",\"对匈奴采取和亲政策\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (746, 1, '汉高祖对匈奴采取的政策是（　）', 0, '', '', '和亲\n北击匈奴\n断绝往来\n经济封锁', 0, 0, 'A', '汉高祖对匈奴采取和亲政策，营造了相对和平的环境，促进民族交往交流交融。', 0, '[\"和亲\",\"北击匈奴\",\"断绝往来\",\"经济封锁\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (747, 7, '汉高祖采取哪些措施恢复经济？', 0, '', '', '', 0, 0, '士兵复员还乡务农；释放部分奴婢为平民；减轻农民赋税；减免徭役和兵役；对匈奴采取和亲政策。', '考查汉高祖的治国措施。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (748, 1, '下列不属于“文景之治”措施的是（　）', 0, '', '', '罢黜百家，尊崇儒术\n以农为本\n轻徭薄赋\n提倡勤俭治国，减轻刑罚', 0, 0, 'A', '“文景之治”的措施是以农为本、轻徭薄赋、提倡勤俭治国、减轻刑罚；罢黜百家、尊崇儒术是汉武帝的措施。', 0, '[\"罢黜百家，尊崇儒术\",\"以农为本\",\"轻徭薄赋\",\"提倡勤俭治国，减轻刑罚\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (749, 1, '“文景之治”出现在哪两位皇帝统治时期（　）', 0, '', '', '汉文帝、汉景帝\n汉高祖、汉文帝\n汉武帝\n光武帝', 0, 0, 'A', '汉文帝、汉景帝时期继续实行休养生息政策，出现“文景之治”。', 0, '[\"汉文帝、汉景帝\",\"汉高祖、汉文帝\",\"汉武帝\",\"光武帝\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (750, 7, '“文景之治”局面出现的原因是什么？', 0, '', '', '', 0, 0, '统治者吸取秦亡教训，继续实行休养生息政策：以农为本、轻徭薄赋、提倡勤俭治国、减轻刑罚，从而出现政治清明、经济发展、人口增长的局面。', '考查“文景之治”的原因。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (751, 7, '“文景之治”的历史地位和作用是什么？', 0, '', '', '', 0, 0, '文景时期政治清明，经济发展，人口增长，人民生活安定，历史上称为“文景之治”。它是中国封建社会第一个盛世局面，为汉武帝巩固“大一统”的局面奠定了物质基础。', '本题考查“文景之治”，注意“第一个盛世局面”和为汉武帝奠定物质基础。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (752, 1, '“文景之治”是（　）', 0, '', '', '中国封建社会第一个盛世局面\n中国封建社会第二个盛世局面\n西汉的衰世\n东汉的盛世', 0, 0, 'A', '“文景之治”是中国封建社会第一个盛世局面。', 0, '[\"中国封建社会第一个盛世局面\",\"中国封建社会第二个盛世局面\",\"西汉的衰世\",\"东汉的盛世\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (753, 7, '“文景之治”为哪一局面奠定了物质基础？', 0, '', '', '', 0, 0, '为汉武帝巩固“大一统”的局面奠定了物质基础。', '考查“文景之治”的作用。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (754, 7, '比较秦亡与汉兴的原因，可以得到什么启示？', 0, '', '', '', 0, 0, '秦亡原因：统治残暴，赋税沉重，徭役兵役繁重，法律严苛，社会矛盾尖锐。汉兴原因：吸取秦亡的教训，采用休养生息政策，勤于政事，轻徭薄赋，发展生产，提倡节俭。启示：统治者应当爱惜民力，以身作则，重视农业生产；民生是人民幸福之基、社会和谐之本。', '本题考查秦亡汉兴的比较，须分列原因并落到民本思想上。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (755, 1, '秦亡与汉兴的根本区别在于（　）', 0, '', '', '是否爱惜民力、施行仁政\n是否统一文字\n是否修筑长城\n是否北击匈奴', 0, 0, 'A', '秦因暴政失民心而亡，汉初因休养生息得民心而兴。', 0, '[\"是否爱惜民力、施行仁政\",\"是否统一文字\",\"是否修筑长城\",\"是否北击匈奴\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (756, 7, '汉初统治者从秦亡中吸取了什么教训？', 0, '', '', '', 0, 0, '认识到暴政会失去民心，因此轻徭薄赋、休养生息、重视农业生产、提倡节俭，努力缓和社会矛盾、稳定统治。', '考查秦亡汉兴的比较。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (757, 1, '“大一统”是指中央在哪些方面进行统一领导（　）', 0, '', '', '政治、经济、思想、文化、军事等各方面\n只指政治上的统一\n只指思想上的统一\n只指军事上的征服', 0, 0, 'A', '“大一统”指中央在政治、经济、思想、文化、军事等各方面进行统一领导，形成中央高度集权的政治局面，其涵盖范围比“统一”要广得多。', 0, '[\"政治、经济、思想、文化、军事等各方面\",\"只指政治上的统一\",\"只指思想上的统一\",\"只指军事上的征服\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (758, 1, '“大一统”指的是（　）', 0, '', '', '中央加强对政治、经济、思想文化等方面的统一领导，形成高度中央集权的政治局面\n疆域面积空前辽阔\n民族数量众多\n社会经济高度繁荣', 0, 0, 'A', '“大一统”是中央加强对政治、经济、思想文化等各方面的统一领导，形成高度中央集权的政治局面。', 0, '[\"中央加强对政治、经济、思想文化等方面的统一领导，形成高度中央集权的政治局面\",\"疆域面积空前辽阔\",\"民族数量众多\",\"社会经济高度繁荣\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (759, 7, '汉武帝巩固大一统的目的是什么？', 0, '', '', '', 0, 0, '为加强中央集权、巩固西汉王朝的统治，解决诸侯王势力过大、匈奴威胁、思想不统一等问题，汉武帝从政治、思想、经济和军事等方面采取措施巩固大一统。', '考查汉武帝巩固大一统的目的。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (760, 1, '汉武帝为削弱地方诸侯势力而采纳主父偃建议实行的措施是（　）', 0, '', '', '推恩令\n分封制\n郡县制\n盐铁官营', 0, 0, 'A', '推恩令将封地再次分封给诸侯子弟作为侯国，侯国越来越多，诸侯王封地和势力越来越小。', 0, '[\"推恩令\",\"分封制\",\"郡县制\",\"盐铁官营\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (761, 1, '“推恩令”的提出者是（　）', 0, '', '', '主父偃\n董仲舒\n晁错\n张骞', 0, 0, 'A', '汉武帝采纳主父偃的建议实行“推恩令”。', 0, '[\"主父偃\",\"董仲舒\",\"晁错\",\"张骞\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (762, 7, '“推恩令”是怎样削弱诸侯王势力的？', 0, '', '', '', 0, 0, '汉武帝下诏允许诸侯王除以嫡长子继承王位外，将封地再分封给其他子弟，使诸侯王的封地和势力越来越小，从而大大削弱了诸侯王的势力，加强了中央集权。', '考查推恩令。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (763, 1, '汉武帝将铸币权收归中央，统一铸造的货币是（　）', 0, '', '', '五铢钱\n半两钱\n开元通宝\n交子', 0, 0, 'A', '汉武帝把铸币权收归中央，统一铸造五铢钱；设盐铁官，实行盐铁和酒的官营、专卖。', 0, '[\"五铢钱\",\"半两钱\",\"开元通宝\",\"交子\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (764, 1, '汉武帝统一铸造的钱币是（　）', 0, '', '', '五铢钱\n半两钱\n开元通宝\n交子', 0, 0, 'A', '汉武帝把铸币权收归中央，统一铸造五铢钱，并实行盐铁官营、专卖。', 0, '[\"五铢钱\",\"半两钱\",\"开元通宝\",\"交子\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (765, 7, '汉武帝统一铸币与盐铁官营的内容和作用是什么？', 0, '', '', '', 0, 0, '把铸币权收归中央，统一铸造五铢钱；实行盐铁官营、专卖。作用：加强了朝廷对社会经济的控制，使国家财政状况有很大改善，为许多政策的推行奠定了经济基础。', '考查统一铸币与盐铁官营。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (766, 1, '汉武帝为平抑物价、抑制富商大贾采取的措施是（　）', 0, '', '', '统一调配物资\n设置盐铁官\n实行推恩令\n罢黜百家，尊崇儒术', 0, 0, 'A', '汉武帝统一调配物资、平抑物价，征收车船税，抑制富商大贾。', 0, '[\"统一调配物资\",\"设置盐铁官\",\"实行推恩令\",\"罢黜百家，尊崇儒术\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (767, 1, '汉武帝为平抑物价采取的措施是（　）', 0, '', '', '在全国范围内统一调配物资\n放任商人囤积居奇\n降低商人赋税\n取消对市场的管理', 0, 0, 'A', '汉武帝在全国范围内统一调配物资，平抑物价。', 0, '[\"在全国范围内统一调配物资\",\"放任商人囤积居奇\",\"降低商人赋税\",\"取消对市场的管理\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (768, 7, '汉武帝为什么要统一调配物资、平抑物价？', 0, '', '', '', 0, 0, '为抑制商人囤积居奇，稳定市场物价，增加国家的财政收入，加强朝廷对经济的控制。', '考查平抑物价的目的。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (769, 1, '向汉武帝提出“罢黜百家，尊崇儒术”的是（　）', 0, '', '', '董仲舒\n主父偃\n桑弘羊\n卫青', 0, 0, 'A', '董仲舒提出“罢黜百家，尊崇儒术”；主父偃提出推恩令；桑弘羊主持经济改革；卫青是北击匈奴的将领。', 0, '[\"董仲舒\",\"主父偃\",\"桑弘羊\",\"卫青\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (770, 1, '提出“罢黜百家，尊崇儒术”的是（　）', 0, '', '', '董仲舒\n主父偃\n张骞\n司马迁', 0, 0, 'A', '汉武帝接受董仲舒的建议，把儒家学说立为正统思想。', 0, '[\"董仲舒\",\"主父偃\",\"张骞\",\"司马迁\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (771, 7, '汉武帝是怎样把儒家学说立为正统思想的？', 0, '', '', '', 0, 0, '接受董仲舒“罢黜百家，尊崇儒术”的建议，排斥其他学派；在长安兴办太学，以《诗经》《尚书》《礼记》《易经》《春秋》等儒家经典为教材，培养儒学人才。', '考查尊崇儒术的措施。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (772, 7, '“罢黜百家，尊崇儒术”产生了什么影响？', 0, '', '', '', 0, 0, '儒学成为国家的统治思想，居于主导地位，为历代王朝所推崇，影响深远。', '本题考查尊崇儒术的影响，还可联系汉代在长安兴办太学、以儒家经典为教材。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (773, 1, '儒学成为正统思想后，士人做官的主要途径是（　）', 0, '', '', '学习儒家经典，通过太学等途径入仕\n依靠世袭爵位\n依靠军功授爵\n依靠经商致富', 0, 0, 'A', '儒学成为正统后，士人主要通过学习儒家经典、由太学培养而入仕。', 0, '[\"学习儒家经典，通过太学等途径入仕\",\"依靠世袭爵位\",\"依靠军功授爵\",\"依靠经商致富\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (774, 7, '儒学成为正统思想有什么影响？', 0, '', '', '', 0, 0, '儒学从此居于主导地位，为历代王朝所推崇；儒家忠君守礼的思想成为大一统政权的精神支柱，对中国社会影响十分深远。', '考查儒学正统地位的影响。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (775, 1, '公元前119年率军在漠北战役中大败匈奴的将领是（　）', 0, '', '', '卫青、霍去病\n蒙恬、王翦\n班超、甘英\n李广、周亚夫', 0, 0, 'A', '公元前119年，卫青、霍去病率军在漠北战役中大败匈奴，匈奴再无力与西汉对抗。', 0, '[\"卫青、霍去病\",\"蒙恬、王翦\",\"班超、甘英\",\"李广、周亚夫\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (776, 1, '漠北战役的结果是（　）', 0, '', '', '卫青、霍去病大败匈奴\n汉军全军覆没\n匈奴攻入长安\n双方议和', 0, 0, 'A', '汉武帝派卫青、霍去病出击匈奴，漠北战役中匈奴大败。', 0, '[\"卫青、霍去病大败匈奴\",\"汉军全军覆没\",\"匈奴攻入长安\",\"双方议和\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (777, 7, '汉武帝北击匈奴采取了哪些行动？结果如何？', 0, '', '', '', 0, 0, '派卫青、霍去病率精骑多次出击匈奴，夺取河套和河西走廊地区；漠北战役中大败匈奴，使匈奴再也无力与西汉对抗。', '考查北击匈奴。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (778, 7, '汉武帝设置河西四郡有什么作用？', 0, '', '', '', 0, 0, '促进了河西走廊地区的开发，加强了中央对西域的控制，保障了丝绸之路的畅通与安全，维护了国家统一，推动了当地经济的繁荣和中外文化的交流融合。', '本题考查河西四郡，可联系丝绸之路的畅通作答。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (779, 1, '汉武帝夺取河西走廊后设置的河西四郡是（　）', 0, '', '', '武威、张掖、酒泉、敦煌\n敦煌、玉门、阳关、楼兰\n长安、洛阳、邯郸、临淄\n龟兹、疏勒、于阗、莎车', 0, 0, 'A', '汉武帝在河西走廊设置武威、张掖、酒泉、敦煌四郡。', 0, '[\"武威、张掖、酒泉、敦煌\",\"敦煌、玉门、阳关、楼兰\",\"长安、洛阳、邯郸、临淄\",\"龟兹、疏勒、于阗、莎车\"]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (780, 7, '河西四郡的设置对丝绸之路有什么意义？', 0, '', '', '', 0, 0, '加强了对河西走廊地区的控制，保障了丝绸之路的畅通，促进了中原与西域的经济文化交流。', '考查河西四郡的作用。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (781, 7, '如何评价汉武帝？', 0, '', '', '', 0, 0, '汉武帝在位时，通过颁布推恩令、盐铁官营、统一铸币、平抑物价、罢黜百家尊崇儒术、北击匈奴等措施，巩固了大一统局面，使西汉王朝进入鼎盛时期；但他连年用兵，赋役繁重，也给社会带来沉重负担。总体来看，他是一位雄才大略、功大于过的封建帝王。', '本题考查对汉武帝的评价，须一分为二、史论结合。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (782, 1, '下列不属于汉武帝巩固大一统措施的是（　）', 0, '', '', '实行分封制\n颁布推恩令\n尊崇儒术\n盐铁官营', 0, 0, 'A', '汉武帝实行推恩令而非分封制，其他三项均为巩固大一统的措施。', 0, '[\"实行分封制\",\"颁布推恩令\",\"尊崇儒术\",\"盐铁官营\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (783, 7, '我们应该怎样评价汉武帝？', 0, '', '', '', 0, 0, '汉武帝是一位雄才大略的皇帝，他从政治、思想、经济和军事等方面巩固了大一统，使西汉王朝开始进入鼎盛时期；但他连年用兵、徭役繁重，也给人民带来沉重负担。', '考查评价汉武帝。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (784, 1, '东汉建立于公元25年，其建立者和都城分别是（　）', 0, '', '', '刘秀、洛阳\n刘邦、长安\n王莽、长安\n刘备、成都', 0, 0, 'A', '公元25年刘秀（光武帝）建立东汉，定都洛阳。', 0, '[\"刘秀、洛阳\",\"刘邦、长安\",\"王莽、长安\",\"刘备、成都\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (785, 1, '东汉建立于（　）', 0, '', '', '公元25年\n公元前202年\n公元前221年\n公元220年', 0, 0, 'A', '公元25年刘秀称帝，定都洛阳，史称东汉。', 0, '[\"公元25年\",\"公元前202年\",\"公元前221年\",\"公元220年\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (786, 7, '东汉是怎样建立的？', 0, '', '', '', 0, 0, '西汉后期朝政腐败，王莽夺权建立新朝，其统治被农民起义推翻。刘邦九世孙刘秀于公元25年称帝，定都洛阳，史称东汉，刘秀就是光武帝。', '考查东汉建立。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (787, 1, '光武帝为缓和阶级矛盾采取的措施是（　）', 0, '', '', '释放奴婢、减轻赋税、减轻刑罚\n罢黜百家、尊崇儒术\n统一铸币、盐铁官营\n颁布推恩令', 0, 0, 'A', '光武帝多次下令释放奴婢，减轻赋税和刑罚，增加了劳动力，缓和了阶级矛盾。', 0, '[\"释放奴婢、减轻赋税、减轻刑罚\",\"罢黜百家、尊崇儒术\",\"统一铸币、盐铁官营\",\"颁布推恩令\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (788, 1, '光武帝为巩固统治采取的主要政策是（　）', 0, '', '', '休养生息\n盐铁官营\n颁布推恩令\n焚书坑儒', 0, 0, 'A', '光武帝多次下诏释放奴婢、减轻刑法，注重农业生产，实行休养生息政策。', 0, '[\"休养生息\",\"盐铁官营\",\"颁布推恩令\",\"焚书坑儒\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (789, 7, '光武帝采取了哪些措施巩固统治？', 0, '', '', '', 0, 0, '①多次下令释放奴婢、减轻刑法；②合并郡县，裁减官员，加强对官吏的监督，惩处贪官污吏；③允许北方各族内迁，缓和民族矛盾；④注重农业生产，实行休养生息政策。', '考查光武帝的措施。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (790, 1, '东汉农业发展的突出表现是（　）', 0, '', '', '使用二牛一人一犁的耕作方法\n出现曲辕犁\n推广代田法\n使用筒车灌溉', 0, 0, 'A', '东汉使用二牛一人一犁的耕作方法，提高了农业生产效率；王景受命治理黄河，被淹没的土地变成了良田。', 0, '[\"使用二牛一人一犁的耕作方法\",\"出现曲辕犁\",\"推广代田法\",\"使用筒车灌溉\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (791, 1, '东汉社会发展的重要表现是（　）', 0, '', '', '社会安定，经济恢复发展，人口增长\n出现纸币交子\n实行行省制\n开凿大运河', 0, 0, 'A', '光武中兴使社会安定、经济恢复发展、人口增长，出现比较安定的局面。', 0, '[\"社会安定，经济恢复发展，人口增长\",\"出现纸币交子\",\"实行行省制\",\"开凿大运河\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (792, 7, '“光武中兴”时期东汉社会发展的表现有哪些？', 0, '', '', '', 0, 0, '社会比较安定，经济恢复发展，人口不断增长，出现了比较安定的局面，史称“光武中兴”。', '考查东汉社会发展。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (793, 7, '东汉外戚宦官交替专权的实质和影响是什么？', 0, '', '', '', 0, 0, '实质：封建君主专制制度和皇位世袭制的产物。影响：导致政治腐朽不堪，民生困苦，社会混乱，动摇了东汉的统治。', '本题考查外戚宦官交替专权，注意实质与影响的区分。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (794, 1, '东汉中期以后政治的特点是（　）', 0, '', '', '外戚与宦官交替专权\n君主专制空前强化\n诸侯割据混战\n士族门阀专权', 0, 0, 'A', '东汉中期以后皇帝大多年幼，形成外戚与宦官交替专权的局面。', 0, '[\"外戚与宦官交替专权\",\"君主专制空前强化\",\"诸侯割据混战\",\"士族门阀专权\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (795, 7, '外戚与宦官交替专权的局面是怎样形成的？', 0, '', '', '', 0, 0, '东汉中期以后皇帝大多年幼，太后临朝，依靠外戚掌权；皇帝长大后依靠宦官除掉外戚，宦官又掌握大权，如此反复，形成外戚与宦官交替专权的局面，使政治腐朽不堪。', '考查外戚宦官交替专权。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (796, 1, '东汉豪强大族势力膨胀的政治影响是（　）', 0, '', '', '影响地方政权，成为东汉晚期出现割据局面的重要因素\n加强了中央集权\n促进了商品经济的发展\n使国家长期保持统一稳定', 0, 0, 'A', '豪强大族在政治上影响地方政权，是东汉晚期出现割据局面的重要因素。', 0, '[\"影响地方政权，成为东汉晚期出现割据局面的重要因素\",\"加强了中央集权\",\"促进了商品经济的发展\",\"使国家长期保持统一稳定\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (797, 1, '东汉豪强大族势力膨胀的表现是（　）', 0, '', '', '占有大量土地、宾客和部曲，控制地方\n势力不断削弱\n完全依赖中央\n被朝廷彻底消灭', 0, 0, 'A', '豪强大族占有大量土地、宾客和部曲，控制地方，势力不断膨胀。', 0, '[\"占有大量土地、宾客和部曲，控制地方\",\"势力不断削弱\",\"完全依赖中央\",\"被朝廷彻底消灭\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (798, 7, '豪强大族势力膨胀对东汉统治有什么影响？', 0, '', '', '', 0, 0, '造成地方势力坐大、土地兼并严重，削弱中央对地方的控制，加剧社会矛盾，成为东汉末年割据混战的基础。', '考查豪强大族膨胀的影响。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (799, 1, '东汉末年黄巾起义爆发的根本原因是（　）', 0, '', '', '东汉后期阶级矛盾和统治集团内部矛盾尖锐\n遇雨误期，按律当斩\n外敌入侵\n匈奴南下', 0, 0, 'A', '黄巾起义的根本原因是东汉后期阶级矛盾和统治集团内部矛盾非常尖锐；“遇雨误期”是大泽乡起义的直接原因。', 0, '[\"东汉后期阶级矛盾和统治集团内部矛盾尖锐\",\"遇雨误期，按律当斩\",\"外敌入侵\",\"匈奴南下\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (800, 1, '黄巾起义爆发的根本原因是（　）', 0, '', '', '东汉后期政治腐败、民不聊生\n张角创立太平道\n遇雨误期当斩\n匈奴大举入侵', 0, 0, 'A', '根本原因是东汉后期朝政腐败、统治黑暗、民不聊生；宗教组织只是发动方式。', 0, '[\"东汉后期政治腐败、民不聊生\",\"张角创立太平道\",\"遇雨误期当斩\",\"匈奴大举入侵\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (801, 7, '黄巾起义爆发的原因是什么？', 0, '', '', '', 0, 0, '东汉后期朝政腐败，外戚与宦官交替专权，豪强地主兼并土地，加之自然灾害频繁，人民生活困苦，社会矛盾尖锐，最终激起了黄巾起义。', '考查黄巾起义原因。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (802, 1, '黄巾起义的时间、领导者和口号分别是（　）', 0, '', '', '184年、张角、“苍天已死，黄天当立，岁在甲子，天下大吉”\n前209年、陈胜、“王侯将相宁有种乎”\n前207年、项羽、“尊王攘夷”\n25年、刘秀、“得民心者得天下”', 0, 0, 'A', '184年张角创立太平道，领导黄巾起义，口号是“苍天已死，黄天当立，岁在甲子，天下大吉”。', 0, '[\"184年、张角、“苍天已死，黄天当立，岁在甲子，天下大吉”\",\"前209年、陈胜、“王侯将相宁有种乎”\",\"前207年、项羽、“尊王攘夷”\",\"25年、刘秀、“得民心者得天下”\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (803, 1, '黄巾起义爆发于（　）', 0, '', '', '184年\n209年\n200年\n220年', 0, 0, 'A', '184年张角领导黄巾起义。', 0, '[\"184年\",\"209年\",\"200年\",\"220年\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (804, 7, '黄巾起义的领导人、组织准备和特点是什么？', 0, '', '', '', 0, 0, '领导人是张角；他创立太平道，经过十多年准备，利用宗教组织发动群众；184年起义爆发，起义军头裹黄巾，是一场有组织、有准备的农民大起义。', '考查黄巾起义。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (805, 7, '黄巾起义有什么特点和影响？', 0, '', '', '', 0, 0, '特点：是一场有组织的大规模农民大起义，历时9个月最后被镇压下去。影响：沉重打击了东汉的统治，使其名存实亡，瓦解了东汉政权，但未推翻东汉统治。', '本题考查黄巾起义，特点与影响分开作答。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (806, 1, '黄巾起义的影响是（　）', 0, '', '', '沉重打击了东汉统治，使其一蹶不振\n直接推翻了东汉王朝\n建立了农民政权\n加强了中央集权', 0, 0, 'A', '黄巾起义虽被镇压，但沉重打击了东汉统治，使东汉政权一蹶不振。', 0, '[\"沉重打击了东汉统治，使其一蹶不振\",\"直接推翻了东汉王朝\",\"建立了农民政权\",\"加强了中央集权\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (807, 7, '黄巾起义的结果和影响是什么？', 0, '', '', '', 0, 0, '起义历时9个月被镇压而失败，但沉重打击了东汉的统治，使东汉政权一蹶不振。', '考查黄巾起义结果与影响。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (808, 7, '比较陈胜、吴广起义与黄巾起义的异同。', 0, '', '', '', 0, 0, '相同：都是中国历史上著名的农民大起义，都是有组织、有准备的农民大起义，都沉重打击了当时的统治，都以失败告终。不同：大泽乡起义是中国历史上第一次农民大起义，爆发于秦末，领导者是陈胜、吴广，口号是“王侯将相宁有种乎”；黄巾起义爆发于东汉末年，领导者是张角，口号是“苍天已死，黄天当立，岁在甲子，天下大吉”，历时9个月被镇压。', '本题考查两次农民起义的比较，按“同—异”结构作答。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (809, 1, '与大泽乡起义相比，黄巾起义的不同点是（　）', 0, '', '', '经过长期准备，利用宗教组织发动群众\n提出了“王侯将相宁有种乎”的口号\n建立了张楚政权\n直接导致王朝灭亡', 0, 0, 'A', '黄巾起义经长期准备、利用宗教组织发动；大泽乡起义则是仓促发动。', 0, '[\"经过长期准备，利用宗教组织发动群众\",\"提出了“王侯将相宁有种乎”的口号\",\"建立了张楚政权\",\"直接导致王朝灭亡\"]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (810, 7, '比较大泽乡起义与黄巾起义的相同点和不同点。', 0, '', '', '', 0, 0, '相同点：都是反抗暴政的农民起义，都被镇压而失败，都沉重打击了当时的统治。不同点：大泽乡起义是中国历史上第一次农民大起义，仓促发动；黄巾起义经过长期准备、利用宗教组织发动群众，规模更大、有组织有准备。', '考查两次农民起义比较。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (811, 1, '汉代把今天新疆和更远的广大地区称为西域，其东界是（　）', 0, '', '', '阳关、玉门关\n嘉峪关\n山海关\n函谷关', 0, 0, 'A', '汉代把阳关、玉门关以西，今天新疆和更远的广大地区称作西域。', 0, '[\"阳关、玉门关\",\"嘉峪关\",\"山海关\",\"函谷关\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (812, 1, '汉代所说的“西域”指的是（　）', 0, '', '', '玉门关、阳关以西，葱岭以东的广大地区\n中原地区\n河西走廊以东地区\n长江以南地区', 0, 0, 'A', '汉代西域指玉门关、阳关以西，葱岭以东，今新疆天山南北等地区。', 0, '[\"玉门关、阳关以西，葱岭以东的广大地区\",\"中原地区\",\"河西走廊以东地区\",\"长江以南地区\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (813, 7, '汉代西域的地理范围是怎样的？', 0, '', '', '', 0, 0, '汉代西域指玉门关、阳关以西，葱岭以东，今新疆天山南北等地区。', '考查西域的地理范围。', 0, '[]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (814, 1, '张骞第一次出使西域的目的是（　）', 0, '', '', '联络大月氏夹击匈奴\n促进中外贸易\n开通丝绸之路\n传播佛教', 0, 0, 'A', '张骞第一次出使西域的目的是联络大月氏夹击匈奴，虽未达成，但了解了西域的具体情况。', 0, '[\"联络大月氏夹击匈奴\",\"促进中外贸易\",\"开通丝绸之路\",\"传播佛教\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (815, 1, '公元前138年张骞出使西域，其使命是（　）', 0, '', '', '联络大月氏夹击匈奴\n开辟丝绸之路\n发展对外贸易\n传播佛教', 0, 0, 'A', '张骞第一次出使西域是为联络大月氏夹击匈奴。', 0, '[\"联络大月氏夹击匈奴\",\"开辟丝绸之路\",\"发展对外贸易\",\"传播佛教\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (816, 7, '张骞第一次出使西域的时间和结果是什么？', 0, '', '', '', 0, 0, '公元前138年出使，途中被匈奴扣留十余年，历尽艰险到达大月氏，但大月氏不愿再与匈奴作战，未能达成联络目的；不过张骞了解了西域各国的地理和物产情况。', '考查张骞第一次出使。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (817, 1, '张骞第二次出使西域的主要成果是（　）', 0, '', '', '促进了汉朝与西域的相互了解与往来，为丝绸之路的开通奠定了基础\n联合大月氏夹击匈奴取得成功\n设置西域都护府\n开通了海上丝绸之路', 0, 0, 'A', '张骞第二次出使西域建立了汉朝与西域的友好关系，促进了相互了解与往来，为丝绸之路的开通奠定基础。', 0, '[\"促进了汉朝与西域的相互了解与往来，为丝绸之路的开通奠定了基础\",\"联合大月氏夹击匈奴取得成功\",\"设置西域都护府\",\"开通了海上丝绸之路\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (818, 1, '张骞第二次出使西域的时间是（　）', 0, '', '', '公元前119年\n公元前138年\n公元前60年\n公元前202年', 0, 0, 'A', '公元前119年张骞再次出使西域。', 0, '[\"公元前119年\",\"公元前138年\",\"公元前60年\",\"公元前202年\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (819, 7, '张骞第二次出使西域的成果是什么？', 0, '', '', '', 0, 0, '公元前119年出使，走访乌孙等国，西域各国纷纷派使节随同回访长安，汉朝与西域的交往日趋频繁。', '考查张骞第二次出使。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (820, 1, '张骞出使西域体现的精神品质是（　）', 0, '', '', '不畏艰险、不屈不挠、持之以恒、报效祖国\n因循守旧、墨守成规\n贪图享乐、安于现状\n争权夺利、明哲保身', 0, 0, 'A', '张骞在出使途中历经艰险仍不改初衷，体现了不畏艰险、不屈不挠、持之以恒、报效祖国的精神。', 0, '[\"不畏艰险、不屈不挠、持之以恒、报效祖国\",\"因循守旧、墨守成规\",\"贪图享乐、安于现状\",\"争权夺利、明哲保身\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (821, 1, '张骞身上体现的精神品质是（　）', 0, '', '', '不畏艰险、勇于开拓、坚韧不拔、忠于使命\n贪图富贵、见风使舵\n畏首畏尾、得过且过\n投机取巧、趋利避害', 0, 0, 'A', '张骞两次出使西域体现出不畏艰险、勇于开拓、坚韧不拔、忠于使命的精神。', 0, '[\"不畏艰险、勇于开拓、坚韧不拔、忠于使命\",\"贪图富贵、见风使舵\",\"畏首畏尾、得过且过\",\"投机取巧、趋利避害\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (822, 7, '张骞出使西域有什么历史意义？', 0, '', '', '', 0, 0, '沟通了中原与西域的联系，使汉朝了解到西域的具体情况，为丝绸之路的开通奠定了基础，促进了汉朝与西域的经济文化交流。', '考查张骞通西域的意义。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (823, 1, '陆上丝绸之路的起点是（　）', 0, '', '', '长安\n洛阳\n成都\n敦煌', 0, 0, 'A', '丝绸之路从长安出发，穿过河西走廊，经西域运往中亚、西亚，再转运到更远的欧洲和北非。', 0, '[\"长安\",\"洛阳\",\"成都\",\"敦煌\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (824, 1, '陆上丝绸之路出发的城市是（　）', 0, '', '', '长安\n洛阳\n成都\n敦煌', 0, 0, 'A', '丝绸之路从长安出发，经河西走廊、今新疆地区，通往中亚、西亚，直达欧洲。', 0, '[\"长安\",\"洛阳\",\"成都\",\"敦煌\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (825, 7, '陆上丝绸之路的路线是怎样的？', 0, '', '', '', 0, 0, '从长安出发，经河西走廊、今新疆地区，通往中亚、西亚，直到欧洲。', '考查丝绸之路路线。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (826, 1, '通过丝绸之路传到西域的中原物产和技术是（　）', 0, '', '', '丝绸、漆器等物品，以及开渠、凿井、铸铁等技术\n葡萄、石榴、核桃\n香料、玻璃\n良种马、苜蓿', 0, 0, 'A', '汉朝传到西域的是丝绸、漆器等物品及开渠、凿井、铸铁等技术；西域传到中原的是核桃、葡萄、石榴、苜蓿、良种马、香料、玻璃等。', 0, '[\"丝绸、漆器等物品，以及开渠、凿井、铸铁等技术\",\"葡萄、石榴、核桃\",\"香料、玻璃\",\"良种马、苜蓿\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (827, 1, '通过丝绸之路传往西方的中国物品是（　）', 0, '', '', '丝绸、漆器、铁器\n葡萄、石榴、香料\n佛教经典\n玻璃、宝石', 0, 0, 'A', '中原的丝绸、漆器、铁器等传往西方；葡萄、石榴、香料、玻璃等由西域传入。', 0, '[\"丝绸、漆器、铁器\",\"葡萄、石榴、香料\",\"佛教经典\",\"玻璃、宝石\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (828, 7, '丝绸之路上的交流内容有哪些？', 0, '', '', '', 0, 0, '中原的丝绸、漆器、铁器等物产以及凿井、铸铁等技术传往西方；西域的良种马、香料、玻璃、宝石、核桃、葡萄、石榴等传入中国，佛教等也传入中国。', '考查丝绸之路交流内容。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (829, 7, '丝绸之路开通有什么意义？', 0, '', '', '', 0, 0, '丝绸之路是古代东西方往来的大动脉，促进了中国同其他国家和地区的贸易与文化交流。', '本题考查丝绸之路的意义，关键词是“大动脉”“贸易与文化交流”。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (830, 1, '丝绸之路被称作（　）', 0, '', '', '古代东西方往来的大动脉\n一条军事通道\n内河航线\n宗教专线', 0, 0, 'A', '丝绸之路是古代东西方往来的大动脉。', 0, '[\"古代东西方往来的大动脉\",\"一条军事通道\",\"内河航线\",\"宗教专线\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (831, 7, '丝绸之路的开通有什么意义？', 0, '', '', '', 0, 0, '它是古代东西方往来的大动脉，对于中国同其他国家和地区的贸易与文化交流起到了极大的促进作用。', '考查丝绸之路的意义。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (832, 1, '海上丝绸之路从中国东南沿海出发，经过的重要海峡是（　）', 0, '', '', '马六甲海峡\n直布罗陀海峡\n白令海峡\n霍尔木兹海峡', 0, 0, 'A', '海上丝绸之路经中南半岛南下，穿过马六甲海峡，通过孟加拉湾沿岸，最远抵达印度半岛南端和斯里兰卡。', 0, '[\"马六甲海峡\",\"直布罗陀海峡\",\"白令海峡\",\"霍尔木兹海峡\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (833, 1, '海上丝绸之路从山东沿岸出发可到达（　）', 0, '', '', '朝鲜、日本\n印度\n埃及\n罗马', 0, 0, 'A', '从山东沿岸出发的海上航线穿过黄海可到达朝鲜、日本。', 0, '[\"朝鲜、日本\",\"印度\",\"埃及\",\"罗马\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (834, 7, '海上丝绸之路的路线是怎样的？', 0, '', '', '', 0, 0, '从山东沿岸出发，穿过黄海到达朝鲜、日本；从东南沿海港口出发，经中南半岛南下，绕过马来半岛，穿过马六甲海峡，通往孟加拉湾沿岸，最远抵达印度半岛南端和锡兰。', '考查海上丝绸之路。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (835, 1, '公元前60年，西汉设置的管理西域的最高长官是（　）', 0, '', '', '西域都护\n郡守\n刺史\n西域长史', 0, 0, 'A', '公元前60年西汉设置西域都护，作为管理西域的最高长官，标志着西域正式归属中央政权。', 0, '[\"西域都护\",\"郡守\",\"刺史\",\"西域长史\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (836, 1, '西汉设置西域都护的时间是（　）', 0, '', '', '公元前60年\n公元前138年\n公元前119年\n公元25年', 0, 0, 'A', '公元前60年，西汉设置西域都护，管理西域事务。', 0, '[\"公元前60年\",\"公元前138年\",\"公元前119年\",\"公元25年\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (837, 7, '西域都护府的设置有什么意义？', 0, '', '', '', 0, 0, '公元前60年西汉设置西域都护，标志着西域正式归属中央政权，今新疆地区成为我国不可分割的一部分。', '考查西域都护府的意义。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (838, 1, '东汉时期经营西域、派甘英出使大秦的是（　）', 0, '', '', '班超\n张骞\n卫青\n霍去病', 0, 0, 'A', '73年东汉出击匈奴，派班超出使西域；班超派甘英出使大秦，开辟了通往西亚的路线。', 0, '[\"班超\",\"张骞\",\"卫青\",\"霍去病\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (839, 1, '东汉时经营西域的著名人物是（　）', 0, '', '', '班超\n张骞\n甘英\n卫青', 0, 0, 'A', '东汉时班超经营西域；甘英是班超派往大秦的使者。', 0, '[\"班超\",\"张骞\",\"甘英\",\"卫青\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (840, 7, '班超经营西域有什么贡献？', 0, '', '', '', 0, 0, '东汉时班超经营西域，使西域各国重新与汉朝建立联系；他还派甘英出使大秦，加强了汉朝与西域乃至更远地区的联系。', '考查班超经营西域。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (841, 1, '改进造纸术、用树皮麻头等原料造纸的是（　）', 0, '', '', '蔡伦\n张衡\n华佗\n张仲景', 0, 0, 'A', '东汉蔡伦总结前人经验，改进造纸工艺，用树皮、麻头等原料造纸，被称为“蔡侯纸”。', 0, '[\"蔡伦\",\"张衡\",\"华佗\",\"张仲景\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (842, 1, '改进造纸术的是（　）', 0, '', '', '蔡伦\n张衡\n华佗\n张仲景', 0, 0, 'A', '东汉蔡伦改进造纸术，用树皮、麻头、破布、旧渔网等原料造纸。', 0, '[\"蔡伦\",\"张衡\",\"华佗\",\"张仲景\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (843, 7, '蔡伦改进造纸术有什么意义？', 0, '', '', '', 0, 0, '他以树皮、麻头、破布、旧渔网等为原料改进造纸术，造出的纸质量提高、成本降低，便于推广使用，促进了文化的传播，是中国对世界文明的伟大贡献之一。', '考查造纸术改进的意义。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (844, 1, '写成《伤寒杂病论》、被后世称为“医圣”的是（　）', 0, '', '', '张仲景\n华佗\n扁鹊\n李时珍', 0, 0, 'A', '东汉末年张仲景写成《伤寒杂病论》，发展了中医理论和治疗方法，提出“治未病”思想，被后世称为“医圣”。', 0, '[\"张仲景\",\"华佗\",\"扁鹊\",\"李时珍\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (845, 1, '被后世尊称为“医圣”的是（　）', 0, '', '', '张仲景\n华佗\n扁鹊\n李时珍', 0, 0, 'A', '东汉张仲景写成《伤寒杂病论》，被后世尊称为“医圣”。', 0, '[\"张仲景\",\"华佗\",\"扁鹊\",\"李时珍\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (846, 7, '张仲景的医学成就和贡献是什么？', 0, '', '', '', 0, 0, '写成《伤寒杂病论》，发展了中医理论和治疗方法，提出要辨证分析病情、对症治疗，还提出“治未病”理论，提倡预防疾病，被后世尊称为“医圣”。', '考查张仲景。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (847, 1, '发明“麻沸散”、创编“五禽戏”的名医是（　）', 0, '', '', '华佗\n张仲景\n扁鹊\n孙思邈', 0, 0, 'A', '华佗擅长用针灸、汤药为人治病，能实施外科手术，发明“麻沸散”，创编“五禽戏”。', 0, '[\"华佗\",\"张仲景\",\"扁鹊\",\"孙思邈\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (848, 1, '华佗制成的麻醉药剂是（　）', 0, '', '', '麻沸散\n五禽戏\n《伤寒杂病论》\n《千金方》', 0, 0, 'A', '华佗制成“麻沸散”，用于麻醉以减轻手术痛苦。', 0, '[\"麻沸散\",\"五禽戏\",\"《伤寒杂病论》\",\"《千金方》\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (849, 7, '华佗在医学上有哪些成就？', 0, '', '', '', 0, 0, '擅长外科手术，制成“麻沸散”用于麻醉、减轻病人痛苦；还模仿虎、鹿、熊、猿、鸟五种动物的活动姿态创编“五禽戏”，帮助人们强身健体。', '考查华佗的成就。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (850, 1, '《九章算术》成书于（　）', 0, '', '', '东汉时期\n西汉时期\n战国时期\n三国时期', 0, 0, 'A', '东汉时期的《九章算术》总结了东汉以前的数学知识，注重实际应用，是当时世界上最先进的数学著作。', 0, '[\"东汉时期\",\"西汉时期\",\"战国时期\",\"三国时期\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (851, 1, '总结了周秦到汉代数学成就的著作是（　）', 0, '', '', '《九章算术》\n《氾胜之书》\n《齐民要术》\n《水经注》', 0, 0, 'A', '东汉成书的《九章算术》总结了周秦到汉代的数学成就。', 0, '[\"《九章算术》\",\"《氾胜之书》\",\"《齐民要术》\",\"《水经注》\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (852, 7, '《九章算术》的内容和地位是什么？', 0, '', '', '', 0, 0, '成书于东汉，总结了周秦到汉代的数学成就，涉及现代初等数学中的算术、代数和几何的大部分内容，其中有些内容在当时世界上具有先进水平。', '考查《九章算术》。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (853, 1, '西汉时期总结农业生产经验的农学著作是（　）', 0, '', '', '《氾胜之书》\n《齐民要术》\n《九章算术》\n《水经注》', 0, 0, 'A', '《氾胜之书》是西汉时期代表性农学著作，总结了农业生产经验和方法。', 0, '[\"《氾胜之书》\",\"《齐民要术》\",\"《九章算术》\",\"《水经注》\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (854, 1, '《氾胜之书》是一部（　）', 0, '', '', '农书\n医书\n数学著作\n史书', 0, 0, 'A', '西汉氾胜之编写的《氾胜之书》是一部农书。', 0, '[\"农书\",\"医书\",\"数学著作\",\"史书\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (855, 7, '《氾胜之书》的内容是什么？', 0, '', '', '', 0, 0, '西汉时氾胜之编写的农书，总结了关中地区的农业生产经验，提出了适时播种、施肥、灌溉等农业生产技术，对农业生产有指导意义。', '考查《氾胜之书》。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (856, 1, '我国古代第一部纪传体通史是（　）', 0, '', '', '《史记》\n《汉书》\n《春秋》\n《资治通鉴》', 0, 0, 'A', '《史记》是我国古代第一部纪传体通史，记述了从传说中的黄帝到汉武帝时的史事。', 0, '[\"《史记》\",\"《汉书》\",\"《春秋》\",\"《资治通鉴》\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (857, 1, '《史记》的作者是（　）', 0, '', '', '司马迁\n班固\n司马光\n屈原', 0, 0, 'A', '《史记》由西汉司马迁编写。', 0, '[\"司马迁\",\"班固\",\"司马光\",\"屈原\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (858, 7, '《史记》的地位是什么？', 0, '', '', '', 0, 0, '记述了从黄帝到汉武帝时期约3000年的史事，是我国第一部纪传体通史，同时也是一部文学名著，被鲁迅誉为“史家之绝唱，无韵之《离骚》”。', '考查《史记》的地位。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (859, 1, '东汉末年张角创立的早期道教派别是（　）', 0, '', '', '太平道\n五斗米道\n全真道\n正一道', 0, 0, 'A', '东汉末年张角创立太平道，张陵创立五斗米道，它们是早期道教的派别，为下层民众所信奉。', 0, '[\"太平道\",\"五斗米道\",\"全真道\",\"正一道\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (860, 1, '我国土生土长的宗教是（　）', 0, '', '', '道教\n佛教\n基督教\n伊斯兰教', 0, 0, 'A', '道教是我国本土宗教，东汉末年兴起。', 0, '[\"道教\",\"佛教\",\"基督教\",\"伊斯兰教\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (861, 7, '道教是怎样兴起的？', 0, '', '', '', 0, 0, '东汉末年道教兴起，它是我国本土宗教，主张修身养性、炼制丹药以求长生不老；道教也是下层民众反抗压迫的一种方式，对我国后世影响深远。', '考查道教兴起。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (862, 1, '佛教传入中国的时间和途径是（　）', 0, '', '', '西汉之际经丝绸之路传入\n东汉明帝时由海路传入\n秦朝时经西域传入\n唐朝时由日本传入', 0, 0, 'A', '佛教约公元前6世纪产生于古代印度，西汉之际经丝绸之路传入中国；东汉明帝时佛教得到上层统治阶级的扶持。', 0, '[\"西汉之际经丝绸之路传入\",\"东汉明帝时由海路传入\",\"秦朝时经西域传入\",\"唐朝时由日本传入\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (863, 1, '佛教传入我国中原地区的时间是（　）', 0, '', '', '西汉末年\n东汉初年\n商朝\n唐朝', 0, 0, 'A', '佛教起源于古印度，西汉末年经丝绸之路传入中国。', 0, '[\"西汉末年\",\"东汉初年\",\"商朝\",\"唐朝\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (864, 7, '佛教传入中国的时间和途径是什么？产生了什么影响？', 0, '', '', '', 0, 0, '佛教起源于古印度，西汉末年经丝绸之路传入我国中原地区。其传入丰富了中国文化，在社会、思想、文学以及建筑、雕刻、绘画等方面产生了深远影响。', '考查佛教传入。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (865, 1, '公元200年，曹操以少胜多打败袁绍的战役是（　）', 0, '', '', '官渡之战\n赤壁之战\n巨鹿之战\n淝水之战', 0, 0, 'A', '官渡之战中曹操以少胜多打败袁绍，为曹操日后统一北方打下基础。', 0, '[\"官渡之战\",\"赤壁之战\",\"巨鹿之战\",\"淝水之战\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (866, 1, '官渡之战发生于（　）', 0, '', '', '200年\n208年\n220年\n229年', 0, 0, 'A', '200年曹操与袁绍在官渡决战。', 0, '[\"200年\",\"208年\",\"220年\",\"229年\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (867, 7, '官渡之战中曹操为什么能以少胜多？', 0, '', '', '', 0, 0, '曹操善于用人，采纳许攸的建议偷袭乌巢，烧毁袁绍的粮草；袁绍则骄傲轻敌、指挥失误，最终曹操以少胜多打败袁绍，为统一北方打下基础。', '考查官渡之战曹胜原因。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (868, 1, '公元208年赤壁之战的结果是（　）', 0, '', '', '孙刘联军获胜，为三国鼎立局面的形成奠定基础\n曹操获胜，统一全国\n袁绍获胜，占据荆州\n双方议和，划江而治', 0, 0, 'A', '赤壁之战中孙刘联军以少胜多，曹操失败，为三国鼎立局面的形成奠定基础。', 0, '[\"孙刘联军获胜，为三国鼎立局面的形成奠定基础\",\"曹操获胜，统一全国\",\"袁绍获胜，占据荆州\",\"双方议和，划江而治\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (869, 1, '赤壁之战发生于（　）', 0, '', '', '208年\n200年\n220年\n229年', 0, 0, 'A', '208年曹操南下，与孙刘联军在赤壁交战。', 0, '[\"208年\",\"200年\",\"220年\",\"229年\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (870, 7, '赤壁之战的结果和影响是什么？', 0, '', '', '', 0, 0, '孙刘联军以少胜多，大败曹军。赤壁之战为三国鼎立局面的形成奠定了基础。', '考查赤壁之战结果与影响。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (871, 7, '曹操能够统一北方的原因有哪些？', 0, '', '', '', 0, 0, '政治上“挟天子以令诸侯”，取得政治优势；用人上招揽各种人才；经济上实行屯田，重视农业生产，解决了军粮问题。', '本题考查曹操统一北方的原因，按政治、用人、经济三方面作答。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (872, 1, '曹操能够统一北方的重要原因是（　）', 0, '', '', '政治上“挟天子以令诸侯”，招贤纳士；经济上实行屯田\n袁绍主动让出地盘\n得到孙权大力支援\n汉献帝亲自率军作战', 0, 0, 'A', '曹操政治经济军事举措得当，故能统一北方。', 0, '[\"政治上“挟天子以令诸侯”，招贤纳士；经济上实行屯田\",\"袁绍主动让出地盘\",\"得到孙权大力支援\",\"汉献帝亲自率军作战\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (873, 7, '曹操为什么能够统一北方？', 0, '', '', '', 0, 0, '①政治上“挟天子以令诸侯”，取得政治优势，招揽人才；②经济上采用屯田，重视农业生产，解决了军粮问题；③军事上善用战术，官渡之战以少胜多打败袁绍。', '考查曹操统一北方的原因。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (874, 1, '三国鼎立局面中，220年称帝、定都洛阳的是（　）', 0, '', '', '曹丕（魏）\n刘备（蜀）\n孙权（吴）\n曹操', 0, 0, 'A', '220年曹丕称帝，定都洛阳，国号魏；221年刘备称帝，定都成都；229年孙权称帝，定都建业。', 0, '[\"曹丕（魏）\",\"刘备（蜀）\",\"孙权（吴）\",\"曹操\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (875, 1, '孙权称帝、建立吴的时间是（　）', 0, '', '', '229年\n220年\n221年\n208年', 0, 0, 'A', '220年曹丕建魏，221年刘备建蜀汉，229年孙权建吴，三国鼎立形成。', 0, '[\"229年\",\"220年\",\"221年\",\"208年\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (876, 7, '三国鼎立的局面是怎样形成的？', 0, '', '', '', 0, 0, '220年曹丕称帝，建立魏，定都洛阳；221年刘备称帝，建立蜀汉，定都成都；229年孙权称帝，建立吴，定都建业。三国鼎立的局面形成。', '考查三国鼎立形成。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (877, 7, '三国鼎立局面的形成有什么历史影响？', 0, '', '', '', 0, 0, '三国鼎立的形成，改变了天下分崩的局面，实现了局部统一。分裂中孕育着统一，三国鼎立是局部统一，是历史的进步，为西晋统一全国奠定基础。', '本题考查三国鼎立的影响，注意“局部统一”“孕育统一”的表述。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (878, 1, '三国鼎立局面形成的重要影响是（　）', 0, '', '', '使分裂的中国走向局部的统一，有利于社会经济的恢复和发展\n导致南北长期混战\n使社会经济严重衰退\n实现了全国统一', 0, 0, 'A', '三国鼎立实现了局部统一，有利于社会经济恢复和发展。', 0, '[\"使分裂的中国走向局部的统一，有利于社会经济的恢复和发展\",\"导致南北长期混战\",\"使社会经济严重衰退\",\"实现了全国统一\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (879, 7, '怎样评价三国鼎立的历史影响？', 0, '', '', '', 0, 0, '从东汉末年的割据混战到三国鼎立，实现了局部的统一；三个政权都注重发展经济，有利于社会经济的恢复和发展，为后来的统一奠定了基础。', '考查三国鼎立的影响。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (880, 1, '三国时期孙吴经济发展的突出表现是（　）', 0, '', '', '造船业发达，发展海外贸易，曾派卫温率船队到达夷洲\n推广翻车灌溉\n开辟通往欧洲的丝绸之路\n实行盐铁官营', 0, 0, 'A', '孙吴造船业发达，发展了海外贸易，孙权派卫温率船队到达夷洲（今台湾），加强了大陆与台湾的联系。', 0, '[\"造船业发达，发展海外贸易，曾派卫温率船队到达夷洲\",\"推广翻车灌溉\",\"开辟通往欧洲的丝绸之路\",\"实行盐铁官营\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (881, 1, '三国时期魏国发展经济的重要措施是（　）', 0, '', '', '大力屯田，兴修水利\n推广种植棉花\n大规模开展海外贸易\n废除农业生产', 0, 0, 'A', '魏国大力屯田、兴修水利；蜀国发展丝织业；吴国造船业发达。', 0, '[\"大力屯田，兴修水利\",\"推广种植棉花\",\"大规模开展海外贸易\",\"废除农业生产\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (882, 7, '三国时期经济发展的表现有哪些？', 0, '', '', '', 0, 0, '魏国大力屯田、兴修水利，北方生产得到恢复；蜀国发展农业和丝织业，蜀锦行销各地；吴国造船业发达，发展海外贸易，促进了江南地区的开发。', '考查三国经济。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (883, 1, '西晋建立于266年，其建立者和都城分别是（　）', 0, '', '', '司马炎、洛阳\n司马懿、建康\n刘裕、建康\n曹丕、洛阳', 0, 0, 'A', '266年司马炎称帝（晋武帝），建立西晋，定都洛阳。', 0, '[\"司马炎、洛阳\",\"司马懿、建康\",\"刘裕、建康\",\"曹丕、洛阳\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (884, 1, '西晋的建立者是（　）', 0, '', '', '司马炎\n司马懿\n司马睿\n曹丕', 0, 0, 'A', '266年司马炎自立为帝，改国号为晋，史称西晋。', 0, '[\"司马炎\",\"司马懿\",\"司马睿\",\"曹丕\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (885, 7, '西晋是怎样建立的？', 0, '', '', '', 0, 0, '266年司马炎自立为帝，改国号为晋，以洛阳为都，史称西晋，司马炎就是晋武帝。', '考查西晋建立。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (886, 1, '西晋灭吴、统一全国的时间是（　）', 0, '', '', '280年\n263年\n316年\n266年', 0, 0, 'A', '263年魏国灭蜀；280年西晋灭吴，统一全国；316年西晋灭亡。', 0, '[\"280年\",\"263年\",\"316年\",\"266年\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (887, 1, '西晋统一全国的时间是（　）', 0, '', '', '280年\n266年\n316年\n317年', 0, 0, 'A', '280年西晋灭掉吴国，统一全国。', 0, '[\"280年\",\"266年\",\"316年\",\"317年\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (888, 7, '西晋统一全国的时间和结果如何？', 0, '', '', '', 0, 0, '280年西晋灭掉吴国，统一全国，结束了分裂局面；但统一时间很短暂，不久即因内乱而衰落。', '考查西晋统一。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (889, 7, '八王之乱的原因和影响是什么？', 0, '', '', '', 0, 0, '原因：世家大族追求享乐；晋武帝大封诸侯，诸侯王势力日益强大；晋惠帝昏庸无能。影响：给北方社会造成巨大灾难；出现我国古代历史上第一次大规模的人口迁徙；成为西晋由盛而衰的转折点。', '本题考查八王之乱，原因与影响分点作答。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (890, 1, '“八王之乱”爆发的根本原因是（　）', 0, '', '', '大封同姓王，诸侯王势力过大\n少数民族大举内迁\n皇帝昏庸不理朝政\n严重自然灾害', 0, 0, 'A', '晋武帝大封同姓王，诸侯王势力过大，成为八王之乱的根源。', 0, '[\"大封同姓王，诸侯王势力过大\",\"少数民族大举内迁\",\"皇帝昏庸不理朝政\",\"严重自然灾害\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (891, 7, '“八王之乱”的原因和影响是什么？', 0, '', '', '', 0, 0, '晋武帝大封同姓王，诸侯王势力强大；晋惠帝时，诸侯王为争夺中央政权相互混战，历时十几年，史称“八王之乱”。影响：社会经济遭到严重破坏，西晋从此衰落。', '考查八王之乱。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (892, 1, '西晋灭亡于316年，其灭亡的直接原因是（　）', 0, '', '', '八王之乱和内迁各族武力进攻的双重打击，匈奴人攻陷西晋都城\n黄巾起义的打击\n淝水之战失败\n侯景之乱', 0, 0, 'A', '八王之乱和内迁各族武力进攻的双重打击下，316年匈奴人攻陷西晋都城，西晋灭亡。', 0, '[\"八王之乱和内迁各族武力进攻的双重打击，匈奴人攻陷西晋都城\",\"黄巾起义的打击\",\"淝水之战失败\",\"侯景之乱\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (893, 1, '西晋灭亡的时间是（　）', 0, '', '', '316年\n280年\n317年\n383年', 0, 0, 'A', '316年西晋被内迁的匈奴人灭亡。', 0, '[\"316年\",\"280年\",\"317年\",\"383年\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (894, 7, '西晋是怎样灭亡的？', 0, '', '', '', 0, 0, '八王之乱使西晋国力衰弱，内迁的匈奴等少数民族乘机起兵反晋，316年西晋被内迁的匈奴人灭亡。', '考查西晋灭亡。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (895, 1, '东汉、魏、晋时期内迁的北方少数民族被称为“五胡”，它们是（　）', 0, '', '', '匈奴、鲜卑、羯、氐、羌\n匈奴、突厥、契丹、女真、党项\n鲜卑、吐蕃、回纥、靺鞨、契丹\n羯、氐、羌、越、俚', 0, 0, 'A', '东汉、魏、晋时期内迁的北方民族主要有匈奴、鲜卑、羯、氐、羌，合称“五胡”。', 0, '[\"匈奴、鲜卑、羯、氐、羌\",\"匈奴、突厥、契丹、女真、党项\",\"鲜卑、吐蕃、回纥、靺鞨、契丹\",\"羯、氐、羌、越、俚\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (896, 1, '东汉、魏、晋时期内迁的少数民族主要有（　）', 0, '', '', '匈奴、鲜卑、羯、氐、羌\n突厥、回鹘、吐蕃\n契丹、女真、党项\n蒙古、满族、回族', 0, 0, 'A', '内迁民族主要是匈奴、鲜卑、羯、氐、羌等。', 0, '[\"匈奴、鲜卑、羯、氐、羌\",\"突厥、回鹘、吐蕃\",\"契丹、女真、党项\",\"蒙古、满族、回族\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (897, 7, '北方各族内迁的方向和主要民族是什么？', 0, '', '', '', 0, 0, '东汉、魏、晋时期，北方的匈奴、鲜卑、羯、氐、羌等族不断内迁，主要迁往黄河流域，与汉族杂居。', '考查北方各族内迁。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (898, 1, '北方各族内迁的特点（迁徙方向）是（　）', 0, '', '', '北方民族迁往中原，中原汉族迁往江南\n中原汉族迁往西域\n南方民族大规模迁往北方\n各族人民集中迁往沿海地区', 0, 0, 'A', '内迁的特点是北方民族迁往中原，中原汉族迁往江南；内迁促进了北方的民族交融和江南地区的开发。', 0, '[\"北方民族迁往中原，中原汉族迁往江南\",\"中原汉族迁往西域\",\"南方民族大规模迁往北方\",\"各族人民集中迁往沿海地区\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (899, 1, '北方各族内迁的特点之一是（　）', 0, '', '', '内迁民族分布广泛，与汉族杂居，民族交融加强\n内迁民族全部迁往江南\n内迁民族与汉族完全隔绝\n内迁只发生在北方草原', 0, 0, 'A', '内迁各族遍布黄河流域，与汉族杂居，民族交融加强。', 0, '[\"内迁民族分布广泛，与汉族杂居，民族交融加强\",\"内迁民族全部迁往江南\",\"内迁民族与汉族完全隔绝\",\"内迁只发生在北方草原\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (900, 7, '北方各族内迁有什么影响？', 0, '', '', '', 0, 0, '促进了民族交融：内迁各族与汉族杂居，学习汉族先进的农业生产技术，逐渐改变原来生活习俗；汉族也吸收了少数民族的文化，为后来的民族大交融奠定了基础。', '考查内迁的影响。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (901, 1, '东晋建立于317年，其建立者和都城分别是（　）', 0, '', '', '司马睿、建康\n司马炎、洛阳\n刘裕、建康\n孙权、建业', 0, 0, 'A', '317年司马睿定都建康（今南京），史称东晋；420年东晋灭亡。', 0, '[\"司马睿、建康\",\"司马炎、洛阳\",\"刘裕、建康\",\"孙权、建业\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (902, 1, '东晋的建立者是（　）', 0, '', '', '司马睿\n司马炎\n司马懿\n刘裕', 0, 0, 'A', '317年司马睿在建康称帝，重建晋朝，史称东晋。', 0, '[\"司马睿\",\"司马炎\",\"司马懿\",\"刘裕\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (903, 7, '东晋是怎样建立的？', 0, '', '', '', 0, 0, '316年西晋灭亡后，317年司马睿在建康称帝，重建晋朝，史称东晋。', '考查东晋建立。', 0, '[]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (904, 1, '东晋政治上“王与马，共天下”反映的是（　）', 0, '', '', '门阀政治\n外戚宦官专权\n藩镇割据\n君主专制强化', 0, 0, 'A', '“王与马，共天下”反映东晋门阀政治的特点，士族与皇权共治。', 0, '[\"门阀政治\",\"外戚宦官专权\",\"藩镇割据\",\"君主专制强化\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (905, 1, '东晋政治的重要特点是（　）', 0, '', '', '门阀政治，士族专权\n君主专制空前强化\n藩镇割据\n中央集权高度发展', 0, 0, 'A', '东晋形成门阀政治，士族轮流执掌朝政。', 0, '[\"门阀政治，士族专权\",\"君主专制空前强化\",\"藩镇割据\",\"中央集权高度发展\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (906, 7, '东晋门阀政治的表现是什么？', 0, '', '', '', 0, 0, '东晋政权依靠王导等大士族的支持，形成“王与马，共天下”的局面，士族轮流执掌朝政，门阀政治成为东晋政治的重要特点。', '考查门阀政治。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (907, 1, '东晋初期北伐、收复黄河以南部分地区的著名将领是（　）', 0, '', '', '祖逖\n桓温\n谢安\n刘裕', 0, 0, 'A', '东晋多次北伐，在祖逖（闻鸡起舞、中流击楫）等人的努力下，曾收复黄河以南的部分地区。', 0, '[\"祖逖\",\"桓温\",\"谢安\",\"刘裕\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (908, 1, '“闻鸡起舞”的典故与谁有关（　）', 0, '', '', '祖逖\n岳飞\n班超\n司马睿', 0, 0, 'A', '“闻鸡起舞”讲的是祖逖立志北伐、勤奋自励的故事。', 0, '[\"祖逖\",\"岳飞\",\"班超\",\"司马睿\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (909, 7, '祖逖北伐的情况如何？', 0, '', '', '', 0, 0, '东晋初年，祖逖立志北伐，率军渡江北进，收复了黄河以南的部分地区；但遭到朝廷猜忌，最终未能完成北伐大业。', '考查祖逖北伐。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (910, 1, '南朝四个朝代按先后顺序是（　）', 0, '', '', '宋、齐、梁、陈\n齐、宋、梁、陈\n梁、陈、宋、齐\n宋、梁、齐、陈', 0, 0, 'A', '420—589年，南方政权相继出现宋、齐、梁、陈四个朝代，都定都建康，统称“南朝”。', 0, '[\"宋、齐、梁、陈\",\"齐、宋、梁、陈\",\"梁、陈、宋、齐\",\"宋、梁、齐、陈\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (911, 1, '南朝四个政权依次是（　）', 0, '', '', '宋、齐、梁、陈\n齐、宋、梁、陈\n梁、陈、宋、齐\n陈、宋、齐、梁', 0, 0, 'A', '东晋后南方相继出现宋、齐、梁、陈四个王朝。', 0, '[\"宋、齐、梁、陈\",\"齐、宋、梁、陈\",\"梁、陈、宋、齐\",\"陈、宋、齐、梁\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (912, 7, '南朝包括哪几个政权？都城在哪里？', 0, '', '', '', 0, 0, '东晋灭亡后，南方相继出现宋、齐、梁、陈四个王朝，都城都在建康，统称“南朝”。', '考查南朝更替。', 0, '[]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (913, 7, '东晋南朝时期江南地区得到开发的原因有哪些？', 0, '', '', '', 0, 0, '①经济因素：北方人口南迁，给江南地区带来大量劳动力、生产工具和生产技术（根本原因）；②自然因素：江南地区自然条件优越；③政治因素：南方战乱较少，社会比较安定；④南方统治者重视农业发展；⑤南下移民和当地民众的共同努力。', '本题考查江南开发的原因，注意“北人南迁”是根本原因。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (914, 1, '江南地区得以开发的最主要条件是（　）', 0, '', '', '江南地区自然条件优越\n统治者大力提倡\n社会动荡不安\n北方人口大量南迁', 0, 0, 'A', '最主要条件是江南自然条件优越，重要原因是北方人口南迁。', 0, '[\"江南地区自然条件优越\",\"统治者大力提倡\",\"社会动荡不安\",\"北方人口大量南迁\"]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (915, 7, '江南地区开发的原因有哪些？', 0, '', '', '', 0, 0, '①江南自然条件优越（雨量充沛、气候适宜、土地肥沃）；②北方人口大量南迁，带来劳动力和中原先进的生产工具与技术；③江南地区战乱较少，社会秩序比较安定；④南方统治者重视发展经济。', '考查江南开发原因。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (916, 1, '下列不属于南朝时期江南地区农业发展表现的是（　）', 0, '', '', '出现曲辕犁和筒车\n推广和改进犁耕，实行精耕细作\n推广选种、育种、田间管理和施用粪肥等技术\n实行麦稻兼作，种植双季稻', 0, 0, 'A', '曲辕犁和筒车出现于唐朝；南朝农业表现为精耕细作、推广先进生产技术、麦稻兼作与双季稻等。', 0, '[\"出现曲辕犁和筒车\",\"推广和改进犁耕，实行精耕细作\",\"推广选种、育种、田间管理和施用粪肥等技术\",\"实行麦稻兼作，种植双季稻\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (917, 1, '下列不属于江南地区开发表现的是（　）', 0, '', '', '大规模使用机器耕作\n大量荒地被开垦\n兴修水利工程\n推广犁耕和施肥技术', 0, 0, 'A', '江南开发表现为开垦荒地、兴修水利、推广犁耕和施肥技术、实行多种经营，不具有机器耕作。', 0, '[\"大规模使用机器耕作\",\"大量荒地被开垦\",\"兴修水利工程\",\"推广犁耕和施肥技术\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (918, 7, '江南地区开发的表现有哪些？', 0, '', '', '', 0, 0, '农业：大量荒地被开垦，兴修水利工程，推广犁耕和施肥技术，实行农业多种经营。手工业：缫丝、织布、制瓷、冶铸、造船、造纸、制盐等都有显著发展。商业：建康成为商业最为活跃的大都市。', '考查江南开发表现。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (919, 7, '江南地区的开发有什么意义？对今天的经济建设有何启示？', 0, '', '', '', 0, 0, '意义：南方经济迅速发展，使南北方经济趋于平衡，为经济重心南移奠定基础。启示：重视科技发展，重视人才引进；团结协作；维护社会安定；制定合理的政策；保护环境。', '本题考查江南开发的意义与启示，意义要落到“经济重心南移”。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (920, 1, '江南地区开发的重要意义是（　）', 0, '', '', '为经济重心南移奠定了基础\n结束了南北分裂\n实现了全国统一\n造成北强南弱的局面', 0, 0, 'A', '江南开发促进了南方经济发展，为经济重心南移奠定基础。', 0, '[\"为经济重心南移奠定了基础\",\"结束了南北分裂\",\"实现了全国统一\",\"造成北强南弱的局面\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (921, 7, '江南地区的开发有什么历史意义？', 0, '', '', '', 0, 0, '促进了南方社会经济的发展，缩小了南北经济差距，为经济重心南移奠定了基础，对后世我国经济格局产生了深远影响。', '考查江南开发意义。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (922, 1, '383年前秦与东晋之间进行的战役是（　）', 0, '', '', '淝水之战\n赤壁之战\n官渡之战\n巨鹿之战', 0, 0, 'A', '383年淝水之战，东晋以少胜多，前秦大败，前秦很快瓦解灭亡，北方再度陷入分裂和混战。', 0, '[\"淝水之战\",\"赤壁之战\",\"官渡之战\",\"巨鹿之战\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (923, 1, '淝水之战的交战双方是（　）', 0, '', '', '前秦与东晋\n曹操与袁绍\n北魏与南朝\n西晋与吴国', 0, 0, 'A', '383年前秦进攻东晋，双方在淝水交战。', 0, '[\"前秦与东晋\",\"曹操与袁绍\",\"北魏与南朝\",\"西晋与吴国\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (924, 7, '淝水之战中前秦失败的原因是什么？', 0, '', '', '', 0, 0, '前秦内部民族矛盾尖锐、军心不稳；苻坚骄傲轻敌、指挥失误；东晋军民团结一致、战术得当，以少胜多。战后前秦瓦解，北方再次陷入混战分裂。', '考查淝水之战前秦失败原因。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (925, 1, '439年统一北方、结束十六国分裂割据局面的是（　）', 0, '', '', '北魏\n前秦\n东晋\n西晋', 0, 0, 'A', '4世纪后期鲜卑拓跋部建立北魏，439年北魏统一北方，结束了十六国分裂割据的局面。', 0, '[\"北魏\",\"前秦\",\"东晋\",\"西晋\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (926, 1, '建立北魏的民族是（　）', 0, '', '', '鲜卑族\n匈奴族\n羯族\n氐族', 0, 0, 'A', '北魏是鲜卑族拓跋部建立的政权。', 0, '[\"鲜卑族\",\"匈奴族\",\"羯族\",\"氐族\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (927, 7, '北魏统一北方有什么意义？', 0, '', '', '', 0, 0, '439年北魏统一黄河流域，结束了十六国以来分裂割据的局面，为北方民族的交融和经济的恢复发展创造了条件。', '考查北魏统一北方。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (928, 7, '北魏孝文帝改革的主要措施有哪些？', 0, '', '', '', 0, 0, '494年迁都洛阳；推行汉化措施：说汉语、穿汉服、改汉姓、与汉人通婚。改革的目的是巩固在北方的统治、学习汉族先进文化。', '本题考查孝文帝改革的措施，注意迁都与汉化两类。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (929, 1, '孝文帝改革中“易服装”的内容是（　）', 0, '', '', '规定官员和百姓一律穿戴汉族服饰\n规定一律改穿鲜卑服饰\n强制剃发易服\n禁止穿汉族服饰', 0, 0, 'A', '孝文帝规定官员和百姓一律穿戴汉族服饰。', 0, '[\"规定官员和百姓一律穿戴汉族服饰\",\"规定一律改穿鲜卑服饰\",\"强制剃发易服\",\"禁止穿汉族服饰\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (930, 7, '孝文帝改革在语言、姓氏和婚姻方面作了哪些规定？', 0, '', '', '', 0, 0, '①说汉语：规定官员在朝廷上必须使用汉语；②改汉姓：把鲜卑族姓氏改为汉族姓氏；③通婚姻：鼓励鲜卑贵族与汉族贵族联姻。此外还迁都洛阳、易服装、用汉制学汉礼。', '考查孝文帝改革的语言姓氏婚姻措施。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (931, 1, '北魏孝文帝改革的作用是（　）', 0, '', '', '促进了民族交融，增强了北魏实力，推动了北魏封建化进程\n实现了全国统一\n结束了南北朝对峙局面\n使北魏统一了江南地区', 0, 0, 'A', '孝文帝改革促进了民族交融，增强了北魏实力，推动北魏封建化进程；改革要顺应历史发展潮流，改革不是一帆风顺的。', 0, '[\"促进了民族交融，增强了北魏实力，推动了北魏封建化进程\",\"实现了全国统一\",\"结束了南北朝对峙局面\",\"使北魏统一了江南地区\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (932, 1, '孝文帝改革带来的结果是（　）', 0, '', '', '促进了民族交融，也增强了北魏的实力\n导致北魏迅速灭亡\n恢复了鲜卑旧俗\n阻碍了民族交往', 0, 0, 'A', '孝文帝改革促进了民族交融，也增强了北魏的实力。', 0, '[\"促进了民族交融，也增强了北魏的实力\",\"导致北魏迅速灭亡\",\"恢复了鲜卑旧俗\",\"阻碍了民族交往\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (933, 7, '北魏孝文帝改革有什么作用？', 0, '', '', '', 0, 0, '促进了民族交融，也增强了北魏的实力；使北魏的汉化程度大大加深，加速了北方民族交融的进程。', '考查孝文帝改革作用。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (934, 7, '比较商鞅变法与北魏孝文帝改革的异同。', 0, '', '', '', 0, 0, '相同：过程都遇到了守旧势力的反对和阻碍，结果都取得了成功。不同：商鞅变法侧重于富国强兵，目的是国富兵强、在兼并战争中取得优势地位；孝文帝改革侧重于制度的更新、迁都和移风易俗，目的是缓和矛盾、改变鲜卑族的落后状态、加强对中原的统治。', '本题考查两次改革比较，按“同—异”结构作答。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (935, 1, '商鞅变法与孝文帝改革的共同作用是（　）', 0, '', '', '都推动了社会进步\n都推行汉化政策\n都实行分封制\n都以失败告终', 0, 0, 'A', '两次改革都顺应时代潮流，推动了社会进步。', 0, '[\"都推动了社会进步\",\"都推行汉化政策\",\"都实行分封制\",\"都以失败告终\"]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (936, 7, '商鞅变法和孝文帝改革在改革重点上有什么不同？', 0, '', '', '', 0, 0, '商鞅变法侧重政治经济制度的变革，以富国强兵为目标，使秦国强盛、为统一奠定基础；孝文帝改革侧重学习汉族文化、推行汉化，以促进民族交融、巩固统治为目标。两者都顺应了历史潮流，推动了社会进步。', '考查两次改革重点的差异。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (937, 1, '北朝时期民族交融在生活习俗方面的表现是（　）', 0, '', '', '汉族学习少数民族的饮食、服装、用具，少数民族学习汉族的农业技艺\n少数民族全部迁回草原从事游牧\n汉族改穿胡服后不再从事农业生产\n各民族之间禁止通婚', 0, 0, 'A', '民族交融表现为生产生活上互相学习、政治上少数民族统治者沿袭中原统治方式、文化习俗上汉语成为北方主要通用语言、民族心理上胡汉观念渐趋淡薄。', 0, '[\"汉族学习少数民族的饮食、服装、用具，少数民族学习汉族的农业技艺\",\"少数民族全部迁回草原从事游牧\",\"汉族改穿胡服后不再从事农业生产\",\"各民族之间禁止通婚\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (938, 1, '北方民族交融的重要表现是（　）', 0, '', '', '各族相互学习生产技术和生活习俗，汉语成为通用语言\n各民族彼此隔绝\n少数民族完全消失\n汉族放弃农耕改营游牧', 0, 0, 'A', '民族交融表现为生产生活相互学习、汉语成为通用语言、习俗相互影响、民族隔阂减少。', 0, '[\"各族相互学习生产技术和生活习俗，汉语成为通用语言\",\"各民族彼此隔绝\",\"少数民族完全消失\",\"汉族放弃农耕改营游牧\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (939, 7, '北方民族交融有哪些表现？', 0, '', '', '', 0, 0, '①生产生活上相互学习：汉族学习少数民族的畜牧业经验，少数民族学习汉族的农业生产技术；②语言上汉语成为北方通用语言；③服饰、饮食、习俗上相互影响；④民族之间的隔阂与偏见逐渐减少。', '考查民族交融表现。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (940, 7, '北方民族交融有什么影响？', 0, '', '', '', 0, 0, '①为中华民族的发展注入了新的动力；②进一步丰富了中华民族的物质文明和精神文明；③为隋唐时期统一多民族国家的发展奠定了基础。', '本题考查民族交融的影响，注意与隋唐统一多民族国家的联系。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (941, 1, '北方民族交融的历史影响是（　）', 0, '', '', '为隋唐时期的统一和繁荣奠定了基础\n导致北方长期分裂\n使社会经济严重衰退\n中断了中华文明', 0, 0, 'A', '民族交融为隋唐时期统一多民族国家的繁荣与发展奠定基础。', 0, '[\"为隋唐时期的统一和繁荣奠定了基础\",\"导致北方长期分裂\",\"使社会经济严重衰退\",\"中断了中华文明\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (942, 7, '北方民族交融产生了什么影响？', 0, '', '', '', 0, 0, '促进了北方经济文化的发展，丰富了中华民族的物质文化生活，为隋唐时期统一多民族国家的繁荣与发展奠定了基础。', '考查民族交融影响。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (943, 1, '下列政权更替顺序正确的是（　）', 0, '', '', '夏—商—西周—春秋战国—秦—西汉—东汉—三国—西晋\n夏—商—西周—秦—春秋战国—西汉—东汉\n夏—西周—商—春秋战国—秦—东汉—三国\n夏—商—东周—秦—三国—西晋—南朝', 0, 0, 'A', '按教材线索：夏—商—西周—东周（春秋、战国）—秦—西汉—东汉—三国（魏蜀吴）—西晋—东晋—南朝。', 0, '[\"夏—商—西周—春秋战国—秦—西汉—东汉—三国—西晋\",\"夏—商—西周—秦—春秋战国—西汉—东汉\",\"夏—西周—商—春秋战国—秦—东汉—三国\",\"夏—商—东周—秦—三国—西晋—南朝\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (944, 1, '三国两晋南北朝时期的总体特征是（　）', 0, '', '', '政权分立与民族交融\n统一多民族国家的巩固\n经济重心完成南移\n君主专制空前强化', 0, 0, 'A', '该时期的总体特征是政权分立与民族交融。', 0, '[\"政权分立与民族交融\",\"统一多民族国家的巩固\",\"经济重心完成南移\",\"君主专制空前强化\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (945, 7, '请按时间顺序梳理三国两晋南北朝的政权更替线索。', 0, '', '', '', 0, 0, '三国（魏、蜀、吴）→西晋短暂统一→东晋与十六国并立→南朝（宋、齐、梁、陈）与北朝（北魏→东魏、西魏→北齐、北周）并立→589年隋灭陈，统一全国。', '考查政权更替线索。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (946, 1, '我国现存最早的一部完整的农书是（　）', 0, '', '', '《齐民要术》\n《氾胜之书》\n《水经注》\n《九章算术》', 0, 0, 'A', '北朝贾思勰撰写的《齐民要术》是我国现存最早的一部完整的农书，强调遵道自然规律、因地制宜。', 0, '[\"《齐民要术》\",\"《氾胜之书》\",\"《水经注》\",\"《九章算术》\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (947, 1, '《齐民要术》的作者是（　）', 0, '', '', '贾思勰\n郦道元\n祖冲之\n顾恺之', 0, 0, 'A', '北朝贾思勰著《齐民要术》，是我国现存最早的一部完整的农书。', 0, '[\"贾思勰\",\"郦道元\",\"祖冲之\",\"顾恺之\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (948, 7, '《齐民要术》的内容和价值是什么？', 0, '', '', '', 0, 0, '北朝贾思勰所著，总结了农、林、牧、副、渔等方面的生产技术，强调农业生产要因地制宜、不误农时。它是我国现存最早的一部完整的农书，在世界农学史上占有重要地位。', '考查《齐民要术》。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (949, 1, '把圆周率精确到小数点以后第七位的南朝科学家是（　）', 0, '', '', '祖冲之\n贾思勰\n郦道元\n张衡', 0, 0, 'A', '祖冲之把圆周率精确到小数点以后的第七位数字，领先世界近千年，还著有《缀术》，创制《大明历》。', 0, '[\"祖冲之\",\"贾思勰\",\"郦道元\",\"张衡\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (950, 1, '祖冲之把圆周率精确到（　）', 0, '', '', '小数点以后第七位\n小数点以后第三位\n小数点以后第五位\n小数点以后第九位', 0, 0, 'A', '祖冲之把圆周率精确到小数点以后第七位，领先世界近千年。', 0, '[\"小数点以后第七位\",\"小数点以后第三位\",\"小数点以后第五位\",\"小数点以后第九位\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (951, 7, '祖冲之的科学成就有哪些？', 0, '', '', '', 0, 0, '把圆周率精确到小数点以后第七位数字，领先世界近千年；创制《大明历》；还制造了指南车、水碓磨、千里船等。', '考查祖冲之成就。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (952, 1, '被后人誉为“书圣”的东晋书法家是（　）', 0, '', '', '王羲之\n钟繇\n胡昭\n顾恺之', 0, 0, 'A', '东晋王羲之被后人誉为“书圣”，代表作《兰亭集序》被称为“天下第一行书”。', 0, '[\"王羲之\",\"钟繇\",\"胡昭\",\"顾恺之\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (953, 1, '被誉为“书圣”的是（　）', 0, '', '', '王羲之\n钟繇\n顾恺之\n颜真卿', 0, 0, 'A', '东晋王羲之被誉为“书圣”，代表作《兰亭集序》。', 0, '[\"王羲之\",\"钟繇\",\"顾恺之\",\"颜真卿\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (954, 7, '三国两晋南北朝时期有哪些书法成就？', 0, '', '', '', 0, 0, '曹魏钟繇独创楷书书法；东晋王羲之被誉为“书圣”，其代表作《兰亭集序》被誉为“天下第一行书”；北魏的碑刻书体苍劲厚重，独具特色。', '考查书法成就。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (955, 1, '东晋画家顾恺之的代表作是（　）', 0, '', '', '《女史箴图》和《洛神赋图》\n《兰亭集序》\n《水经注》\n《齐民要术》', 0, 0, 'A', '顾恺之代表作有《女史箴图》和《洛神赋图》，这一时期以人物画为主，山水画开始兴起。', 0, '[\"《女史箴图》和《洛神赋图》\",\"《兰亭集序》\",\"《水经注》\",\"《齐民要术》\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (956, 1, '《洛神赋图》的作者是（　）', 0, '', '', '顾恺之\n王羲之\n吴道子\n张择端', 0, 0, 'A', '东晋顾恺之的代表作有《女史箴图》《洛神赋图》。', 0, '[\"顾恺之\",\"王羲之\",\"吴道子\",\"张择端\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (957, 7, '三国两晋南北朝时期有哪些绘画成就？', 0, '', '', '', 0, 0, '东晋顾恺之擅长人物画，代表作有《女史箴图》《洛神赋图》，其画线条优美活泼、人物传神，很有个性。', '考查绘画成就。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (958, 1, '下列石窟艺术代表中位于山西大同的是（　）', 0, '', '', '云冈石窟\n龙门石窟\n莫高窟\n麦积山石窟', 0, 0, 'A', '山西大同云冈石窟、河南洛阳龙门石窟均开凿于北朝时期，继承了秦汉时期雕塑特点，又吸收了外来佛教艺术。', 0, '[\"云冈石窟\",\"龙门石窟\",\"莫高窟\",\"麦积山石窟\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (959, 1, '山西大同的著名石窟是（　）', 0, '', '', '云冈石窟\n龙门石窟\n莫高窟\n麦积山石窟', 0, 0, 'A', '山西大同有云冈石窟，河南洛阳有龙门石窟。', 0, '[\"云冈石窟\",\"龙门石窟\",\"莫高窟\",\"麦积山石窟\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (960, 7, '三国两晋南北朝时期的石窟艺术有哪些代表？有什么特点？', 0, '', '', '', 0, 0, '代表有山西大同的云冈石窟、河南洛阳的龙门石窟。这些石窟继承了传统雕塑艺术，又吸收了外来艺术特点，形成了独具特色的石窟艺术。', '考查石窟艺术。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (961, 1, '南朝民歌与北朝民歌的风格特点分别是（　）', 0, '', '', '清婉缠绵、慷慨豪迈\n慷慨豪迈、清婉缠绵\n质朴无华、华丽雕琢\n雄健浑厚、清新自然', 0, 0, 'A', '南朝民歌清婉缠绵，北朝民歌慷慨豪迈，体现出南北方不同的特点；建安文学则以曹氏父子的诗健劲雄浑为代表。', 0, '[\"清婉缠绵、慷慨豪迈\",\"慷慨豪迈、清婉缠绵\",\"质朴无华、华丽雕琢\",\"雄健浑厚、清新自然\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (962, 1, '下列属于三国两晋南北朝时期文学成就的是（　）', 0, '', '', '陶渊明的田园诗\n《诗经》\n《离骚》\n唐诗的繁荣', 0, 0, 'A', '《诗经》《离骚》是先秦作品，唐诗属唐代，陶渊明的田园诗属该时期。', 0, '[\"陶渊明的田园诗\",\"《诗经》\",\"《离骚》\",\"唐诗的繁荣\"]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (963, 7, '三国两晋南北朝时期有哪些文学成就？', 0, '', '', '', 0, 0, '有以曹操父子为代表的“建安文学”，陶渊明的田园诗，南北朝民歌（如《木兰诗》《敕勒歌》），以及《文心雕龙》等文学批评著作。', '考查文学成就。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (964, 1, '北魏地理学家郦道元的著作是（　）', 0, '', '', '《水经注》\n《齐民要术》\n《大明历》\n《洛神赋图》', 0, 0, 'A', '北魏郦道元撰《水经注》，是一部综合性的地理著作。', 0, '[\"《水经注》\",\"《齐民要术》\",\"《大明历》\",\"《洛神赋图》\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (965, 1, '《水经注》的作者是（　）', 0, '', '', '郦道元\n贾思勰\n祖冲之\n顾恺之', 0, 0, 'A', '北魏郦道元著《水经注》，是一部综合性的地理著作。', 0, '[\"郦道元\",\"贾思勰\",\"祖冲之\",\"顾恺之\"]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (966, 7, '《水经注》的内容和价值是什么？', 0, '', '', '', 0, 0, '北魏郦道元以《水经》为纲，写成综合性地理著作，记载了河道水系以及沿岸的山川、城镇、物产、风俗、历史古迹等，兼具地理学与文学价值。', '考查《水经注》。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (967, 7, '材料一：在北京人遗址中，考古工作者发现了大量打制石器、成堆的灰烬层、烧骨和烧石，有的灰烬层厚达6米。材料二：北京人遗址出土的动物化石种类繁多，既有鹿、马等食草动物，也有虎、豹等猛兽。请结合材料回答：', 0, '', '', '', 0, 0, '', '', 0, '[]', 0, 1, 2, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (968, 7, '材料一中的灰烬层和烧骨说明了什么？用火对北京人的生存有什么意义？', 0, '', '', '', 0, 0, '说明北京人已经会使用火，并且会长时间保存火种。用火可以烧烤食物、照明、取暖、驱赶野兽，改善了生存条件，增强了人类适应自然的能力，是人类进化过程中的重要标志。', '考查北京人用火的证据与意义。', 0, '', 967, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (969, 1, '北京人生活的年代距今约（　）', 0, '', '', '70万—20万年\n170万年\n3万年\n1万年', 0, 0, 'A', '北京人生活在距今约70万—20万年。', 0, '[\"70万—20万年\",\"170万年\",\"3万年\",\"1万年\"]', 967, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (970, 7, '材料：河姆渡遗址发现了大量干栏式建筑的木构件遗迹，还出土了成堆的稻谷、稻壳和骨耜；半坡遗址则发现了半地穴式房屋、窖穴和粟的遗存，以及磨制石器和骨制箭头。请结合材料回答：', 0, '', '', '', 0, 0, '', '', 0, '[]', 0, 1, 2, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (971, 7, '河姆渡人与半坡人的房屋样式有何不同？造成这种差异的主要原因是什么？', 0, '', '', '', 0, 0, '河姆渡人住干栏式房屋，半坡人住半地穴式房屋。原因：两地自然环境不同。河姆渡地处长江流域，气候湿热、雨水多、地面潮湿，干栏式房屋可防潮通风、抵御虫蛇；半坡地处黄河流域，气候干燥寒冷、风沙大，半地穴式房屋可保暖避风。这说明先民能够因地制宜。', '考查房屋样式差异的原因。', 0, '', 970, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (972, 1, '半坡人种植的主要农作物是（　）', 0, '', '', '粟\n水稻\n小麦\n玉米', 0, 0, 'A', '半坡人主要种植粟，河姆渡人主要种植水稻。', 0, '[\"粟\",\"水稻\",\"小麦\",\"玉米\"]', 970, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (973, 7, '材料：距今约5300—4300年的良渚古城，由宫殿区、内城和外城组成，城外有由11条水坝组成的大型水利系统；城内外的贵族墓地里随葬有精美的玉器。距今约4300—4000年的陶寺都城，城内有宫殿区、仓储区，还发现有观象台遗迹。请结合材料回答：', 0, '', '', '', 0, 0, '', '', 0, '[]', 0, 1, 2, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (974, 7, '上述考古发现说明了什么？', 0, '', '', '', 0, 0, '说明当时长江下游和黄河中游地区已经出现了早期国家，社会分化明显、阶级已经产生，有大规模的工程组织能力和权力中心；也说明中华文明的起源具有多元一体的特征，各区域文明相互交流、相互影响，最终汇聚为以中原为核心的中华文明。', '考查良渚、陶寺发现的意义。', 0, '', 973, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (975, 1, '良渚古城的考古发现证明，长江下游地区出现早期国家的时间是（　）', 0, '', '', '距今约5000年左右\n距今约7000年左右\n距今约1万年左右\n距今约3000年左右', 0, 0, 'A', '良渚古城的发现证明距今约5000年左右长江下游地区已经出现早期国家。', 0, '[\"距今约5000年左右\",\"距今约7000年左右\",\"距今约1万年左右\",\"距今约3000年左右\"]', 973, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (976, 7, '材料：《左传》记载：“昔武王克商，光有天下，其兄弟之国者十有五人，姬姓之国者四十人，皆举亲也。”又载：“封建亲戚，以藩屏周。”请结合材料回答：', 0, '', '', '', 0, 0, '', '', 0, '[]', 0, 1, 2, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (977, 7, '材料反映的是西周的哪一制度？实行这一制度的目的是什么？', 0, '', '', '', 0, 0, '反映的是分封制。目的是稳定周初的政治形势，巩固疆土（巩固周王朝的统治），通过“封建亲戚，以藩屏周”，用同姓宗亲和功臣建立诸侯国，拱卫周王室。', '考查分封制及目的。', 0, '', 976, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (978, 7, '结合所学知识，说明这一制度的作用和弊端。', 0, '', '', '', 0, 0, '作用：保证了周王朝对地方的控制，稳定了政局，扩大了统治范围，确立了周王朝的社会等级制度。弊端：诸侯在封地内拥有较大权力，随着实力增强逐渐脱离周王控制，导致春秋时期王室衰微、诸侯争霸，分封制逐步瓦解。', '考查分封制的作用与弊端。', 0, '', 976, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (979, 7, '材料：齐桓公任用管仲为相，改革内政、发展生产、改革军制，并以“尊王攘夷”为号召，召集诸侯会盟，成为春秋时期第一个霸主。孔子评价说：“管仲相桓公，霸诸侯，一匡天下，民到于今受其赐。”请结合材料回答：', 0, '', '', '', 0, 0, '', '', 0, '[]', 0, 1, 2, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (980, 7, '齐桓公为什么能够成为春秋时期的第一个霸主？', 0, '', '', '', 0, 0, '①任用管仲改革，改革内政、发展生产、改革军制，使齐国实力增强；②以“尊王攘夷”为号召，取得政治上的主动；③通过会盟诸侯，树立威信；④齐国地理位置优越，有渔盐之利。', '考查齐桓公首霸的原因。', 0, '', 979, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (981, 7, '我们应该怎样评价春秋时期的诸侯争霸？', 0, '', '', '', 0, 0, '消极方面：争霸战争给社会和人民带来巨大灾难，社会动荡不安。积极方面：在争霸过程中，一些强大的诸侯国兼并弱小诸侯国，有利于实现局部统一；促进了各民族之间的交往与交融，产生了华夏认同观念。', '考查评价诸侯争霸。', 0, '', 979, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (982, 7, '材料：《史记·商君列传》记载：“僇力本业，耕织致粟帛多者复其身。事末利及怠而贫者，举以为收孥。”又载：“有军功者，各以率受上爵。”请结合材料回答：', 0, '', '', '', 0, 0, '', '', 0, '[]', 0, 1, 2, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (983, 7, '材料反映了商鞅变法的哪些措施？这些措施有什么作用？', 0, '', '', '', 0, 0, '“耕织致粟帛多者复其身”是鼓励耕织，生产粮食、布帛多的人可免除徭役；“有军功者，各以率受上爵”是奖励军功，按军功大小授予爵位并赏赐土地。作用：提高了人民的生产积极性和军队的战斗力，使秦国实现国富兵强。', '考查商鞅变法经济军事措施。', 0, '', 982, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (984, 7, '商鞅变法对秦国历史发展产生了什么影响？', 0, '', '', '', 0, 0, '使秦国的综合国力大为增强，提高了军队战斗力，一跃成为最强盛的诸侯国，为以后秦统一中国奠定了基础。', '考查商鞅变法影响。', 0, '', 982, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (985, 7, '材料一：“为政以德，譬如北辰，居其所而众星共之。”材料二：“兼相爱，交相利。”材料三：“不别亲疏，不殊贵贱，一断于法。”请结合材料回答：', 0, '', '', '', 0, 0, '', '', 0, '[]', 0, 1, 2, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (986, 7, '三则材料分别反映了哪一学派的主张？其代表人物分别是谁？', 0, '', '', '', 0, 0, '材料一反映儒家主张“为政以德”，代表人物是孔子（战国时期为孟子、荀子）；材料二反映墨家主张“兼爱”“非攻”，代表人物是墨子；材料三反映法家主张以法治国，代表人物是韩非。', '考查诸子学派与主张。', 0, '', 985, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (987, 7, '这些学派纷纷提出主张的社会背景是什么？', 0, '', '', '', 0, 0, '春秋战国时期经济大发展、政治大动荡、社会大变革：铁犁牛耕推广、生产力提高，井田制瓦解；周王室衰微分封制崩溃，诸侯争霸；士阶层活跃，私学兴起。各阶级各阶层从自身利益出发提出治理社会的主张，形成百家争鸣的局面。', '考查百家争鸣背景。', 0, '', 985, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (988, 7, '材料：甲骨文中常见“卜雨”“卜年”“卜狩”等记载，如“癸卯卜，今日雨”。甲骨上还刻有干支纪日、日食月食记录以及征伐、祭祀等内容。请结合材料回答：', 0, '', '', '', 0, 0, '', '', 0, '[]', 0, 1, 2, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (989, 7, '甲骨文的发现和研究有什么重要价值？', 0, '', '', '', 0, 0, '甲骨文是我国已发现的古代文字中年代最早、体系较为完整的成熟文字，我国有文字可考的历史从商朝开始；甲骨文为研究商朝的政治、经济、军事、天文历法等提供了珍贵的第一手资料，也反映了汉字的造字方法和演变过程。', '考查甲骨文的价值。', 0, '', 988, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (990, 1, '“日”“月”“人”等字采用的造字方法是（　）', 0, '', '', '象形\n指事\n会意\n形声', 0, 0, 'A', '“日”“月”“人”用线条描摹实物形状，属于象形。', 0, '[\"象形\",\"指事\",\"会意\",\"形声\"]', 988, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (991, 7, '材料：《史记·秦始皇本纪》记载：“分天下以为三十六郡，郡置守、尉、监。”又载：“一法度衡石丈尺，车同轨，书同文字。”请结合材料回答：', 0, '', '', '', 0, 0, '', '', 0, '[]', 0, 1, 2, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (992, 7, '材料反映了秦朝在地方推行的什么制度？这一制度有什么作用？', 0, '', '', '', 0, 0, '反映的是郡县制。郡的长官由朝廷直接任免，不能世袭。作用：加强了中央对地方的控制，有利于维护国家统一；郡县制的普遍推行，开创了此后我国历代王朝地方行政的基本模式。', '考查郡县制。', 0, '', 991, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (993, 7, '除郡县制外，秦始皇还采取了哪些巩固统一的措施？', 0, '', '', '', 0, 0, '统一文字（以小篆为标准）、统一货币（圆形方孔半两钱）、统一度量衡、统一车轨和道路宽窄，修驰道、开凿灵渠，北击匈奴并修筑长城，南征越族等。', '考查巩固统一的措施。', 0, '', 991, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (994, 7, '材料：《史记·陈涉世家》记载：“且壮士不死即已，死即举大名耳，王侯将相宁有种乎！”起义军“斩木为兵，揭竿为旗”，攻占陈县后建立政权。请结合材料回答：', 0, '', '', '', 0, 0, '', '', 0, '[]', 0, 1, 2, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (995, 7, '这次起义爆发的原因是什么？', 0, '', '', '', 0, 0, '根本原因是秦的暴政：赋税沉重、徭役兵役繁重、刑罚严苛、焚书坑儒，使人民生活困苦、社会矛盾激化。直接原因是陈胜、吴广等戍卒遇雨误期，按秦律当斩，被迫揭竿而起。', '考查起义原因。', 0, '', 994, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (996, 7, '这次起义在中国历史上的地位如何？', 0, '', '', '', 0, 0, '陈胜、吴广起义是中国历史上第一次农民大起义，虽然失败，但沉重打击了秦朝的统治，鼓舞了后世千百万劳动人民反抗压迫的斗争。', '考查起义地位。', 0, '', 994, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (997, 7, '材料：汉文帝下诏说：“夫农，天下之本也，其开籍田，朕亲率耕，以给宗庙粢盛。”他还下令减轻田租，把田租由十五税一减为三十税一，并多次减免徭役。请结合材料回答：', 0, '', '', '', 0, 0, '', '', 0, '[]', 0, 1, 2, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (998, 7, '材料反映了汉初统治者实行什么政策？其具体措施有哪些？', 0, '', '', '', 0, 0, '反映了休养生息政策。措施：以农为本，重视农业生产；轻徭薄赋，减轻农民负担；提倡勤俭治国；减轻刑罚。', '考查休养生息措施。', 0, '', 997, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (999, 7, '这一政策产生了什么结果？', 0, '', '', '', 0, 0, '使西汉社会经济得到恢复和发展，社会秩序安定，人口增长，出现了“文景之治”的盛世局面，为汉武帝时期巩固大一统奠定了物质基础。', '考查休养生息的结果。', 0, '', 997, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (1000, 7, '材料：《汉书·董仲舒传》记载：“诸不在六艺之科、孔子之术者，皆绝其道，勿使并进。”汉武帝采纳这一建议，并在长安兴办太学。请结合材料回答：', 0, '', '', '', 0, 0, '', '', 0, '[]', 0, 1, 2, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (1001, 7, '材料反映的是汉武帝采取的什么措施？其目的是什么？', 0, '', '', '', 0, 0, '反映的是“罢黜百家，尊崇儒术”。目的是加强思想控制、巩固大一统的局面，把儒家学说立为正统思想，使儒家忠君守礼的思想成为大一统政权的精神支柱。', '考查尊崇儒术。', 0, '', 1000, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (1002, 7, '汉武帝为巩固大一统还在政治、经济、军事方面采取了哪些措施？', 0, '', '', '', 0, 0, '政治：颁布“推恩令”削弱诸侯王势力，建立刺史制度监视地方。经济：把铸币权收归中央统一铸造五铢钱，实行盐铁官营、专卖，统一调配物资、平抑物价。军事：派卫青、霍去病北击匈奴。', '考查汉武帝巩固大一统措施。', 0, '', 1000, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (1003, 7, '材料：东汉末年流传着“苍天已死，黄天当立，岁在甲子，天下大吉”的口号，起义军头裹黄巾，旬日之间天下响应，京师震动。请结合材料回答：', 0, '', '', '', 0, 0, '', '', 0, '[]', 0, 1, 2, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (1004, 7, '材料反映的是哪次起义？这次起义有什么特点？', 0, '', '', '', 0, 0, '反映的是184年张角领导的黄巾起义。特点：利用宗教（太平道）组织发动群众，经过十多年长期准备，是一场有组织、有准备的农民大起义，规模大、波及范围广。', '考查黄巾起义及特点。', 0, '', 1003, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (1005, 7, '这次起义对东汉的统治产生了什么影响？', 0, '', '', '', 0, 0, '起义历时9个月被镇压而失败，但沉重打击了东汉的统治，使东汉政权一蹶不振，此后地方军阀势力坐大，东汉名存实亡。', '考查黄巾起义影响。', 0, '', 1003, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (1006, 7, '材料：《汉书·西域传》记载：“自玉门、阳关出西域有两道：从鄯善傍南山北，波河西行至莎车，为南道……自车师前王廷随北山，波河西行至疏勒，为北道。”请结合材料回答：', 0, '', '', '', 0, 0, '', '', 0, '[]', 0, 1, 2, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (1007, 7, '材料中的“两道”与哪一商路有关？请写出这条商路的主要路线。', 0, '', '', '', 0, 0, '与丝绸之路有关。路线：从长安出发，经河西走廊、今新疆地区，通往中亚、西亚，直到欧洲。', '考查丝绸之路路线。', 0, '', 1006, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (1008, 7, '这条商路的开通有什么历史意义？', 0, '', '', '', 0, 0, '它是古代东西方往来的大动脉，对于中国同其他国家和地区的贸易与文化交流起到了极大的促进作用；也促进了汉朝对西域的经营和统一多民族国家的发展。', '考查丝绸之路意义。', 0, '', 1006, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (1009, 7, '材料：《后汉书·蔡伦传》记载：“自古书契多编以竹简，其用缣帛者谓之为纸。缣贵而简重，并不便于人。伦乃造意，用树肤、麻头及敝布、鱼网以为纸。”请结合材料回答：', 0, '', '', '', 0, 0, '', '', 0, '[]', 0, 1, 2, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (1010, 7, '材料反映了哪一技术成就？它有什么重要意义？', 0, '', '', '', 0, 0, '反映的是蔡伦改进造纸术。他用树皮、麻头、破布、旧渔网等廉价原料造纸，使纸的质量提高、成本降低、便于推广，促进了文化的传播，是中国对世界文明的伟大贡献之一。', '考查造纸术改进及意义。', 0, '', 1009, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (1011, 7, '同一时期（秦汉）还有哪些重要的科技文化成就？', 0, '', '', '', 0, 0, '张仲景著《伤寒杂病论》并提出“治未病”，被尊为“医圣”；华佗制成“麻沸散”、创编“五禽戏”；《九章算术》总结周秦到汉代的数学成就；《氾胜之书》总结农业生产经验；司马迁著《史记》；道教兴起、佛教传入。', '考查秦汉科技文化成就。', 0, '', 1009, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (1012, 7, '材料：208年，曹操率大军南下，与孙刘联军在赤壁对峙。曹军战船首尾相连，周瑜采纳黄盖的建议，用火攻大败曹军。曹操率残部退回北方。请结合材料回答：', 0, '', '', '', 0, 0, '', '', 0, '[]', 0, 1, 2, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (1013, 7, '曹操在赤壁之战中失败的原因有哪些？', 0, '', '', '', 0, 0, '曹军多为北方人，不习水战，且水土不服、疾病流行；曹操骄傲轻敌，把战船首尾相连，给对手以可乘之机；孙刘联军联合抗敌，采用火攻战术，以己之长攻敌之短。', '考查赤壁之战曹败原因。', 0, '', 1012, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (1014, 7, '赤壁之战对当时的政治格局产生了什么影响？', 0, '', '', '', 0, 0, '赤壁之战后，曹操退回北方，不敢轻易南下，孙权在江东的地位更加巩固，刘备占据荆州部分地区并向西发展，为三国鼎立局面的形成奠定了基础。', '考查赤壁之战影响。', 0, '', 1012, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (1015, 7, '材料：西晋晋武帝大封同姓王，允许诸侯王拥有军队。晋惠帝时，诸侯王为争夺中央政权相互混战，历时十几年，史称“八王之乱”。与此同时，北方的匈奴、鲜卑、羯、氐、羌等族大量内迁。请结合材料回答：', 0, '', '', '', 0, 0, '', '', 0, '[]', 0, 1, 2, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (1016, 7, '“八王之乱”是怎样发生的？对西晋造成了什么后果？', 0, '', '', '', 0, 0, '原因：晋武帝大封同姓王，诸侯王势力强大，晋惠帝昏庸无能。影响：社会经济遭到严重破坏，人民生活困苦，西晋国力衰弱、从此衰落，也为少数民族起兵反晋提供了机会。', '考查八王之乱。', 0, '', 1015, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (1017, 7, '北方各族内迁这一现象有什么影响？', 0, '', '', '', 0, 0, '内迁各族与汉族杂居，学习汉族的农业生产技术，逐渐改变原来的生活习俗；汉族也吸收了少数民族的文化，促进了民族交融，为后来的民族大交融奠定了基础。', '考查内迁影响。', 0, '', 1015, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (1018, 7, '材料：《宋书》记载：“江南之为国盛矣……地广野丰，民勤本业，一岁或稔，则数郡忘饥。”又载：“兖、豫、徐、青、冀诸州之人，并侨立于江南。”请结合材料回答：', 0, '', '', '', 0, 0, '', '', 0, '[]', 0, 1, 2, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (1019, 7, '材料反映了什么历史现象？出现这一现象的原因有哪些？', 0, '', '', '', 0, 0, '反映了东晋南朝时期江南地区得到开发。原因：①江南自然条件优越；②北方人口大量南迁，带来劳动力和中原先进的生产工具与技术；③江南战乱相对较少，社会秩序比较安定；④南方统治者重视发展经济。', '考查江南开发。', 0, '', 1018, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (1020, 7, '江南地区的开发对南方经济地位的变化产生了什么影响？', 0, '', '', '', 0, 0, '促进了南方社会经济的发展，缩小了南北经济差距，为经济重心南移奠定了基础，对后世我国经济格局产生了深远影响。', '考查江南开发意义。', 0, '', 1018, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (1021, 7, '材料：北魏孝文帝下诏：“今欲断诸北语，一从正音。其年三十以上，习性已久，容不可猝革；三十以下，见在朝廷之人，语音不听仍旧。”他还下令改鲜卑姓为汉姓，鼓励鲜卑贵族与汉族贵族联姻。请结合材料回答：', 0, '', '', '', 0, 0, '', '', 0, '[]', 0, 1, 2, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (1022, 7, '材料反映了孝文帝改革的哪些措施？这些措施产生了什么作用？', 0, '', '', '', 0, 0, '反映的措施有：说汉语（官员在朝廷上必须使用汉语）、改汉姓、通婚姻（鲜卑贵族与汉族贵族联姻），此外还迁都洛阳、易服装、用汉制学汉礼。作用：促进了民族交融，也增强了北魏的实力，加速了北方民族交融的进程。', '考查孝文帝改革措施与作用。', 0, '', 1021, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (1023, 7, '结合所学知识，说明北方地区民族交融主要表现在哪些方面。', 0, '', '', '', 0, 0, '①生产生活上相互学习：汉族学习少数民族的畜牧业经验，少数民族学习汉族的农业生产技术；②语言上汉语成为北方通用语言；③服饰、饮食、习俗上相互影响；④民族之间的隔阂与偏见逐渐减少。', '考查民族交融表现。', 0, '', 1021, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (1024, 7, '材料：祖冲之“更开密法”，算出圆周率在3.1415926和3.1415927之间，并提出约率22/7和密率355/113。他还编制了《大明历》，制造了指南车、水碓磨、千里船等。请结合材料回答：', 0, '', '', '', 0, 0, '', '', 0, '[]', 0, 1, 2, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (1025, 7, '祖冲之的主要成就有哪些？他的圆周率成果有什么意义？', 0, '', '', '', 0, 0, '成就：把圆周率精确到小数点以后第七位数字，编制《大明历》，制造指南车、水碓磨、千里船等。圆周率成果领先世界近千年，是我国古代数学的重大成就，为后世天文、历法和数学研究提供了重要基础。', '考查祖冲之成就。', 0, '', 1024, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (1026, 7, '三国两晋南北朝时期还有哪些重要的科技文化成就？', 0, '', '', '', 0, 0, '农学有贾思勰的《齐民要术》（我国现存最早的一部完整的农书）；地理学有郦道元的《水经注》；书法有王羲之被誉为“书圣”，其《兰亭集序》被誉为“天下第一行书”；绘画有顾恺之的《女史箴图》《洛神赋图》；石窟艺术有云冈石窟、龙门石窟；文学有建安文学、陶渊明的田园诗、南北朝民歌等。', '考查该时期科技文化成就。', 0, '', 1024, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (1027, 7, '蓝田人与北京人在体质特征上有什么共同点？', 0, '', '', '', 0, 0, '都保留了猿的某些特征，但已经能够直立行走，会制作和使用打制石器；其中北京人的上肢与现代人基本相同，能够用手进行劳动。', '考查蓝田人与北京人的比较。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (1028, 7, '与北京人相比，山顶洞人有哪些进步？', 0, '', '', '', 0, 0, '山顶洞人掌握磨光和钻孔技术，会制作骨针，能用兽皮缝制衣服；会人工取火；已经有了审美观念和爱美意识，会用装饰品装扮自己。', '考查山顶洞人的进步。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (1029, 7, '研究人类起源和古环境变迁的主要证据是什么？为什么？', 0, '', '', '', 0, 0, '主要证据是化石。因为化石是保存在地层中的古生物遗体、遗物或遗迹，能够反映古人类的体质特征、生存年代和当时的环境状况，是研究人类起源和古环境变迁最直接、最可靠的实物依据。', '考查化石的价值。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (1030, 7, '原始社会生产力发展的主要标志有哪些？', 0, '', '', '', 0, 0, '磨制石器的使用、农业和畜牧业的产生、陶器的制作、聚落与定居生活的出现，以及后来铁制农具和牛耕的出现。', '考查原始社会生产力标志。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (1031, 7, '我国原始农业的作物分布有什么特点？', 0, '', '', '', 0, 0, '呈现出“南稻北粟”的特点：长江流域以种植水稻为主，黄河流域以种植粟为主，反映出我国先民因地制宜发展农业的智慧。', '考查原始农业作物分布。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (1032, 7, '良渚古城的大型水利系统说明了什么？', 0, '', '', '', 0, 0, '说明当时已经具备了较强的社会组织能力和动员能力，出现了公共权力和管理机构，社会已经分化、阶级已经产生，是早期国家出现的重要证据。', '考查良渚水利系统的意义。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (1033, 7, '为什么海内外华人常以“炎黄子孙”自称？', 0, '', '', '', 0, 0, '黄帝和炎帝被尊为中华民族的人文初祖。炎帝、黄帝部落联盟以后逐渐形成为华夏族，华夏族是汉族的前身，后来各民族不断交融，因此海内外华人常以“炎黄子孙”自称。', '考查炎黄子孙的由来。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (1034, 7, '商朝的统治区域和影响如何？', 0, '', '', '', 0, 0, '商朝势力范围东至大海，西到渭水上游，南抵长江流域，北达辽河一带；商朝创造了灿烂的青铜文明，甲骨文是我国已发现的最早的成熟文字，对后世产生深远影响。', '考查商朝的疆域与影响。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (1035, 7, '西周能够长期维持统治的原因有哪些？', 0, '', '', '', 0, 0, '实行分封制，通过层层分封拱卫周王室，加强了周王对地方的控制；制定礼乐制度，用礼乐规范等级秩序，维护统治；西周前期政治较为清明，社会经济得到发展。', '考查西周统治得以维持的原因。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (1036, 7, '春秋时期周王室衰微的原因有哪些？', 0, '', '', '', 0, 0, '①西周灭亡后平王东迁，周王室直接管辖的土地和人口大大减少，实力衰弱；②分封制下诸侯势力不断壮大，不再听从周王命令；③周王失去天下共主的威望，诸侯争霸、各自为政。', '考查王室衰微原因。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (1037, 7, '战国时期的兼并战争与春秋时期的争霸战争有什么不同？', 0, '', '', '', 0, 0, '目的不同：争霸战争以争夺霸主地位、号令诸侯为目的；兼并战争以兼并对方、统一天下为目的。规模不同：战国战争规模更大、参战人数更多、持续时间更长。结果不同：战国战争使诸侯国数量不断减少，为秦的统一创造了条件。', '考查两类战争比较。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (1038, 7, '战国时期社会经济取得重大发展的根本原因是什么？', 0, '', '', '', 0, 0, '根本原因是铁制农具和牛耕的推广使用，使社会生产力显著提高；同时各国的变法改革确立了新的政治经济秩序，也促进了社会经济的发展。', '考查战国经济发展根本原因。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (1039, 7, '孔子的核心思想是什么？应该怎样评价孔子的思想？', 0, '', '', '', 0, 0, '孔子的核心思想是“仁”，主张“仁者爱人”“为政以德”。评价：孔子的思想在当时并未被统治者采纳，但后来成为中国封建社会的正统思想，对中国的思想文化、伦理道德影响深远；我们应取其精华、去其糟粕，继承其重视道德修养、主张以德治国的合理成分。', '考查孔子的核心思想与评价。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (1040, 7, '二十四节气的制定说明了什么？', 0, '', '', '', 0, 0, '说明当时人们已经能够根据太阳的运动规律测定节气、掌握农时，反映出天文学与农业生产关系密切，天文观测对农业生产有巨大影响。', '考查二十四节气的意义。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (1041, 7, '青铜器为什么被视为身份地位乃至国家权力的象征？', 0, '', '', '', 0, 0, '因为青铜器铸造工艺复杂、需要大量人力物力，只有王公贵族才能拥有；青铜器主要用于祭祀和军事等国家大事，礼器的数量和规格体现等级身份；有的青铜器上铸有铭文，记录国家大事，因此成为身份地位乃至国家权力的象征。', '考查青铜器的象征意义。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (1042, 7, '《诗经》为什么具有很高的史料价值？', 0, '', '', '', 0, 0, '《诗经》是我国现存第一部诗歌总集，其中的作品多反映现实生活，内容涉及西周到春秋时期的社会生产、阶级关系、军事、婚姻、风俗等，保存了丰富的先秦史料，因此具有很高的史料价值。', '考查《诗经》的史料价值。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (1043, 7, '秦的统一对中国历史发展有什么深远影响？', 0, '', '', '', 0, 0, '结束了春秋战国以来长期分裂割据的局面，建立起我国历史上第一个统一多民族的封建国家；有利于社会稳定和经济文化的交流发展；开创的中央集权制度、统一文字货币度量衡等措施，对后世影响深远。', '考查秦统一的深远影响。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (1044, 7, '秦的暴政与秦末农民起义之间是什么关系？', 0, '', '', '', 0, 0, '因果关系。秦的暴政（赋税沉重、徭役兵役繁重、刑罚严苛、焚书坑儒）使社会矛盾空前激化，是农民起义爆发的根本原因；遇雨误期只是导火线。', '考查暴政与起义的关系。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (1045, 7, '秦朝灭亡的根本原因是什么？', 0, '', '', '', 0, 0, '秦朝的暴政激化了社会矛盾，失去民心。农民起义推翻秦朝统治，说明暴政必然导致灭亡，得民心者得天下。', '考查秦亡根本原因。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (1046, 7, '汉高祖的治国措施对西汉社会产生了什么影响？', 0, '', '', '', 0, 0, '使大量劳动力回到农业生产上，农民负担减轻，社会秩序逐步稳定，经济得到恢复和发展，为“文景之治”和西汉的强盛奠定了基础。', '考查汉初措施的影响。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (1047, 7, '汉武帝把铸币权收归中央有什么意义？', 0, '', '', '', 0, 0, '改变了汉初币制混乱、诸侯王和富商大贾私自铸币的局面，加强了中央对经济的控制，增加了国家财政收入，有利于巩固政治上的大一统。', '考查统一铸币的意义。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (1048, 7, '光武帝的治国措施体现了什么思想？', 0, '', '', '', 0, 0, '体现了以民为本、休养生息的思想。他释放奴婢、减轻刑罚、裁减官员、惩处贪官、缓和民族矛盾，都是为恢复生产、稳定社会、巩固统治服务。', '考查光武中兴体现的思想。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (1049, 7, '我们应该学习张骞的哪些优秀品质？', 0, '', '', '', 0, 0, '学习他不畏艰险、勇于开拓、坚韧不拔、忠于使命、矢志报国的品质；学习他面对困难不退缩、勇于探索未知世界的精神。', '考查张骞精神。', 0, '[]', 0, 0, 1, '', 0, 1);
INSERT INTO `x2_exam_question` VALUES (1050, 7, '西域都护府的设置说明了什么？', 0, '', '', '', 0, 0, '说明西汉对西域实行了有效的管理，西域正式归属中央政权，今新疆地区成为我国不可分割的一部分；也说明统一多民族国家得到巩固和发展。', '考查西域都护府的意义。', 0, '[]', 0, 0, 1, '', 0, 2);
INSERT INTO `x2_exam_question` VALUES (1051, 7, '《史记》为什么被鲁迅誉为“史家之绝唱，无韵之《离骚》”？', 0, '', '', '', 0, 0, '从史学看，《史记》是我国第一部纪传体通史，记述从黄帝到汉武帝约3000年的史事，体例完备、史料丰富，是史书的典范；从文学看，其语言生动、人物形象鲜明，具有很高的文学价值，故有此誉。', '考查《史记》的评价。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (1052, 7, '三国时期经济发展的共同特点是什么？', 0, '', '', '', 0, 0, '三个政权都重视发展生产、恢复经济：魏国屯田兴修水利，蜀国发展农业和丝织业，吴国发展造船和海外贸易；同时都注意开发本地区，尤其是吴国对江南的开发，为南方经济发展作出了贡献。', '考查三国经济共同点。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (1053, 7, '西晋短命而亡的原因有哪些？', 0, '', '', '', 0, 0, '①统治集团腐朽，晋惠帝昏庸无能；②大封同姓王导致八王之乱，国力衰弱；③对内迁少数民族压迫剥削，民族矛盾激化；④统治基础不稳，统一后未能恢复发展生产。', '考查西晋速亡原因。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (1054, 7, '南朝政权更替频繁说明了什么？', 0, '', '', '', 0, 0, '说明南朝统治者大多政治腐败、统治残暴，社会矛盾尖锐；也说明门阀士族势力强大、皇权不稳。但频繁更替并未改变南北对峙的格局，北方相对稳定发展，为后来隋朝统一奠定了基础。', '考查南朝更替的启示。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (1055, 7, '民族交融对中华民族的发展有什么意义？', 0, '', '', '', 0, 0, '民族交融促进了北方经济文化的发展，丰富了中华民族的物质文化生活，增强了各民族之间的联系与认同，为隋唐时期统一多民族国家的繁荣与发展奠定了基础，也为中华民族共同体的形成作出了重要贡献。', '考查民族交融意义。', 0, '[]', 0, 0, 1, '', 0, 3);
INSERT INTO `x2_exam_question` VALUES (1056, 7, '三国两晋南北朝时期文化成就取得的原因有哪些？', 0, '', '', '', 0, 0, '①北方民族交融和南方经济的发展，为文化发展提供了物质基础和交流条件；②各民族各地区文化交流频繁，佛教传入带来外来文化的影响；③科学家、艺术家个人的勤奋钻研和创新精神；④继承了秦汉以来的文化成果。', '考查该时期文化繁荣原因。', 0, '[]', 0, 0, 1, '', 0, 3);

-- ----------------------------
-- Table structure for x2_exam_question_relation
-- ----------------------------
DROP TABLE IF EXISTS `x2_exam_question_relation`;
CREATE TABLE `x2_exam_question_relation`  (
  `qkid` int NOT NULL AUTO_INCREMENT,
  `qkquestionid` int NOT NULL DEFAULT 0,
  `qkpointid` int NOT NULL DEFAULT 0,
  `qkstatus` int NULL DEFAULT 1,
  PRIMARY KEY (`qkid`) USING BTREE,
  INDEX `qkpointid`(`qkpointid` ASC) USING BTREE,
  INDEX `qkquestionid`(`qkquestionid` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 1013 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_exam_question_relation
-- ----------------------------
INSERT INTO `x2_exam_question_relation` VALUES (444, 448, 89, 1);
INSERT INTO `x2_exam_question_relation` VALUES (445, 449, 89, 1);
INSERT INTO `x2_exam_question_relation` VALUES (446, 450, 89, 1);
INSERT INTO `x2_exam_question_relation` VALUES (447, 451, 90, 1);
INSERT INTO `x2_exam_question_relation` VALUES (448, 452, 90, 1);
INSERT INTO `x2_exam_question_relation` VALUES (449, 453, 90, 1);
INSERT INTO `x2_exam_question_relation` VALUES (450, 454, 91, 1);
INSERT INTO `x2_exam_question_relation` VALUES (451, 455, 91, 1);
INSERT INTO `x2_exam_question_relation` VALUES (452, 456, 91, 1);
INSERT INTO `x2_exam_question_relation` VALUES (453, 457, 92, 1);
INSERT INTO `x2_exam_question_relation` VALUES (454, 458, 92, 1);
INSERT INTO `x2_exam_question_relation` VALUES (455, 459, 92, 1);
INSERT INTO `x2_exam_question_relation` VALUES (456, 460, 93, 1);
INSERT INTO `x2_exam_question_relation` VALUES (457, 461, 93, 1);
INSERT INTO `x2_exam_question_relation` VALUES (458, 462, 93, 1);
INSERT INTO `x2_exam_question_relation` VALUES (459, 463, 94, 1);
INSERT INTO `x2_exam_question_relation` VALUES (460, 464, 94, 1);
INSERT INTO `x2_exam_question_relation` VALUES (461, 465, 94, 1);
INSERT INTO `x2_exam_question_relation` VALUES (462, 466, 95, 1);
INSERT INTO `x2_exam_question_relation` VALUES (463, 467, 95, 1);
INSERT INTO `x2_exam_question_relation` VALUES (464, 468, 95, 1);
INSERT INTO `x2_exam_question_relation` VALUES (465, 469, 96, 1);
INSERT INTO `x2_exam_question_relation` VALUES (466, 470, 96, 1);
INSERT INTO `x2_exam_question_relation` VALUES (467, 471, 96, 1);
INSERT INTO `x2_exam_question_relation` VALUES (468, 472, 97, 1);
INSERT INTO `x2_exam_question_relation` VALUES (469, 473, 97, 1);
INSERT INTO `x2_exam_question_relation` VALUES (470, 474, 97, 1);
INSERT INTO `x2_exam_question_relation` VALUES (471, 475, 98, 1);
INSERT INTO `x2_exam_question_relation` VALUES (472, 476, 98, 1);
INSERT INTO `x2_exam_question_relation` VALUES (473, 477, 98, 1);
INSERT INTO `x2_exam_question_relation` VALUES (474, 478, 99, 1);
INSERT INTO `x2_exam_question_relation` VALUES (475, 479, 99, 1);
INSERT INTO `x2_exam_question_relation` VALUES (476, 480, 99, 1);
INSERT INTO `x2_exam_question_relation` VALUES (477, 481, 100, 1);
INSERT INTO `x2_exam_question_relation` VALUES (478, 482, 100, 1);
INSERT INTO `x2_exam_question_relation` VALUES (479, 483, 100, 1);
INSERT INTO `x2_exam_question_relation` VALUES (480, 484, 101, 1);
INSERT INTO `x2_exam_question_relation` VALUES (481, 485, 101, 1);
INSERT INTO `x2_exam_question_relation` VALUES (482, 486, 101, 1);
INSERT INTO `x2_exam_question_relation` VALUES (483, 487, 102, 1);
INSERT INTO `x2_exam_question_relation` VALUES (484, 488, 102, 1);
INSERT INTO `x2_exam_question_relation` VALUES (485, 489, 102, 1);
INSERT INTO `x2_exam_question_relation` VALUES (486, 490, 103, 1);
INSERT INTO `x2_exam_question_relation` VALUES (487, 491, 103, 1);
INSERT INTO `x2_exam_question_relation` VALUES (488, 492, 103, 1);
INSERT INTO `x2_exam_question_relation` VALUES (489, 493, 104, 1);
INSERT INTO `x2_exam_question_relation` VALUES (490, 494, 104, 1);
INSERT INTO `x2_exam_question_relation` VALUES (491, 495, 104, 1);
INSERT INTO `x2_exam_question_relation` VALUES (492, 496, 105, 1);
INSERT INTO `x2_exam_question_relation` VALUES (493, 497, 105, 1);
INSERT INTO `x2_exam_question_relation` VALUES (494, 498, 105, 1);
INSERT INTO `x2_exam_question_relation` VALUES (495, 499, 106, 1);
INSERT INTO `x2_exam_question_relation` VALUES (496, 500, 106, 1);
INSERT INTO `x2_exam_question_relation` VALUES (497, 501, 106, 1);
INSERT INTO `x2_exam_question_relation` VALUES (498, 502, 107, 1);
INSERT INTO `x2_exam_question_relation` VALUES (499, 503, 107, 1);
INSERT INTO `x2_exam_question_relation` VALUES (500, 504, 107, 1);
INSERT INTO `x2_exam_question_relation` VALUES (501, 505, 108, 1);
INSERT INTO `x2_exam_question_relation` VALUES (502, 506, 108, 1);
INSERT INTO `x2_exam_question_relation` VALUES (503, 507, 108, 1);
INSERT INTO `x2_exam_question_relation` VALUES (504, 508, 109, 1);
INSERT INTO `x2_exam_question_relation` VALUES (505, 509, 109, 1);
INSERT INTO `x2_exam_question_relation` VALUES (506, 510, 109, 1);
INSERT INTO `x2_exam_question_relation` VALUES (507, 511, 110, 1);
INSERT INTO `x2_exam_question_relation` VALUES (508, 512, 110, 1);
INSERT INTO `x2_exam_question_relation` VALUES (509, 513, 110, 1);
INSERT INTO `x2_exam_question_relation` VALUES (510, 514, 111, 1);
INSERT INTO `x2_exam_question_relation` VALUES (511, 515, 111, 1);
INSERT INTO `x2_exam_question_relation` VALUES (512, 516, 111, 1);
INSERT INTO `x2_exam_question_relation` VALUES (513, 517, 112, 1);
INSERT INTO `x2_exam_question_relation` VALUES (514, 518, 112, 1);
INSERT INTO `x2_exam_question_relation` VALUES (515, 519, 112, 1);
INSERT INTO `x2_exam_question_relation` VALUES (516, 520, 113, 1);
INSERT INTO `x2_exam_question_relation` VALUES (517, 521, 113, 1);
INSERT INTO `x2_exam_question_relation` VALUES (518, 522, 113, 1);
INSERT INTO `x2_exam_question_relation` VALUES (519, 523, 114, 1);
INSERT INTO `x2_exam_question_relation` VALUES (520, 524, 114, 1);
INSERT INTO `x2_exam_question_relation` VALUES (521, 525, 114, 1);
INSERT INTO `x2_exam_question_relation` VALUES (522, 526, 115, 1);
INSERT INTO `x2_exam_question_relation` VALUES (523, 527, 115, 1);
INSERT INTO `x2_exam_question_relation` VALUES (524, 528, 115, 1);
INSERT INTO `x2_exam_question_relation` VALUES (525, 529, 116, 1);
INSERT INTO `x2_exam_question_relation` VALUES (526, 530, 116, 1);
INSERT INTO `x2_exam_question_relation` VALUES (527, 531, 116, 1);
INSERT INTO `x2_exam_question_relation` VALUES (528, 532, 117, 1);
INSERT INTO `x2_exam_question_relation` VALUES (529, 533, 117, 1);
INSERT INTO `x2_exam_question_relation` VALUES (530, 534, 117, 1);
INSERT INTO `x2_exam_question_relation` VALUES (531, 535, 118, 1);
INSERT INTO `x2_exam_question_relation` VALUES (532, 536, 118, 1);
INSERT INTO `x2_exam_question_relation` VALUES (533, 537, 118, 1);
INSERT INTO `x2_exam_question_relation` VALUES (534, 538, 119, 1);
INSERT INTO `x2_exam_question_relation` VALUES (535, 539, 119, 1);
INSERT INTO `x2_exam_question_relation` VALUES (536, 540, 119, 1);
INSERT INTO `x2_exam_question_relation` VALUES (537, 541, 120, 1);
INSERT INTO `x2_exam_question_relation` VALUES (538, 542, 120, 1);
INSERT INTO `x2_exam_question_relation` VALUES (539, 543, 120, 1);
INSERT INTO `x2_exam_question_relation` VALUES (540, 544, 121, 1);
INSERT INTO `x2_exam_question_relation` VALUES (541, 545, 121, 1);
INSERT INTO `x2_exam_question_relation` VALUES (542, 546, 121, 1);
INSERT INTO `x2_exam_question_relation` VALUES (543, 547, 122, 1);
INSERT INTO `x2_exam_question_relation` VALUES (544, 548, 122, 1);
INSERT INTO `x2_exam_question_relation` VALUES (545, 549, 122, 1);
INSERT INTO `x2_exam_question_relation` VALUES (546, 550, 123, 1);
INSERT INTO `x2_exam_question_relation` VALUES (547, 551, 123, 1);
INSERT INTO `x2_exam_question_relation` VALUES (548, 552, 123, 1);
INSERT INTO `x2_exam_question_relation` VALUES (549, 553, 124, 1);
INSERT INTO `x2_exam_question_relation` VALUES (550, 554, 124, 1);
INSERT INTO `x2_exam_question_relation` VALUES (551, 555, 124, 1);
INSERT INTO `x2_exam_question_relation` VALUES (552, 556, 125, 1);
INSERT INTO `x2_exam_question_relation` VALUES (553, 557, 125, 1);
INSERT INTO `x2_exam_question_relation` VALUES (554, 558, 125, 1);
INSERT INTO `x2_exam_question_relation` VALUES (555, 559, 126, 1);
INSERT INTO `x2_exam_question_relation` VALUES (556, 560, 126, 1);
INSERT INTO `x2_exam_question_relation` VALUES (557, 561, 126, 1);
INSERT INTO `x2_exam_question_relation` VALUES (558, 562, 127, 1);
INSERT INTO `x2_exam_question_relation` VALUES (559, 563, 127, 1);
INSERT INTO `x2_exam_question_relation` VALUES (560, 564, 127, 1);
INSERT INTO `x2_exam_question_relation` VALUES (561, 565, 128, 1);
INSERT INTO `x2_exam_question_relation` VALUES (562, 566, 128, 1);
INSERT INTO `x2_exam_question_relation` VALUES (563, 567, 128, 1);
INSERT INTO `x2_exam_question_relation` VALUES (564, 568, 129, 1);
INSERT INTO `x2_exam_question_relation` VALUES (565, 569, 129, 1);
INSERT INTO `x2_exam_question_relation` VALUES (566, 570, 129, 1);
INSERT INTO `x2_exam_question_relation` VALUES (567, 571, 130, 1);
INSERT INTO `x2_exam_question_relation` VALUES (568, 572, 130, 1);
INSERT INTO `x2_exam_question_relation` VALUES (569, 573, 130, 1);
INSERT INTO `x2_exam_question_relation` VALUES (570, 574, 131, 1);
INSERT INTO `x2_exam_question_relation` VALUES (571, 575, 131, 1);
INSERT INTO `x2_exam_question_relation` VALUES (572, 576, 131, 1);
INSERT INTO `x2_exam_question_relation` VALUES (573, 577, 132, 1);
INSERT INTO `x2_exam_question_relation` VALUES (574, 578, 132, 1);
INSERT INTO `x2_exam_question_relation` VALUES (575, 579, 132, 1);
INSERT INTO `x2_exam_question_relation` VALUES (576, 580, 133, 1);
INSERT INTO `x2_exam_question_relation` VALUES (577, 581, 133, 1);
INSERT INTO `x2_exam_question_relation` VALUES (578, 582, 133, 1);
INSERT INTO `x2_exam_question_relation` VALUES (579, 583, 134, 1);
INSERT INTO `x2_exam_question_relation` VALUES (580, 584, 134, 1);
INSERT INTO `x2_exam_question_relation` VALUES (581, 585, 134, 1);
INSERT INTO `x2_exam_question_relation` VALUES (582, 586, 135, 1);
INSERT INTO `x2_exam_question_relation` VALUES (583, 587, 135, 1);
INSERT INTO `x2_exam_question_relation` VALUES (584, 588, 135, 1);
INSERT INTO `x2_exam_question_relation` VALUES (585, 589, 136, 1);
INSERT INTO `x2_exam_question_relation` VALUES (586, 590, 136, 1);
INSERT INTO `x2_exam_question_relation` VALUES (587, 591, 136, 1);
INSERT INTO `x2_exam_question_relation` VALUES (588, 592, 137, 1);
INSERT INTO `x2_exam_question_relation` VALUES (589, 593, 137, 1);
INSERT INTO `x2_exam_question_relation` VALUES (590, 594, 137, 1);
INSERT INTO `x2_exam_question_relation` VALUES (591, 595, 138, 1);
INSERT INTO `x2_exam_question_relation` VALUES (592, 596, 138, 1);
INSERT INTO `x2_exam_question_relation` VALUES (593, 597, 138, 1);
INSERT INTO `x2_exam_question_relation` VALUES (594, 598, 139, 1);
INSERT INTO `x2_exam_question_relation` VALUES (595, 599, 139, 1);
INSERT INTO `x2_exam_question_relation` VALUES (596, 600, 139, 1);
INSERT INTO `x2_exam_question_relation` VALUES (597, 601, 140, 1);
INSERT INTO `x2_exam_question_relation` VALUES (598, 602, 140, 1);
INSERT INTO `x2_exam_question_relation` VALUES (599, 603, 140, 1);
INSERT INTO `x2_exam_question_relation` VALUES (600, 604, 141, 1);
INSERT INTO `x2_exam_question_relation` VALUES (601, 605, 141, 1);
INSERT INTO `x2_exam_question_relation` VALUES (602, 606, 141, 1);
INSERT INTO `x2_exam_question_relation` VALUES (603, 607, 142, 1);
INSERT INTO `x2_exam_question_relation` VALUES (604, 608, 142, 1);
INSERT INTO `x2_exam_question_relation` VALUES (605, 609, 142, 1);
INSERT INTO `x2_exam_question_relation` VALUES (606, 610, 143, 1);
INSERT INTO `x2_exam_question_relation` VALUES (607, 611, 143, 1);
INSERT INTO `x2_exam_question_relation` VALUES (608, 612, 143, 1);
INSERT INTO `x2_exam_question_relation` VALUES (609, 613, 144, 1);
INSERT INTO `x2_exam_question_relation` VALUES (610, 614, 144, 1);
INSERT INTO `x2_exam_question_relation` VALUES (611, 615, 144, 1);
INSERT INTO `x2_exam_question_relation` VALUES (612, 616, 145, 1);
INSERT INTO `x2_exam_question_relation` VALUES (613, 617, 145, 1);
INSERT INTO `x2_exam_question_relation` VALUES (614, 618, 145, 1);
INSERT INTO `x2_exam_question_relation` VALUES (615, 619, 146, 1);
INSERT INTO `x2_exam_question_relation` VALUES (616, 620, 146, 1);
INSERT INTO `x2_exam_question_relation` VALUES (617, 621, 146, 1);
INSERT INTO `x2_exam_question_relation` VALUES (618, 622, 147, 1);
INSERT INTO `x2_exam_question_relation` VALUES (619, 623, 147, 1);
INSERT INTO `x2_exam_question_relation` VALUES (620, 624, 147, 1);
INSERT INTO `x2_exam_question_relation` VALUES (621, 625, 148, 1);
INSERT INTO `x2_exam_question_relation` VALUES (622, 626, 148, 1);
INSERT INTO `x2_exam_question_relation` VALUES (623, 627, 148, 1);
INSERT INTO `x2_exam_question_relation` VALUES (624, 628, 149, 1);
INSERT INTO `x2_exam_question_relation` VALUES (625, 629, 149, 1);
INSERT INTO `x2_exam_question_relation` VALUES (626, 630, 149, 1);
INSERT INTO `x2_exam_question_relation` VALUES (627, 631, 150, 1);
INSERT INTO `x2_exam_question_relation` VALUES (628, 632, 150, 1);
INSERT INTO `x2_exam_question_relation` VALUES (629, 633, 150, 1);
INSERT INTO `x2_exam_question_relation` VALUES (630, 634, 151, 1);
INSERT INTO `x2_exam_question_relation` VALUES (631, 635, 151, 1);
INSERT INTO `x2_exam_question_relation` VALUES (632, 636, 151, 1);
INSERT INTO `x2_exam_question_relation` VALUES (633, 637, 152, 1);
INSERT INTO `x2_exam_question_relation` VALUES (634, 638, 152, 1);
INSERT INTO `x2_exam_question_relation` VALUES (635, 639, 152, 1);
INSERT INTO `x2_exam_question_relation` VALUES (636, 640, 153, 1);
INSERT INTO `x2_exam_question_relation` VALUES (637, 641, 153, 1);
INSERT INTO `x2_exam_question_relation` VALUES (638, 642, 153, 1);
INSERT INTO `x2_exam_question_relation` VALUES (639, 643, 154, 1);
INSERT INTO `x2_exam_question_relation` VALUES (640, 644, 154, 1);
INSERT INTO `x2_exam_question_relation` VALUES (641, 645, 154, 1);
INSERT INTO `x2_exam_question_relation` VALUES (642, 646, 155, 1);
INSERT INTO `x2_exam_question_relation` VALUES (643, 647, 155, 1);
INSERT INTO `x2_exam_question_relation` VALUES (644, 648, 155, 1);
INSERT INTO `x2_exam_question_relation` VALUES (645, 649, 156, 1);
INSERT INTO `x2_exam_question_relation` VALUES (646, 650, 156, 1);
INSERT INTO `x2_exam_question_relation` VALUES (647, 651, 156, 1);
INSERT INTO `x2_exam_question_relation` VALUES (648, 652, 157, 1);
INSERT INTO `x2_exam_question_relation` VALUES (649, 653, 157, 1);
INSERT INTO `x2_exam_question_relation` VALUES (650, 654, 157, 1);
INSERT INTO `x2_exam_question_relation` VALUES (651, 655, 158, 1);
INSERT INTO `x2_exam_question_relation` VALUES (652, 656, 158, 1);
INSERT INTO `x2_exam_question_relation` VALUES (653, 657, 158, 1);
INSERT INTO `x2_exam_question_relation` VALUES (654, 658, 159, 1);
INSERT INTO `x2_exam_question_relation` VALUES (655, 659, 159, 1);
INSERT INTO `x2_exam_question_relation` VALUES (656, 660, 159, 1);
INSERT INTO `x2_exam_question_relation` VALUES (657, 661, 160, 1);
INSERT INTO `x2_exam_question_relation` VALUES (658, 662, 160, 1);
INSERT INTO `x2_exam_question_relation` VALUES (659, 663, 160, 1);
INSERT INTO `x2_exam_question_relation` VALUES (660, 664, 161, 1);
INSERT INTO `x2_exam_question_relation` VALUES (661, 665, 161, 1);
INSERT INTO `x2_exam_question_relation` VALUES (662, 666, 161, 1);
INSERT INTO `x2_exam_question_relation` VALUES (663, 667, 162, 1);
INSERT INTO `x2_exam_question_relation` VALUES (664, 668, 162, 1);
INSERT INTO `x2_exam_question_relation` VALUES (665, 669, 162, 1);
INSERT INTO `x2_exam_question_relation` VALUES (666, 670, 163, 1);
INSERT INTO `x2_exam_question_relation` VALUES (667, 671, 163, 1);
INSERT INTO `x2_exam_question_relation` VALUES (668, 672, 163, 1);
INSERT INTO `x2_exam_question_relation` VALUES (669, 673, 164, 1);
INSERT INTO `x2_exam_question_relation` VALUES (670, 674, 164, 1);
INSERT INTO `x2_exam_question_relation` VALUES (671, 675, 164, 1);
INSERT INTO `x2_exam_question_relation` VALUES (672, 676, 165, 1);
INSERT INTO `x2_exam_question_relation` VALUES (673, 677, 165, 1);
INSERT INTO `x2_exam_question_relation` VALUES (674, 678, 165, 1);
INSERT INTO `x2_exam_question_relation` VALUES (675, 679, 166, 1);
INSERT INTO `x2_exam_question_relation` VALUES (676, 680, 166, 1);
INSERT INTO `x2_exam_question_relation` VALUES (677, 681, 166, 1);
INSERT INTO `x2_exam_question_relation` VALUES (678, 682, 167, 1);
INSERT INTO `x2_exam_question_relation` VALUES (679, 683, 167, 1);
INSERT INTO `x2_exam_question_relation` VALUES (680, 684, 167, 1);
INSERT INTO `x2_exam_question_relation` VALUES (681, 685, 168, 1);
INSERT INTO `x2_exam_question_relation` VALUES (682, 686, 168, 1);
INSERT INTO `x2_exam_question_relation` VALUES (683, 687, 168, 1);
INSERT INTO `x2_exam_question_relation` VALUES (684, 688, 169, 1);
INSERT INTO `x2_exam_question_relation` VALUES (685, 689, 169, 1);
INSERT INTO `x2_exam_question_relation` VALUES (686, 690, 169, 1);
INSERT INTO `x2_exam_question_relation` VALUES (687, 691, 170, 1);
INSERT INTO `x2_exam_question_relation` VALUES (688, 692, 170, 1);
INSERT INTO `x2_exam_question_relation` VALUES (689, 693, 170, 1);
INSERT INTO `x2_exam_question_relation` VALUES (690, 694, 171, 1);
INSERT INTO `x2_exam_question_relation` VALUES (691, 695, 171, 1);
INSERT INTO `x2_exam_question_relation` VALUES (692, 696, 171, 1);
INSERT INTO `x2_exam_question_relation` VALUES (693, 697, 172, 1);
INSERT INTO `x2_exam_question_relation` VALUES (694, 698, 172, 1);
INSERT INTO `x2_exam_question_relation` VALUES (695, 699, 172, 1);
INSERT INTO `x2_exam_question_relation` VALUES (696, 700, 173, 1);
INSERT INTO `x2_exam_question_relation` VALUES (697, 701, 173, 1);
INSERT INTO `x2_exam_question_relation` VALUES (698, 702, 173, 1);
INSERT INTO `x2_exam_question_relation` VALUES (699, 703, 174, 1);
INSERT INTO `x2_exam_question_relation` VALUES (700, 704, 174, 1);
INSERT INTO `x2_exam_question_relation` VALUES (701, 705, 174, 1);
INSERT INTO `x2_exam_question_relation` VALUES (702, 706, 175, 1);
INSERT INTO `x2_exam_question_relation` VALUES (703, 707, 175, 1);
INSERT INTO `x2_exam_question_relation` VALUES (704, 708, 175, 1);
INSERT INTO `x2_exam_question_relation` VALUES (705, 709, 176, 1);
INSERT INTO `x2_exam_question_relation` VALUES (706, 710, 176, 1);
INSERT INTO `x2_exam_question_relation` VALUES (707, 711, 176, 1);
INSERT INTO `x2_exam_question_relation` VALUES (708, 712, 177, 1);
INSERT INTO `x2_exam_question_relation` VALUES (709, 713, 177, 1);
INSERT INTO `x2_exam_question_relation` VALUES (710, 714, 177, 1);
INSERT INTO `x2_exam_question_relation` VALUES (711, 715, 178, 1);
INSERT INTO `x2_exam_question_relation` VALUES (712, 716, 178, 1);
INSERT INTO `x2_exam_question_relation` VALUES (713, 717, 178, 1);
INSERT INTO `x2_exam_question_relation` VALUES (714, 718, 179, 1);
INSERT INTO `x2_exam_question_relation` VALUES (715, 719, 179, 1);
INSERT INTO `x2_exam_question_relation` VALUES (716, 720, 179, 1);
INSERT INTO `x2_exam_question_relation` VALUES (717, 721, 180, 1);
INSERT INTO `x2_exam_question_relation` VALUES (718, 722, 180, 1);
INSERT INTO `x2_exam_question_relation` VALUES (719, 723, 180, 1);
INSERT INTO `x2_exam_question_relation` VALUES (720, 724, 181, 1);
INSERT INTO `x2_exam_question_relation` VALUES (721, 725, 181, 1);
INSERT INTO `x2_exam_question_relation` VALUES (722, 726, 181, 1);
INSERT INTO `x2_exam_question_relation` VALUES (723, 727, 182, 1);
INSERT INTO `x2_exam_question_relation` VALUES (724, 728, 182, 1);
INSERT INTO `x2_exam_question_relation` VALUES (725, 729, 182, 1);
INSERT INTO `x2_exam_question_relation` VALUES (726, 730, 183, 1);
INSERT INTO `x2_exam_question_relation` VALUES (727, 731, 183, 1);
INSERT INTO `x2_exam_question_relation` VALUES (728, 732, 183, 1);
INSERT INTO `x2_exam_question_relation` VALUES (729, 733, 184, 1);
INSERT INTO `x2_exam_question_relation` VALUES (730, 734, 184, 1);
INSERT INTO `x2_exam_question_relation` VALUES (731, 735, 184, 1);
INSERT INTO `x2_exam_question_relation` VALUES (732, 736, 185, 1);
INSERT INTO `x2_exam_question_relation` VALUES (733, 737, 185, 1);
INSERT INTO `x2_exam_question_relation` VALUES (734, 738, 185, 1);
INSERT INTO `x2_exam_question_relation` VALUES (735, 739, 186, 1);
INSERT INTO `x2_exam_question_relation` VALUES (736, 740, 186, 1);
INSERT INTO `x2_exam_question_relation` VALUES (737, 741, 186, 1);
INSERT INTO `x2_exam_question_relation` VALUES (738, 742, 187, 1);
INSERT INTO `x2_exam_question_relation` VALUES (739, 743, 187, 1);
INSERT INTO `x2_exam_question_relation` VALUES (740, 744, 187, 1);
INSERT INTO `x2_exam_question_relation` VALUES (741, 745, 188, 1);
INSERT INTO `x2_exam_question_relation` VALUES (742, 746, 188, 1);
INSERT INTO `x2_exam_question_relation` VALUES (743, 747, 188, 1);
INSERT INTO `x2_exam_question_relation` VALUES (744, 748, 189, 1);
INSERT INTO `x2_exam_question_relation` VALUES (745, 749, 189, 1);
INSERT INTO `x2_exam_question_relation` VALUES (746, 750, 189, 1);
INSERT INTO `x2_exam_question_relation` VALUES (747, 751, 190, 1);
INSERT INTO `x2_exam_question_relation` VALUES (748, 752, 190, 1);
INSERT INTO `x2_exam_question_relation` VALUES (749, 753, 190, 1);
INSERT INTO `x2_exam_question_relation` VALUES (750, 754, 191, 1);
INSERT INTO `x2_exam_question_relation` VALUES (751, 755, 191, 1);
INSERT INTO `x2_exam_question_relation` VALUES (752, 756, 191, 1);
INSERT INTO `x2_exam_question_relation` VALUES (753, 757, 192, 1);
INSERT INTO `x2_exam_question_relation` VALUES (754, 758, 192, 1);
INSERT INTO `x2_exam_question_relation` VALUES (755, 759, 192, 1);
INSERT INTO `x2_exam_question_relation` VALUES (756, 760, 193, 1);
INSERT INTO `x2_exam_question_relation` VALUES (757, 761, 193, 1);
INSERT INTO `x2_exam_question_relation` VALUES (758, 762, 193, 1);
INSERT INTO `x2_exam_question_relation` VALUES (759, 763, 194, 1);
INSERT INTO `x2_exam_question_relation` VALUES (760, 764, 194, 1);
INSERT INTO `x2_exam_question_relation` VALUES (761, 765, 194, 1);
INSERT INTO `x2_exam_question_relation` VALUES (762, 766, 195, 1);
INSERT INTO `x2_exam_question_relation` VALUES (763, 767, 195, 1);
INSERT INTO `x2_exam_question_relation` VALUES (764, 768, 195, 1);
INSERT INTO `x2_exam_question_relation` VALUES (765, 769, 196, 1);
INSERT INTO `x2_exam_question_relation` VALUES (766, 770, 196, 1);
INSERT INTO `x2_exam_question_relation` VALUES (767, 771, 196, 1);
INSERT INTO `x2_exam_question_relation` VALUES (768, 772, 197, 1);
INSERT INTO `x2_exam_question_relation` VALUES (769, 773, 197, 1);
INSERT INTO `x2_exam_question_relation` VALUES (770, 774, 197, 1);
INSERT INTO `x2_exam_question_relation` VALUES (771, 775, 198, 1);
INSERT INTO `x2_exam_question_relation` VALUES (772, 776, 198, 1);
INSERT INTO `x2_exam_question_relation` VALUES (773, 777, 198, 1);
INSERT INTO `x2_exam_question_relation` VALUES (774, 778, 199, 1);
INSERT INTO `x2_exam_question_relation` VALUES (775, 779, 199, 1);
INSERT INTO `x2_exam_question_relation` VALUES (776, 780, 199, 1);
INSERT INTO `x2_exam_question_relation` VALUES (777, 781, 200, 1);
INSERT INTO `x2_exam_question_relation` VALUES (778, 782, 200, 1);
INSERT INTO `x2_exam_question_relation` VALUES (779, 783, 200, 1);
INSERT INTO `x2_exam_question_relation` VALUES (780, 784, 201, 1);
INSERT INTO `x2_exam_question_relation` VALUES (781, 785, 201, 1);
INSERT INTO `x2_exam_question_relation` VALUES (782, 786, 201, 1);
INSERT INTO `x2_exam_question_relation` VALUES (783, 787, 202, 1);
INSERT INTO `x2_exam_question_relation` VALUES (784, 788, 202, 1);
INSERT INTO `x2_exam_question_relation` VALUES (785, 789, 202, 1);
INSERT INTO `x2_exam_question_relation` VALUES (786, 790, 203, 1);
INSERT INTO `x2_exam_question_relation` VALUES (787, 791, 203, 1);
INSERT INTO `x2_exam_question_relation` VALUES (788, 792, 203, 1);
INSERT INTO `x2_exam_question_relation` VALUES (789, 793, 204, 1);
INSERT INTO `x2_exam_question_relation` VALUES (790, 794, 204, 1);
INSERT INTO `x2_exam_question_relation` VALUES (791, 795, 204, 1);
INSERT INTO `x2_exam_question_relation` VALUES (792, 796, 205, 1);
INSERT INTO `x2_exam_question_relation` VALUES (793, 797, 205, 1);
INSERT INTO `x2_exam_question_relation` VALUES (794, 798, 205, 1);
INSERT INTO `x2_exam_question_relation` VALUES (795, 799, 206, 1);
INSERT INTO `x2_exam_question_relation` VALUES (796, 800, 206, 1);
INSERT INTO `x2_exam_question_relation` VALUES (797, 801, 206, 1);
INSERT INTO `x2_exam_question_relation` VALUES (798, 802, 207, 1);
INSERT INTO `x2_exam_question_relation` VALUES (799, 803, 207, 1);
INSERT INTO `x2_exam_question_relation` VALUES (800, 804, 207, 1);
INSERT INTO `x2_exam_question_relation` VALUES (801, 805, 208, 1);
INSERT INTO `x2_exam_question_relation` VALUES (802, 806, 208, 1);
INSERT INTO `x2_exam_question_relation` VALUES (803, 807, 208, 1);
INSERT INTO `x2_exam_question_relation` VALUES (804, 808, 209, 1);
INSERT INTO `x2_exam_question_relation` VALUES (805, 809, 209, 1);
INSERT INTO `x2_exam_question_relation` VALUES (806, 810, 209, 1);
INSERT INTO `x2_exam_question_relation` VALUES (807, 811, 210, 1);
INSERT INTO `x2_exam_question_relation` VALUES (808, 812, 210, 1);
INSERT INTO `x2_exam_question_relation` VALUES (809, 813, 210, 1);
INSERT INTO `x2_exam_question_relation` VALUES (810, 814, 211, 1);
INSERT INTO `x2_exam_question_relation` VALUES (811, 815, 211, 1);
INSERT INTO `x2_exam_question_relation` VALUES (812, 816, 211, 1);
INSERT INTO `x2_exam_question_relation` VALUES (813, 817, 212, 1);
INSERT INTO `x2_exam_question_relation` VALUES (814, 818, 212, 1);
INSERT INTO `x2_exam_question_relation` VALUES (815, 819, 212, 1);
INSERT INTO `x2_exam_question_relation` VALUES (816, 820, 213, 1);
INSERT INTO `x2_exam_question_relation` VALUES (817, 821, 213, 1);
INSERT INTO `x2_exam_question_relation` VALUES (818, 822, 213, 1);
INSERT INTO `x2_exam_question_relation` VALUES (819, 823, 214, 1);
INSERT INTO `x2_exam_question_relation` VALUES (820, 824, 214, 1);
INSERT INTO `x2_exam_question_relation` VALUES (821, 825, 214, 1);
INSERT INTO `x2_exam_question_relation` VALUES (822, 826, 215, 1);
INSERT INTO `x2_exam_question_relation` VALUES (823, 827, 215, 1);
INSERT INTO `x2_exam_question_relation` VALUES (824, 828, 215, 1);
INSERT INTO `x2_exam_question_relation` VALUES (825, 829, 216, 1);
INSERT INTO `x2_exam_question_relation` VALUES (826, 830, 216, 1);
INSERT INTO `x2_exam_question_relation` VALUES (827, 831, 216, 1);
INSERT INTO `x2_exam_question_relation` VALUES (828, 832, 217, 1);
INSERT INTO `x2_exam_question_relation` VALUES (829, 833, 217, 1);
INSERT INTO `x2_exam_question_relation` VALUES (830, 834, 217, 1);
INSERT INTO `x2_exam_question_relation` VALUES (831, 835, 218, 1);
INSERT INTO `x2_exam_question_relation` VALUES (832, 836, 218, 1);
INSERT INTO `x2_exam_question_relation` VALUES (833, 837, 218, 1);
INSERT INTO `x2_exam_question_relation` VALUES (834, 838, 219, 1);
INSERT INTO `x2_exam_question_relation` VALUES (835, 839, 219, 1);
INSERT INTO `x2_exam_question_relation` VALUES (836, 840, 219, 1);
INSERT INTO `x2_exam_question_relation` VALUES (837, 841, 220, 1);
INSERT INTO `x2_exam_question_relation` VALUES (838, 842, 220, 1);
INSERT INTO `x2_exam_question_relation` VALUES (839, 843, 220, 1);
INSERT INTO `x2_exam_question_relation` VALUES (840, 844, 221, 1);
INSERT INTO `x2_exam_question_relation` VALUES (841, 845, 221, 1);
INSERT INTO `x2_exam_question_relation` VALUES (842, 846, 221, 1);
INSERT INTO `x2_exam_question_relation` VALUES (843, 847, 222, 1);
INSERT INTO `x2_exam_question_relation` VALUES (844, 848, 222, 1);
INSERT INTO `x2_exam_question_relation` VALUES (845, 849, 222, 1);
INSERT INTO `x2_exam_question_relation` VALUES (846, 850, 223, 1);
INSERT INTO `x2_exam_question_relation` VALUES (847, 851, 223, 1);
INSERT INTO `x2_exam_question_relation` VALUES (848, 852, 223, 1);
INSERT INTO `x2_exam_question_relation` VALUES (849, 853, 224, 1);
INSERT INTO `x2_exam_question_relation` VALUES (850, 854, 224, 1);
INSERT INTO `x2_exam_question_relation` VALUES (851, 855, 224, 1);
INSERT INTO `x2_exam_question_relation` VALUES (852, 856, 225, 1);
INSERT INTO `x2_exam_question_relation` VALUES (853, 857, 225, 1);
INSERT INTO `x2_exam_question_relation` VALUES (854, 858, 225, 1);
INSERT INTO `x2_exam_question_relation` VALUES (855, 859, 226, 1);
INSERT INTO `x2_exam_question_relation` VALUES (856, 860, 226, 1);
INSERT INTO `x2_exam_question_relation` VALUES (857, 861, 226, 1);
INSERT INTO `x2_exam_question_relation` VALUES (858, 862, 227, 1);
INSERT INTO `x2_exam_question_relation` VALUES (859, 863, 227, 1);
INSERT INTO `x2_exam_question_relation` VALUES (860, 864, 227, 1);
INSERT INTO `x2_exam_question_relation` VALUES (861, 865, 228, 1);
INSERT INTO `x2_exam_question_relation` VALUES (862, 866, 228, 1);
INSERT INTO `x2_exam_question_relation` VALUES (863, 867, 228, 1);
INSERT INTO `x2_exam_question_relation` VALUES (864, 868, 229, 1);
INSERT INTO `x2_exam_question_relation` VALUES (865, 869, 229, 1);
INSERT INTO `x2_exam_question_relation` VALUES (866, 870, 229, 1);
INSERT INTO `x2_exam_question_relation` VALUES (867, 871, 230, 1);
INSERT INTO `x2_exam_question_relation` VALUES (868, 872, 230, 1);
INSERT INTO `x2_exam_question_relation` VALUES (869, 873, 230, 1);
INSERT INTO `x2_exam_question_relation` VALUES (870, 874, 231, 1);
INSERT INTO `x2_exam_question_relation` VALUES (871, 875, 231, 1);
INSERT INTO `x2_exam_question_relation` VALUES (872, 876, 231, 1);
INSERT INTO `x2_exam_question_relation` VALUES (873, 877, 232, 1);
INSERT INTO `x2_exam_question_relation` VALUES (874, 878, 232, 1);
INSERT INTO `x2_exam_question_relation` VALUES (875, 879, 232, 1);
INSERT INTO `x2_exam_question_relation` VALUES (876, 880, 233, 1);
INSERT INTO `x2_exam_question_relation` VALUES (877, 881, 233, 1);
INSERT INTO `x2_exam_question_relation` VALUES (878, 882, 233, 1);
INSERT INTO `x2_exam_question_relation` VALUES (879, 883, 234, 1);
INSERT INTO `x2_exam_question_relation` VALUES (880, 884, 234, 1);
INSERT INTO `x2_exam_question_relation` VALUES (881, 885, 234, 1);
INSERT INTO `x2_exam_question_relation` VALUES (882, 886, 235, 1);
INSERT INTO `x2_exam_question_relation` VALUES (883, 887, 235, 1);
INSERT INTO `x2_exam_question_relation` VALUES (884, 888, 235, 1);
INSERT INTO `x2_exam_question_relation` VALUES (885, 889, 236, 1);
INSERT INTO `x2_exam_question_relation` VALUES (886, 890, 236, 1);
INSERT INTO `x2_exam_question_relation` VALUES (887, 891, 236, 1);
INSERT INTO `x2_exam_question_relation` VALUES (888, 892, 237, 1);
INSERT INTO `x2_exam_question_relation` VALUES (889, 893, 237, 1);
INSERT INTO `x2_exam_question_relation` VALUES (890, 894, 237, 1);
INSERT INTO `x2_exam_question_relation` VALUES (891, 895, 238, 1);
INSERT INTO `x2_exam_question_relation` VALUES (892, 896, 238, 1);
INSERT INTO `x2_exam_question_relation` VALUES (893, 897, 238, 1);
INSERT INTO `x2_exam_question_relation` VALUES (894, 898, 239, 1);
INSERT INTO `x2_exam_question_relation` VALUES (895, 899, 239, 1);
INSERT INTO `x2_exam_question_relation` VALUES (896, 900, 239, 1);
INSERT INTO `x2_exam_question_relation` VALUES (897, 901, 240, 1);
INSERT INTO `x2_exam_question_relation` VALUES (898, 902, 240, 1);
INSERT INTO `x2_exam_question_relation` VALUES (899, 903, 240, 1);
INSERT INTO `x2_exam_question_relation` VALUES (900, 904, 241, 1);
INSERT INTO `x2_exam_question_relation` VALUES (901, 905, 241, 1);
INSERT INTO `x2_exam_question_relation` VALUES (902, 906, 241, 1);
INSERT INTO `x2_exam_question_relation` VALUES (903, 907, 242, 1);
INSERT INTO `x2_exam_question_relation` VALUES (904, 908, 242, 1);
INSERT INTO `x2_exam_question_relation` VALUES (905, 909, 242, 1);
INSERT INTO `x2_exam_question_relation` VALUES (906, 910, 243, 1);
INSERT INTO `x2_exam_question_relation` VALUES (907, 911, 243, 1);
INSERT INTO `x2_exam_question_relation` VALUES (908, 912, 243, 1);
INSERT INTO `x2_exam_question_relation` VALUES (909, 913, 244, 1);
INSERT INTO `x2_exam_question_relation` VALUES (910, 914, 244, 1);
INSERT INTO `x2_exam_question_relation` VALUES (911, 915, 244, 1);
INSERT INTO `x2_exam_question_relation` VALUES (912, 916, 245, 1);
INSERT INTO `x2_exam_question_relation` VALUES (913, 917, 245, 1);
INSERT INTO `x2_exam_question_relation` VALUES (914, 918, 245, 1);
INSERT INTO `x2_exam_question_relation` VALUES (915, 919, 246, 1);
INSERT INTO `x2_exam_question_relation` VALUES (916, 920, 246, 1);
INSERT INTO `x2_exam_question_relation` VALUES (917, 921, 246, 1);
INSERT INTO `x2_exam_question_relation` VALUES (918, 922, 247, 1);
INSERT INTO `x2_exam_question_relation` VALUES (919, 923, 247, 1);
INSERT INTO `x2_exam_question_relation` VALUES (920, 924, 247, 1);
INSERT INTO `x2_exam_question_relation` VALUES (921, 925, 248, 1);
INSERT INTO `x2_exam_question_relation` VALUES (922, 926, 248, 1);
INSERT INTO `x2_exam_question_relation` VALUES (923, 927, 248, 1);
INSERT INTO `x2_exam_question_relation` VALUES (924, 928, 249, 1);
INSERT INTO `x2_exam_question_relation` VALUES (925, 929, 249, 1);
INSERT INTO `x2_exam_question_relation` VALUES (926, 930, 249, 1);
INSERT INTO `x2_exam_question_relation` VALUES (927, 931, 250, 1);
INSERT INTO `x2_exam_question_relation` VALUES (928, 932, 250, 1);
INSERT INTO `x2_exam_question_relation` VALUES (929, 933, 250, 1);
INSERT INTO `x2_exam_question_relation` VALUES (930, 934, 251, 1);
INSERT INTO `x2_exam_question_relation` VALUES (931, 935, 251, 1);
INSERT INTO `x2_exam_question_relation` VALUES (932, 936, 251, 1);
INSERT INTO `x2_exam_question_relation` VALUES (933, 937, 252, 1);
INSERT INTO `x2_exam_question_relation` VALUES (934, 938, 252, 1);
INSERT INTO `x2_exam_question_relation` VALUES (935, 939, 252, 1);
INSERT INTO `x2_exam_question_relation` VALUES (936, 940, 253, 1);
INSERT INTO `x2_exam_question_relation` VALUES (937, 941, 253, 1);
INSERT INTO `x2_exam_question_relation` VALUES (938, 942, 253, 1);
INSERT INTO `x2_exam_question_relation` VALUES (939, 943, 254, 1);
INSERT INTO `x2_exam_question_relation` VALUES (940, 944, 254, 1);
INSERT INTO `x2_exam_question_relation` VALUES (941, 945, 254, 1);
INSERT INTO `x2_exam_question_relation` VALUES (942, 946, 255, 1);
INSERT INTO `x2_exam_question_relation` VALUES (943, 947, 255, 1);
INSERT INTO `x2_exam_question_relation` VALUES (944, 948, 255, 1);
INSERT INTO `x2_exam_question_relation` VALUES (945, 949, 256, 1);
INSERT INTO `x2_exam_question_relation` VALUES (946, 950, 256, 1);
INSERT INTO `x2_exam_question_relation` VALUES (947, 951, 256, 1);
INSERT INTO `x2_exam_question_relation` VALUES (948, 952, 257, 1);
INSERT INTO `x2_exam_question_relation` VALUES (949, 953, 257, 1);
INSERT INTO `x2_exam_question_relation` VALUES (950, 954, 257, 1);
INSERT INTO `x2_exam_question_relation` VALUES (951, 955, 258, 1);
INSERT INTO `x2_exam_question_relation` VALUES (952, 956, 258, 1);
INSERT INTO `x2_exam_question_relation` VALUES (953, 957, 258, 1);
INSERT INTO `x2_exam_question_relation` VALUES (954, 958, 259, 1);
INSERT INTO `x2_exam_question_relation` VALUES (955, 959, 259, 1);
INSERT INTO `x2_exam_question_relation` VALUES (956, 960, 259, 1);
INSERT INTO `x2_exam_question_relation` VALUES (957, 961, 260, 1);
INSERT INTO `x2_exam_question_relation` VALUES (958, 962, 260, 1);
INSERT INTO `x2_exam_question_relation` VALUES (959, 963, 260, 1);
INSERT INTO `x2_exam_question_relation` VALUES (960, 964, 261, 1);
INSERT INTO `x2_exam_question_relation` VALUES (961, 965, 261, 1);
INSERT INTO `x2_exam_question_relation` VALUES (962, 966, 261, 1);
INSERT INTO `x2_exam_question_relation` VALUES (963, 967, 91, 1);
INSERT INTO `x2_exam_question_relation` VALUES (964, 970, 102, 1);
INSERT INTO `x2_exam_question_relation` VALUES (965, 973, 109, 1);
INSERT INTO `x2_exam_question_relation` VALUES (966, 976, 122, 1);
INSERT INTO `x2_exam_question_relation` VALUES (967, 979, 131, 1);
INSERT INTO `x2_exam_question_relation` VALUES (968, 982, 140, 1);
INSERT INTO `x2_exam_question_relation` VALUES (969, 985, 149, 1);
INSERT INTO `x2_exam_question_relation` VALUES (970, 988, 159, 1);
INSERT INTO `x2_exam_question_relation` VALUES (971, 991, 171, 1);
INSERT INTO `x2_exam_question_relation` VALUES (972, 994, 180, 1);
INSERT INTO `x2_exam_question_relation` VALUES (973, 997, 189, 1);
INSERT INTO `x2_exam_question_relation` VALUES (974, 1000, 196, 1);
INSERT INTO `x2_exam_question_relation` VALUES (975, 1003, 207, 1);
INSERT INTO `x2_exam_question_relation` VALUES (976, 1006, 214, 1);
INSERT INTO `x2_exam_question_relation` VALUES (977, 1009, 220, 1);
INSERT INTO `x2_exam_question_relation` VALUES (978, 1012, 229, 1);
INSERT INTO `x2_exam_question_relation` VALUES (979, 1015, 236, 1);
INSERT INTO `x2_exam_question_relation` VALUES (980, 1018, 244, 1);
INSERT INTO `x2_exam_question_relation` VALUES (981, 1021, 249, 1);
INSERT INTO `x2_exam_question_relation` VALUES (982, 1024, 256, 1);
INSERT INTO `x2_exam_question_relation` VALUES (983, 1027, 90, 1);
INSERT INTO `x2_exam_question_relation` VALUES (984, 1028, 93, 1);
INSERT INTO `x2_exam_question_relation` VALUES (985, 1029, 94, 1);
INSERT INTO `x2_exam_question_relation` VALUES (986, 1030, 97, 1);
INSERT INTO `x2_exam_question_relation` VALUES (987, 1031, 99, 1);
INSERT INTO `x2_exam_question_relation` VALUES (988, 1032, 106, 1);
INSERT INTO `x2_exam_question_relation` VALUES (989, 1033, 111, 1);
INSERT INTO `x2_exam_question_relation` VALUES (990, 1034, 116, 1);
INSERT INTO `x2_exam_question_relation` VALUES (991, 1035, 119, 1);
INSERT INTO `x2_exam_question_relation` VALUES (992, 1036, 127, 1);
INSERT INTO `x2_exam_question_relation` VALUES (993, 1037, 136, 1);
INSERT INTO `x2_exam_question_relation` VALUES (994, 1038, 144, 1);
INSERT INTO `x2_exam_question_relation` VALUES (995, 1039, 150, 1);
INSERT INTO `x2_exam_question_relation` VALUES (996, 1040, 155, 1);
INSERT INTO `x2_exam_question_relation` VALUES (997, 1041, 161, 1);
INSERT INTO `x2_exam_question_relation` VALUES (998, 1042, 164, 1);
INSERT INTO `x2_exam_question_relation` VALUES (999, 1043, 169, 1);
INSERT INTO `x2_exam_question_relation` VALUES (1000, 1044, 175, 1);
INSERT INTO `x2_exam_question_relation` VALUES (1001, 1045, 182, 1);
INSERT INTO `x2_exam_question_relation` VALUES (1002, 1046, 188, 1);
INSERT INTO `x2_exam_question_relation` VALUES (1003, 1047, 194, 1);
INSERT INTO `x2_exam_question_relation` VALUES (1004, 1048, 202, 1);
INSERT INTO `x2_exam_question_relation` VALUES (1005, 1049, 213, 1);
INSERT INTO `x2_exam_question_relation` VALUES (1006, 1050, 218, 1);
INSERT INTO `x2_exam_question_relation` VALUES (1007, 1051, 225, 1);
INSERT INTO `x2_exam_question_relation` VALUES (1008, 1052, 233, 1);
INSERT INTO `x2_exam_question_relation` VALUES (1009, 1053, 237, 1);
INSERT INTO `x2_exam_question_relation` VALUES (1010, 1054, 243, 1);
INSERT INTO `x2_exam_question_relation` VALUES (1011, 1055, 253, 1);
INSERT INTO `x2_exam_question_relation` VALUES (1012, 1056, 260, 1);

-- ----------------------------
-- Table structure for x2_exam_question_type
-- ----------------------------
DROP TABLE IF EXISTS `x2_exam_question_type`;
CREATE TABLE `x2_exam_question_type`  (
  `questid` int NOT NULL AUTO_INCREMENT,
  `questype` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `questsort` int NOT NULL DEFAULT 0,
  `questchoice` int NOT NULL DEFAULT 0,
  PRIMARY KEY (`questid`) USING BTREE,
  INDEX `questchoice`(`questchoice` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 8 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_exam_question_type
-- ----------------------------
INSERT INTO `x2_exam_question_type` VALUES (1, '单选题', 0, 1);
INSERT INTO `x2_exam_question_type` VALUES (2, '多选题', 0, 2);
INSERT INTO `x2_exam_question_type` VALUES (3, '不定项题', 0, 3);
INSERT INTO `x2_exam_question_type` VALUES (4, '判断题', 0, 4);
INSERT INTO `x2_exam_question_type` VALUES (5, '定值填空', 0, 5);
INSERT INTO `x2_exam_question_type` VALUES (6, '填空题', 1, 101);
INSERT INTO `x2_exam_question_type` VALUES (7, '问答题', 1, 102);

-- ----------------------------
-- Table structure for x2_exam_review
-- ----------------------------
DROP TABLE IF EXISTS `x2_exam_review`;
CREATE TABLE `x2_exam_review`  (
  `reviewid` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `reviewuserid` int UNSIGNED NOT NULL DEFAULT 0,
  `reviewbasicid` int UNSIGNED NOT NULL DEFAULT 0,
  `reviewpointid` int UNSIGNED NOT NULL DEFAULT 0,
  `reviewquestionid` int UNSIGNED NOT NULL DEFAULT 0,
  `reviewstage` tinyint UNSIGNED NOT NULL DEFAULT 0,
  `reviewnexttime` int UNSIGNED NOT NULL DEFAULT 0,
  `reviewstreak` tinyint UNSIGNED NOT NULL DEFAULT 0,
  `reviewwrongcount` int UNSIGNED NOT NULL DEFAULT 0,
  `reviewlastresult` tinyint UNSIGNED NOT NULL DEFAULT 0,
  `reviewfirsttime` int UNSIGNED NOT NULL DEFAULT 0,
  `reviewlasttime` int UNSIGNED NOT NULL DEFAULT 0,
  `reviewcreatetime` int UNSIGNED NOT NULL DEFAULT 0,
  `reviewupdatetime` int UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`reviewid`) USING BTREE,
  UNIQUE INDEX `uniq_review_user_question`(`reviewuserid` ASC, `reviewbasicid` ASC, `reviewpointid` ASC, `reviewquestionid` ASC) USING BTREE,
  INDEX `idx_review_due`(`reviewuserid` ASC, `reviewbasicid` ASC, `reviewnexttime` ASC) USING BTREE,
  INDEX `idx_review_question`(`reviewquestionid` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 15 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci COMMENT = '强化训练复习排期' ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of x2_exam_review
-- ----------------------------
INSERT INTO `x2_exam_review` VALUES (13, 1, 1, 90, 452, 0, 1798289368, 0, 1, 0, 1798202968, 1798202968, 1798202968, 1798202968);
INSERT INTO `x2_exam_review` VALUES (14, 1, 1, 91, 454, 0, 1798377118, 0, 1, 0, 1798290718, 1798290718, 1798290718, 1798290718);

-- ----------------------------
-- Table structure for x2_exam_review_log
-- ----------------------------
DROP TABLE IF EXISTS `x2_exam_review_log`;
CREATE TABLE `x2_exam_review_log`  (
  `reviewlogid` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `reviewloguserid` int UNSIGNED NOT NULL DEFAULT 0,
  `reviewlogbasicid` int UNSIGNED NOT NULL DEFAULT 0,
  `reviewlogpointid` int UNSIGNED NOT NULL DEFAULT 0,
  `reviewlogquestionid` int UNSIGNED NOT NULL DEFAULT 0,
  `reviewlogresult` tinyint UNSIGNED NOT NULL DEFAULT 0,
  `reviewlogstagebefore` tinyint UNSIGNED NOT NULL DEFAULT 0,
  `reviewlogstageafter` tinyint UNSIGNED NOT NULL DEFAULT 0,
  `reviewlognexttime` int UNSIGNED NOT NULL DEFAULT 0,
  `reviewlogtime` int UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`reviewlogid`) USING BTREE,
  INDEX `idx_reviewlog_user_time`(`reviewloguserid` ASC, `reviewlogbasicid` ASC, `reviewlogtime` ASC) USING BTREE,
  INDEX `idx_reviewlog_question`(`reviewlogquestionid` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 18 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci COMMENT = '强化训练复习记录' ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of x2_exam_review_log
-- ----------------------------

-- ----------------------------
-- Table structure for x2_exam_section
-- ----------------------------
DROP TABLE IF EXISTS `x2_exam_section`;
CREATE TABLE `x2_exam_section`  (
  `sectionid` int NOT NULL AUTO_INCREMENT,
  `section` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `sectionsubjectid` int NOT NULL DEFAULT 0,
  `sectiondescribe` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `sectionsequence` int NOT NULL,
  PRIMARY KEY (`sectionid`) USING BTREE,
  INDEX `section`(`section` ASC) USING BTREE,
  INDEX `sectionsubjectid`(`sectionsubjectid` ASC) USING BTREE,
  INDEX `sectionsequence`(`sectionsequence` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 41 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_exam_section
-- ----------------------------
INSERT INTO `x2_exam_section` VALUES (21, '第1课 远古时期的人类活动', 4, '', 0);
INSERT INTO `x2_exam_section` VALUES (22, '第2课 原始农业与史前社会', 4, '', 0);
INSERT INTO `x2_exam_section` VALUES (23, '第3课 中华文明的起源', 4, '', 0);
INSERT INTO `x2_exam_section` VALUES (24, '第4课 夏商西周王朝的更替', 4, '', 0);
INSERT INTO `x2_exam_section` VALUES (25, '第5课 动荡变化中的春秋时期', 4, '', 0);
INSERT INTO `x2_exam_section` VALUES (26, '第6课 战国时期的社会变革', 4, '', 0);
INSERT INTO `x2_exam_section` VALUES (27, '第7课 百家争鸣', 4, '', 0);
INSERT INTO `x2_exam_section` VALUES (28, '第8课 夏商周时期的科技与文化', 4, '', 0);
INSERT INTO `x2_exam_section` VALUES (29, '第9课 秦统一中国', 4, '', 0);
INSERT INTO `x2_exam_section` VALUES (30, '第10课 秦末农民大起义', 4, '', 0);
INSERT INTO `x2_exam_section` VALUES (31, '第11课 西汉建立和“文景之治”', 4, '', 0);
INSERT INTO `x2_exam_section` VALUES (32, '第12课 大一统王朝的巩固', 4, '', 0);
INSERT INTO `x2_exam_section` VALUES (33, '第13课 东汉的兴衰', 4, '', 0);
INSERT INTO `x2_exam_section` VALUES (34, '第14课 丝绸之路的开通与经营西域', 4, '', 0);
INSERT INTO `x2_exam_section` VALUES (35, '第15课 秦汉时期的科技与文化', 4, '', 0);
INSERT INTO `x2_exam_section` VALUES (36, '第16课 三国鼎立', 4, '', 0);
INSERT INTO `x2_exam_section` VALUES (37, '第17课 西晋的短暂统一和北方各族的内迁', 4, '', 0);
INSERT INTO `x2_exam_section` VALUES (38, '第18课 东晋南朝政治和江南地区开发', 4, '', 0);
INSERT INTO `x2_exam_section` VALUES (39, '第19课 北朝政治和北方民族大交融', 4, '', 0);
INSERT INTO `x2_exam_section` VALUES (40, '第20课 三国两晋南北朝时期的科技与文化', 4, '', 0);

-- ----------------------------
-- Table structure for x2_exam_session
-- ----------------------------
DROP TABLE IF EXISTS `x2_exam_session`;
CREATE TABLE `x2_exam_session`  (
  `esid` int NOT NULL AUTO_INCREMENT,
  `espassport` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  `esbasicid` int NULL DEFAULT NULL,
  `esfadtime` int NULL DEFAULT NULL,
  PRIMARY KEY (`esid`) USING BTREE,
  UNIQUE INDEX `espassport`(`espassport` ASC) USING BTREE,
  INDEX `esbasicid`(`esbasicid` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 11 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_exam_session
-- ----------------------------
INSERT INTO `x2_exam_session` VALUES (10, '0025896gd42safx0001', 1, 0);

-- ----------------------------
-- Table structure for x2_exam_subject
-- ----------------------------
DROP TABLE IF EXISTS `x2_exam_subject`;
CREATE TABLE `x2_exam_subject`  (
  `subjectid` int NOT NULL AUTO_INCREMENT,
  `subject` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `subjectsetting` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  PRIMARY KEY (`subjectid`) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 5 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_exam_subject
-- ----------------------------
INSERT INTO `x2_exam_subject` VALUES (4, '七上历史', '[1,7]');

-- ----------------------------
-- Table structure for x2_member
-- ----------------------------
DROP TABLE IF EXISTS `x2_member`;
CREATE TABLE `x2_member`  (
  `mid` int NOT NULL AUTO_INCREMENT,
  `mname` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL COMMENT '姓名',
  `mphoto` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL COMMENT '照片',
  `mphotokey` char(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '证件照附件 key（private）',
  `mphone` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL COMMENT '手机号',
  `maddress` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL COMMENT '地址',
  `mpassport` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL COMMENT '身份证号',
  `mpassportimg` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL COMMENT '身份证照片A',
  `mpassportimgkey` char(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '身份证照片附件 key（private）',
  `msex` varchar(6) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL COMMENT '性别',
  `mbirthday` varchar(12) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL COMMENT '生日',
  `mpolitic` varchar(48) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL COMMENT '政治面貌',
  `medu` varchar(48) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL COMMENT '学历',
  `munit` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL COMMENT '单位全称',
  `mcompany` varchar(240) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL COMMENT '公司名称',
  `mjobtime` varchar(36) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL COMMENT '参加工作时间',
  `mjob` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL COMMENT '职务',
  `mjobtitle` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL COMMENT '职称或技能名称',
  `mteam` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL COMMENT '小队名称',
  `mtext` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL COMMENT '其他有关情况陈述',
  `mresume` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL COMMENT '工作经历',
  `mtime` int NULL DEFAULT NULL COMMENT '添加时间',
  PRIMARY KEY (`mid`) USING BTREE,
  UNIQUE INDEX `mpassport`(`mpassport` ASC) USING BTREE,
  INDEX `mname`(`mname` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 9 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_member
-- ----------------------------
INSERT INTO `x2_member` VALUES (1, '火眼', '', 'c0e2a67b329db473f07268d64696d93c', '18738317214', 'noaddress', '0025896gd42safx0001', '', '6347a2f6b2e42af8b36fbe0fe08bf0af', '男', '1990-05-07', '团员', '本科', 'noname', 'noname', '2007', '经理', '工程师', '技术部', '', '', 1784461334);
INSERT INTO `x2_member` VALUES (2, '火眼', '', '', '', '', '00000d69ad4e72d9e9801269', '', '', '男', '', '', '', '', '', '', '', '', '', '', '', 0);
INSERT INTO `x2_member` VALUES (3, '无名', '', '', '', '', '000ba06a730f38defa429b86', '', '', '男', '', '', '', '', '', '', '', '', '', '', '', 0);
INSERT INTO `x2_member` VALUES (7, '张三22222', '', '', '', '', '0045c699d234336630dd18e4', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 0);
INSERT INTO `x2_member` VALUES (8, '老虎', '', '', '', '', '0020024bd46bef7c597f8475', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 0);

-- ----------------------------
-- Table structure for x2_scriptcourse_library
-- ----------------------------
DROP TABLE IF EXISTS `x2_scriptcourse_library`;
CREATE TABLE `x2_scriptcourse_library`  (
  `sclid` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '脚本主键',
  `scltitle` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '脚本标题',
  `sclsubjectid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '关联科目ID，0为未指定',
  `sclsummary` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '脚本简介',
  `sclsourceformat` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT 'json' COMMENT '源格式：json/yaml',
  `sclsource` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL COMMENT '最近一次保存的脚本源文',
  `sclast` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL COMMENT '最近一次编译通过的 AST JSON',
  `sclschemaversion` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT 'course/v1' COMMENT '脚本结构版本',
  `sclversion` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '当前已发布版本，0为未发布',
  `sclstatus` tinyint UNSIGNED NOT NULL DEFAULT 0 COMMENT '0草稿 1已发布 9已删除',
  `sclscenecount` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '场景数量',
  `sclstepcount` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '步骤数量',
  `sclblockcount` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '内容块数量',
  `sclcreatorid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '创建人ID',
  `sclupdaterid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '最后更新人ID',
  `sclcreatetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '创建时间',
  `sclupdatetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '更新时间',
  `sclpublishtime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '最后发布时间',
  `scldeletetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '删除时间',
  PRIMARY KEY (`sclid`) USING BTREE,
  INDEX `idx_status_update`(`sclstatus` ASC, `sclupdatetime` ASC) USING BTREE,
  INDEX `idx_subject_status`(`sclsubjectid` ASC, `sclstatus` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 6 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = '脚本课程库' ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of x2_scriptcourse_library
-- ----------------------------
INSERT INTO `x2_scriptcourse_library` VALUES (1, '探针课程', 1, '由 cli 探针写入', 'yaml', 'schema: course/v1\nmeta:\n  title: 脚本课程示例：认识变量\n  summary: 用两个场景演示课程规范：概念讲解、检查理解和动手练习。\n  subjectid: 1\n  cover: /assets/course/variable-cover.png\n  tags:\n    - 示例\n    - 入门\n  locale: zh-CN\n  level: beginner\n  estimatedMinutes: 8\nscenes:\n  - id: scene-intro\n    title: 开场\n    summary: 先建立变量概念，再完成一道检查题。\n    steps:\n      - id: step-welcome\n        title: 欢迎\n        narration: |\n          欢迎学习变量。变量可以理解为一个有名字的盒子，用来保存数据。\n          先记住两个要素：名字和值。\n        blocks:\n          - id: blk-variable-intro\n            type: markdown\n            content: |\n              ## 什么是变量\n\n              变量可以理解为一个**有名字的盒子**，用来保存数据。\n          - type: callout\n            variant: info\n            title: 学习提示\n            content: 先记住“名字 + 值”这两个要素。\n        next: step-check\n      - id: step-check\n        title: 检查理解\n        narration: |\n          现在做一道检查题：下面哪一项最接近变量的含义？\n          选好后提交答案，再查看解析。\n        blocks:\n          - id: q-variable-meaning\n            type: quiz\n            question: 下面哪一项最接近变量的含义？\n            options:\n              - id: fixed-text\n                text: 一段固定文字\n              - id: named-storage\n                text: 一个有名字的存储位置\n              - id: image\n                text: 一张图片\n            answer: named-storage\n            explanation: 变量有名字，并且可以保存和读取数据。\n  - id: scene-practice\n    title: 练习\n    summary: 观察代码，说出变量名和变量值。\n    steps:\n      - id: step-practice\n        title: 动手写一写\n        narration: |\n          请观察下面这段代码。age 是变量名，十八是变量值。\n          运行代码后，程序会输出变量 age 的值。\n        blocks:\n          - type: code\n            language: python\n            content: |\n              age = 18\n              print(age)\n          - type: markdown\n            content: |\n              运行后，程序会输出变量 `age` 的值。\n', '{\"schema\":\"course/v1\",\"meta\":{\"title\":\"脚本课程示例：认识变量\",\"summary\":\"用两个场景演示课程规范：概念讲解、检查理解和动手练习。\",\"subjectid\":1,\"cover\":\"/assets/course/variable-cover.png\",\"tags\":[\"示例\",\"入门\"],\"locale\":\"zh-CN\",\"level\":\"beginner\",\"estimatedMinutes\":8},\"scenes\":[{\"id\":\"scene-intro\",\"no\":1,\"title\":\"开场\",\"summary\":\"先建立变量概念，再完成一道检查题。\",\"steps\":[{\"id\":\"step-welcome\",\"no\":1,\"title\":\"欢迎\",\"summary\":\"\",\"narration\":\"欢迎学习变量。变量可以理解为一个有名字的盒子，用来保存数据。\\n先记住两个要素：名字和值。\",\"blocks\":[{\"id\":\"blk-variable-intro\",\"type\":\"markdown\",\"content\":\"## 什么是变量\\n\\n变量可以理解为一个**有名字的盒子**，用来保存数据。\\n\",\"html\":\"<h2>什么是变量</h2>\\r\\n<p>变量可以理解为一个<strong>有名字的盒子</strong>，用来保存数据。</p>\"},{\"id\":\"s0-t0-b1\",\"type\":\"callout\",\"variant\":\"info\",\"title\":\"学习提示\",\"content\":\"先记住“名字 + 值”这两个要素。\",\"html\":\"<p>先记住“名字 + 值”这两个要素。</p>\"}],\"next\":\"step-check\"},{\"id\":\"step-check\",\"no\":2,\"title\":\"检查理解\",\"summary\":\"\",\"narration\":\"现在做一道检查题：下面哪一项最接近变量的含义？\\n选好后提交答案，再查看解析。\",\"blocks\":[{\"id\":\"q-variable-meaning\",\"type\":\"quiz\",\"question\":\"下面哪一项最接近变量的含义？\",\"options\":[\"一段固定文字\",\"一个有名字的存储位置\",\"一张图片\"],\"optionItems\":[{\"id\":\"fixed-text\",\"no\":1,\"text\":\"一段固定文字\",\"correct\":false},{\"id\":\"named-storage\",\"no\":2,\"text\":\"一个有名字的存储位置\",\"correct\":true},{\"id\":\"image\",\"no\":3,\"text\":\"一张图片\",\"correct\":false}],\"multiple\":false,\"answer\":1,\"answerId\":\"named-storage\",\"answerIds\":[],\"explanation\":\"变量有名字，并且可以保存和读取数据。\"}],\"next\":\"\"}]},{\"id\":\"scene-practice\",\"no\":2,\"title\":\"练习\",\"summary\":\"观察代码，说出变量名和变量值。\",\"steps\":[{\"id\":\"step-practice\",\"no\":1,\"title\":\"动手写一写\",\"summary\":\"\",\"narration\":\"请观察下面这段代码。age 是变量名，十八是变量值。\\n运行代码后，程序会输出变量 age 的值。\",\"blocks\":[{\"id\":\"s1-t0-b0\",\"type\":\"code\",\"language\":\"python\",\"content\":\"age = 18\\nprint(age)\\n\"},{\"id\":\"s1-t0-b1\",\"type\":\"markdown\",\"content\":\"运行后，程序会输出变量 `age` 的值。\\n\",\"html\":\"<p>运行后，程序会输出变量 <code>age</code> 的值。</p>\"}],\"next\":\"\"}]}],\"stats\":{\"sceneCount\":2,\"stepCount\":3,\"blockCount\":5,\"quizCount\":1},\"assets\":[]}', 'course/v1', 1, 1, 2, 3, 5, 1, 1, 1797484569, 1797484569, 1797484569, 0);
INSERT INTO `x2_scriptcourse_library` VALUES (2, '页面验收脚本', 0, '', 'json', '{\n  \"schema\": \"course/v1\",\n  \"meta\": {\n    \"title\": \"新建脚本课程\",\n    \"summary\": \"\"\n  },\n  \"scenes\": [\n    {\n      \"id\": \"scene-1\",\n      \"title\": \"开场\",\n      \"steps\": [\n        {\n          \"id\": \"step-1\",\n          \"title\": \"第一步\",\n          \"blocks\": [\n            {\n              \"type\": \"markdown\",\n              \"content\": \"在这里写课程内容。\"\n            }\n          ]\n        }\n      ]\n    }\n  ]\n}', '{\"schema\":\"course/v1\",\"meta\":{\"title\":\"新建脚本课程\",\"summary\":\"\",\"subjectid\":0,\"cover\":\"\",\"tags\":[],\"locale\":\"zh-CN\",\"level\":\"\",\"estimatedMinutes\":0},\"scenes\":[{\"id\":\"scene-1\",\"no\":1,\"title\":\"开场\",\"summary\":\"\",\"steps\":[{\"id\":\"step-1\",\"no\":1,\"title\":\"第一步\",\"summary\":\"\",\"narration\":\"\",\"blocks\":[{\"id\":\"s0-t0-b0\",\"type\":\"markdown\",\"content\":\"在这里写课程内容。\",\"html\":\"<p>在这里写课程内容。</p>\"}],\"next\":\"\"}]}],\"stats\":{\"sceneCount\":1,\"stepCount\":1,\"blockCount\":1,\"quizCount\":0},\"assets\":[]}', 'course/v1', 0, 9, 1, 1, 1, 1, 1, 1797484944, 1797485051, 0, 1797485051);
INSERT INTO `x2_scriptcourse_library` VALUES (5, '全块验收脚本', 0, '播放器 12 种内容块验收用例', 'yaml', 'schema: course/v1\nmeta:\n  title: 内容块完整示例\n  summary: 演示 v1 规范允许的全部十二种内容块类型。\n  cover: /assets/course/blocks-cover.png\n  tags:\n    - 示例\n    - 内容块\n  locale: zh-CN\n  level: intermediate\n  estimatedMinutes: 12\nscenes:\n  - id: scene-blocks\n    title: 内容块演示\n    steps:\n      - id: step-blocks\n        title: 十二种内容块\n        narration: |\n          这一节集中演示标题、图片、视频、音频、提示框、代码、分割线、表格、记忆卡片、填空和附件的组合方式。\n          实际课件中不需要把全部块堆在同一步骤里，应当按讲解节奏拆分。\n        blocks:\n          - id: blk-markdown\n            type: markdown\n            content: |\n              ## Markdown\n\n              这是普通正文，可以包含**强调**、列表和链接。\n\n              - 第一项\n              - 第二项\n          - id: blk-image\n            type: image\n            src: /assets/course/example-diagram.png\n            alt: 一张用于演示的变量关系示意图\n            caption: 图片说明会显示在图片下方\n          - id: blk-video\n            type: video\n            src: /assets/course/example-video.mp4\n            poster: /assets/course/example-video-poster.jpg\n            title: 视频演示\n          - id: blk-audio\n            type: audio\n            src: /assets/course/example-audio.mp3\n            title: 音频演示\n            transcript: |\n              这段音频用于演示 transcript 字段。播放器可以把这段文字用于无障碍阅读。\n          - id: blk-callout\n            type: callout\n            variant: warning\n            title: 注意事项\n            content: 提示框的 variant 只能是 info、warning、success、danger。\n          - id: blk-code\n            type: code\n            language: php\n            content: |\n              <?php\n              $age = 18;\n              echo $age;\n          - id: q-block-demo\n            type: quiz\n            question: 下面哪一项是 quiz 块的必填字段？\n            options:\n              - id: id-field\n                text: id\n              - id: question-field\n                text: question\n              - id: both\n                text: id 和 question 都是必填\n            answer: both\n            explanation: quiz 块必须有稳定 id，同时必须有 question、options 和 answer。\n          - id: blk-table\n            type: table\n            caption: 内容块用途速查\n            headers: [块类型, 主要用途]\n            rows:\n              - [table, 多列静态对照]\n              - [flashcard, 正反面记忆]\n              - [fill, 单词或短语填空]\n              - [attachment, 补充资料下载]\n          - id: blk-flashcard\n            type: flashcard\n            front: 哪一种块适合做正反面记忆？\n            back: flashcard，块 id 必填。\n            hint: 想一想翻卡片的动作。\n          - id: blk-fill\n            type: fill\n            question: 填空块的哪个字段保存可接受答案？\n            answers: [answers, 答案]\n            caseSensitive: false\n            explanation: fill 使用 answers 数组保存 1 到 6 个可接受答案。\n          - id: blk-attachment\n            type: attachment\n            src: https://www.php.net/manual/zh/language.variables.basics.php\n            title: PHP 变量基础\n            description: 附件块也可以指向外部参考资料或站内受控文件。\n          - id: blk-divider\n            type: divider\n', '{\"schema\":\"course/v1\",\"meta\":{\"title\":\"内容块完整示例\",\"summary\":\"演示 v1 规范允许的全部十二种内容块类型。\",\"subjectid\":0,\"cover\":\"/assets/course/blocks-cover.png\",\"tags\":[\"示例\",\"内容块\"],\"locale\":\"zh-CN\",\"level\":\"intermediate\",\"estimatedMinutes\":12},\"scenes\":[{\"id\":\"scene-blocks\",\"no\":1,\"title\":\"内容块演示\",\"summary\":\"\",\"steps\":[{\"id\":\"step-blocks\",\"no\":1,\"title\":\"十二种内容块\",\"summary\":\"\",\"narration\":\"这一节集中演示标题、图片、视频、音频、提示框、代码、分割线、表格、记忆卡片、填空和附件的组合方式。\\n实际课件中不需要把全部块堆在同一步骤里，应当按讲解节奏拆分。\",\"blocks\":[{\"id\":\"blk-markdown\",\"type\":\"markdown\",\"content\":\"## Markdown\\n\\n这是普通正文，可以包含**强调**、列表和链接。\\n\\n- 第一项\\n- 第二项\\n\",\"html\":\"<h2>Markdown</h2>\\r\\n<p>这是普通正文，可以包含<strong>强调</strong>、列表和链接。</p>\\r\\n<ul>\\r\\n<li>第一项</li>\\r\\n<li>第二项</li>\\r\\n</ul>\"},{\"id\":\"blk-image\",\"type\":\"image\",\"src\":\"/assets/course/example-diagram.png\",\"alt\":\"一张用于演示的变量关系示意图\",\"caption\":\"图片说明会显示在图片下方\"},{\"id\":\"blk-video\",\"type\":\"video\",\"src\":\"/assets/course/example-video.mp4\",\"poster\":\"/assets/course/example-video-poster.jpg\",\"title\":\"视频演示\"},{\"id\":\"blk-audio\",\"type\":\"audio\",\"src\":\"/assets/course/example-audio.mp3\",\"title\":\"音频演示\",\"transcript\":\"这段音频用于演示 transcript 字段。播放器可以把这段文字用于无障碍阅读。\"},{\"id\":\"blk-callout\",\"type\":\"callout\",\"variant\":\"warning\",\"title\":\"注意事项\",\"content\":\"提示框的 variant 只能是 info、warning、success、danger。\",\"html\":\"<p>提示框的 variant 只能是 info、warning、success、danger。</p>\"},{\"id\":\"blk-code\",\"type\":\"code\",\"language\":\"php\",\"content\":\"<?php\\n$age = 18;\\necho $age;\\n\"},{\"id\":\"q-block-demo\",\"type\":\"quiz\",\"question\":\"下面哪一项是 quiz 块的必填字段？\",\"options\":[\"id\",\"question\",\"id 和 question 都是必填\"],\"optionItems\":[{\"id\":\"id-field\",\"no\":1,\"text\":\"id\",\"correct\":false},{\"id\":\"question-field\",\"no\":2,\"text\":\"question\",\"correct\":false},{\"id\":\"both\",\"no\":3,\"text\":\"id 和 question 都是必填\",\"correct\":true}],\"multiple\":false,\"answer\":2,\"answerId\":\"both\",\"answerIds\":[],\"explanation\":\"quiz 块必须有稳定 id，同时必须有 question、options 和 answer。\"},{\"id\":\"blk-table\",\"type\":\"table\",\"headers\":[\"块类型\",\"主要用途\"],\"rows\":[[\"table\",\"多列静态对照\"],[\"flashcard\",\"正反面记忆\"],[\"fill\",\"单词或短语填空\"],[\"attachment\",\"补充资料下载\"]],\"caption\":\"内容块用途速查\"},{\"id\":\"blk-flashcard\",\"type\":\"flashcard\",\"front\":\"哪一种块适合做正反面记忆？\",\"back\":\"flashcard，块 id 必填。\",\"hint\":\"想一想翻卡片的动作。\"},{\"id\":\"blk-fill\",\"type\":\"fill\",\"question\":\"填空块的哪个字段保存可接受答案？\",\"answers\":[\"answers\",\"答案\"],\"caseSensitive\":false,\"placeholder\":\"\",\"explanation\":\"fill 使用 answers 数组保存 1 到 6 个可接受答案。\"},{\"id\":\"blk-attachment\",\"type\":\"attachment\",\"src\":\"https://www.php.net/manual/zh/language.variables.basics.php\",\"title\":\"PHP 变量基础\",\"description\":\"附件块也可以指向外部参考资料或站内受控文件。\"},{\"id\":\"blk-divider\",\"type\":\"divider\"}],\"next\":\"\"}]}],\"stats\":{\"sceneCount\":1,\"stepCount\":1,\"blockCount\":12,\"quizCount\":1},\"assets\":[{\"type\":\"image\",\"src\":\"/assets/course/example-diagram.png\"},{\"type\":\"video\",\"src\":\"/assets/course/example-video.mp4\"},{\"type\":\"image\",\"src\":\"/assets/course/example-video-poster.jpg\"},{\"type\":\"audio\",\"src\":\"/assets/course/example-audio.mp3\"},{\"type\":\"attachment\",\"src\":\"https://www.php.net/manual/zh/language.variables.basics.php\"}]}', 'course/v1', 1, 1, 1, 1, 12, 1, 1, 1797485700, 1797485700, 1797485700, 0);

-- ----------------------------
-- Table structure for x2_scriptcourse_progress
-- ----------------------------
DROP TABLE IF EXISTS `x2_scriptcourse_progress`;
CREATE TABLE `x2_scriptcourse_progress`  (
  `scpid` bigint UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '进度主键',
  `scppassport` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '学员账号',
  `scpcontext` varchar(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT 'course' COMMENT '学习上下文：course/coach',
  `scpcourseid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '课时ID',
  `scpstageid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '辅导阶段ID，课程模块为0',
  `scpscriptid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '脚本ID',
  `scpversion` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '脚本版本',
  `scpstepid` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '当前步骤ID',
  `scpstepindex` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '当前步骤下标，0起',
  `scpmaxstepindex` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '最远到达步骤下标，0起',
  `scpstepcount` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '步骤总数',
  `scppercent` tinyint UNSIGNED NOT NULL DEFAULT 0 COMMENT '最远进度百分比',
  `scpstatus` tinyint UNSIGNED NOT NULL DEFAULT 0 COMMENT '0学习中 1已到达末步',
  `scpcreatedat` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '创建时间',
  `scpupdatedat` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '更新时间',
  PRIMARY KEY (`scpid`) USING BTREE,
  UNIQUE INDEX `uk_user_scope`(`scppassport` ASC, `scpcontext` ASC, `scpcourseid` ASC, `scpstageid` ASC, `scpscriptid` ASC) USING BTREE,
  INDEX `idx_course_scope`(`scpcontext` ASC, `scpcourseid` ASC, `scpstageid` ASC, `scpupdatedat` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 3 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = '脚本课程学员步骤进度' ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of x2_scriptcourse_progress
-- ----------------------------
INSERT INTO `x2_scriptcourse_progress` VALUES (1, '0025896gd42safx0001', 'course', 6, 0, 1, 1, 'step-practice', 2, 2, 3, 100, 1, 1797771677, 1797771700);
INSERT INTO `x2_scriptcourse_progress` VALUES (2, '0025896gd42safx0001', 'course', 7, 0, 5, 1, 'step-blocks', 0, 0, 1, 100, 0, 1797771751, 1797771751);

-- ----------------------------
-- Table structure for x2_scriptcourse_tts
-- ----------------------------
DROP TABLE IF EXISTS `x2_scriptcourse_tts`;
CREATE TABLE `x2_scriptcourse_tts`  (
  `stlid` bigint UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '记录主键',
  `stlpassport` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '请求账号',
  `stlcontext` varchar(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '学习上下文：course/coach/master',
  `stlscriptid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '脚本ID',
  `stlstepid` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '步骤ID',
  `stlprovider` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT 'aliyun' COMMENT '服务商标识',
  `stlmodel` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT 'TTS模型',
  `stlvoice` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '音色',
  `stlchars` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '本次实际合成字符数，缓存命中为0',
  `stlcached` tinyint UNSIGNED NOT NULL DEFAULT 0 COMMENT '是否命中缓存：0否 1是',
  `stlcreatedat` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '创建时间',
  PRIMARY KEY (`stlid`) USING BTREE,
  INDEX `idx_user_time`(`stlpassport` ASC, `stlcreatedat` ASC) USING BTREE,
  INDEX `idx_time`(`stlcreatedat` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 8 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = '脚本课程云TTS用量记录' ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of x2_scriptcourse_tts
-- ----------------------------
INSERT INTO `x2_scriptcourse_tts` VALUES (1, '0025896gd42safx0001', 'master', 1, 'step-welcome', 'aliyun', 'qwen3-tts-flash', 'Cherry', 81, 0, 1797769786);
INSERT INTO `x2_scriptcourse_tts` VALUES (2, '0025896gd42safx0001', 'master', 1, 'step-check', 'aliyun', 'qwen3-tts-flash', 'Cherry', 70, 0, 1797769802);
INSERT INTO `x2_scriptcourse_tts` VALUES (3, '0025896gd42safx0001', 'master', 1, 'step-practice', 'aliyun', 'qwen3-tts-flash', 'Cherry', 80, 0, 1797769823);
INSERT INTO `x2_scriptcourse_tts` VALUES (4, '0025896gd42safx0001', 'master', 5, 'step-blocks', 'aliyun', 'qwen3-tts-flash', 'Cherry', 146, 0, 1797769861);
INSERT INTO `x2_scriptcourse_tts` VALUES (5, '0025896gd42safx0001', 'master', 1, 'step-welcome', 'aliyun', 'qwen3-tts-flash', 'Cherry', 0, 1, 1797769890);
INSERT INTO `x2_scriptcourse_tts` VALUES (6, '0025896gd42safx0001', 'master', 1, 'step-welcome', 'aliyun', 'qwen3-tts-flash', 'Cherry', 0, 1, 1797770118);
INSERT INTO `x2_scriptcourse_tts` VALUES (7, '0025896gd42safx0001', 'master', 1, 'step-welcome', 'aliyun', 'qwen3-tts-flash', 'Cherry', 0, 1, 1797770310);

-- ----------------------------
-- Table structure for x2_scriptcourse_version
-- ----------------------------
DROP TABLE IF EXISTS `x2_scriptcourse_version`;
CREATE TABLE `x2_scriptcourse_version`  (
  `scvid` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '版本主键',
  `scvscriptid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '脚本ID',
  `scvversion` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '版本号',
  `scvsourceformat` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT 'json' COMMENT '源格式：json/yaml',
  `scvsource` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL COMMENT '发布时的脚本源文',
  `scvast` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL COMMENT '发布时的 AST JSON',
  `scvmanifest` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL COMMENT '编译摘要 JSON',
  `scvchecksum` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '源文 SHA-256',
  `scvoperatorid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '发布人ID',
  `scvcreatetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '发布时间',
  PRIMARY KEY (`scvid`) USING BTREE,
  UNIQUE INDEX `uk_script_version`(`scvscriptid` ASC, `scvversion` ASC) USING BTREE,
  INDEX `idx_script_time`(`scvscriptid` ASC, `scvcreatetime` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 3 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = '脚本课程发布快照' ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of x2_scriptcourse_version
-- ----------------------------
INSERT INTO `x2_scriptcourse_version` VALUES (1, 1, 1, 'yaml', 'schema: course/v1\nmeta:\n  title: 脚本课程示例：认识变量\n  summary: 用两个场景演示课程规范：概念讲解、检查理解和动手练习。\n  subjectid: 1\n  cover: /assets/course/variable-cover.png\n  tags:\n    - 示例\n    - 入门\n  locale: zh-CN\n  level: beginner\n  estimatedMinutes: 8\nscenes:\n  - id: scene-intro\n    title: 开场\n    summary: 先建立变量概念，再完成一道检查题。\n    steps:\n      - id: step-welcome\n        title: 欢迎\n        narration: |\n          欢迎学习变量。变量可以理解为一个有名字的盒子，用来保存数据。\n          先记住两个要素：名字和值。\n        blocks:\n          - id: blk-variable-intro\n            type: markdown\n            content: |\n              ## 什么是变量\n\n              变量可以理解为一个**有名字的盒子**，用来保存数据。\n          - type: callout\n            variant: info\n            title: 学习提示\n            content: 先记住“名字 + 值”这两个要素。\n        next: step-check\n      - id: step-check\n        title: 检查理解\n        narration: |\n          现在做一道检查题：下面哪一项最接近变量的含义？\n          选好后提交答案，再查看解析。\n        blocks:\n          - id: q-variable-meaning\n            type: quiz\n            question: 下面哪一项最接近变量的含义？\n            options:\n              - id: fixed-text\n                text: 一段固定文字\n              - id: named-storage\n                text: 一个有名字的存储位置\n              - id: image\n                text: 一张图片\n            answer: named-storage\n            explanation: 变量有名字，并且可以保存和读取数据。\n  - id: scene-practice\n    title: 练习\n    summary: 观察代码，说出变量名和变量值。\n    steps:\n      - id: step-practice\n        title: 动手写一写\n        narration: |\n          请观察下面这段代码。age 是变量名，十八是变量值。\n          运行代码后，程序会输出变量 age 的值。\n        blocks:\n          - type: code\n            language: python\n            content: |\n              age = 18\n              print(age)\n          - type: markdown\n            content: |\n              运行后，程序会输出变量 `age` 的值。\n', '{\"schema\":\"course/v1\",\"meta\":{\"title\":\"脚本课程示例：认识变量\",\"summary\":\"用两个场景演示课程规范：概念讲解、检查理解和动手练习。\",\"subjectid\":1,\"cover\":\"/assets/course/variable-cover.png\",\"tags\":[\"示例\",\"入门\"],\"locale\":\"zh-CN\",\"level\":\"beginner\",\"estimatedMinutes\":8},\"scenes\":[{\"id\":\"scene-intro\",\"no\":1,\"title\":\"开场\",\"summary\":\"先建立变量概念，再完成一道检查题。\",\"steps\":[{\"id\":\"step-welcome\",\"no\":1,\"title\":\"欢迎\",\"summary\":\"\",\"narration\":\"欢迎学习变量。变量可以理解为一个有名字的盒子，用来保存数据。\\n先记住两个要素：名字和值。\",\"blocks\":[{\"id\":\"blk-variable-intro\",\"type\":\"markdown\",\"content\":\"## 什么是变量\\n\\n变量可以理解为一个**有名字的盒子**，用来保存数据。\\n\",\"html\":\"<h2>什么是变量</h2>\\r\\n<p>变量可以理解为一个<strong>有名字的盒子</strong>，用来保存数据。</p>\"},{\"id\":\"s0-t0-b1\",\"type\":\"callout\",\"variant\":\"info\",\"title\":\"学习提示\",\"content\":\"先记住“名字 + 值”这两个要素。\",\"html\":\"<p>先记住“名字 + 值”这两个要素。</p>\"}],\"next\":\"step-check\"},{\"id\":\"step-check\",\"no\":2,\"title\":\"检查理解\",\"summary\":\"\",\"narration\":\"现在做一道检查题：下面哪一项最接近变量的含义？\\n选好后提交答案，再查看解析。\",\"blocks\":[{\"id\":\"q-variable-meaning\",\"type\":\"quiz\",\"question\":\"下面哪一项最接近变量的含义？\",\"options\":[\"一段固定文字\",\"一个有名字的存储位置\",\"一张图片\"],\"optionItems\":[{\"id\":\"fixed-text\",\"no\":1,\"text\":\"一段固定文字\",\"correct\":false},{\"id\":\"named-storage\",\"no\":2,\"text\":\"一个有名字的存储位置\",\"correct\":true},{\"id\":\"image\",\"no\":3,\"text\":\"一张图片\",\"correct\":false}],\"multiple\":false,\"answer\":1,\"answerId\":\"named-storage\",\"answerIds\":[],\"explanation\":\"变量有名字，并且可以保存和读取数据。\"}],\"next\":\"\"}]},{\"id\":\"scene-practice\",\"no\":2,\"title\":\"练习\",\"summary\":\"观察代码，说出变量名和变量值。\",\"steps\":[{\"id\":\"step-practice\",\"no\":1,\"title\":\"动手写一写\",\"summary\":\"\",\"narration\":\"请观察下面这段代码。age 是变量名，十八是变量值。\\n运行代码后，程序会输出变量 age 的值。\",\"blocks\":[{\"id\":\"s1-t0-b0\",\"type\":\"code\",\"language\":\"python\",\"content\":\"age = 18\\nprint(age)\\n\"},{\"id\":\"s1-t0-b1\",\"type\":\"markdown\",\"content\":\"运行后，程序会输出变量 `age` 的值。\\n\",\"html\":\"<p>运行后，程序会输出变量 <code>age</code> 的值。</p>\"}],\"next\":\"\"}]}],\"stats\":{\"sceneCount\":2,\"stepCount\":3,\"blockCount\":5,\"quizCount\":1},\"assets\":[]}', '{\"schema\":\"course/v1\",\"stats\":{\"sceneCount\":2,\"stepCount\":3,\"blockCount\":5,\"quizCount\":1},\"assetCount\":0}', '7b96acda76cbe29bb2b9729d124795203f45ce430eabfdddc00fae3005ee30d2', 1, 1797484569);
INSERT INTO `x2_scriptcourse_version` VALUES (2, 5, 1, 'yaml', 'schema: course/v1\nmeta:\n  title: 内容块完整示例\n  summary: 演示 v1 规范允许的全部十二种内容块类型。\n  cover: /assets/course/blocks-cover.png\n  tags:\n    - 示例\n    - 内容块\n  locale: zh-CN\n  level: intermediate\n  estimatedMinutes: 12\nscenes:\n  - id: scene-blocks\n    title: 内容块演示\n    steps:\n      - id: step-blocks\n        title: 十二种内容块\n        narration: |\n          这一节集中演示标题、图片、视频、音频、提示框、代码、分割线、表格、记忆卡片、填空和附件的组合方式。\n          实际课件中不需要把全部块堆在同一步骤里，应当按讲解节奏拆分。\n        blocks:\n          - id: blk-markdown\n            type: markdown\n            content: |\n              ## Markdown\n\n              这是普通正文，可以包含**强调**、列表和链接。\n\n              - 第一项\n              - 第二项\n          - id: blk-image\n            type: image\n            src: /assets/course/example-diagram.png\n            alt: 一张用于演示的变量关系示意图\n            caption: 图片说明会显示在图片下方\n          - id: blk-video\n            type: video\n            src: /assets/course/example-video.mp4\n            poster: /assets/course/example-video-poster.jpg\n            title: 视频演示\n          - id: blk-audio\n            type: audio\n            src: /assets/course/example-audio.mp3\n            title: 音频演示\n            transcript: |\n              这段音频用于演示 transcript 字段。播放器可以把这段文字用于无障碍阅读。\n          - id: blk-callout\n            type: callout\n            variant: warning\n            title: 注意事项\n            content: 提示框的 variant 只能是 info、warning、success、danger。\n          - id: blk-code\n            type: code\n            language: php\n            content: |\n              <?php\n              $age = 18;\n              echo $age;\n          - id: q-block-demo\n            type: quiz\n            question: 下面哪一项是 quiz 块的必填字段？\n            options:\n              - id: id-field\n                text: id\n              - id: question-field\n                text: question\n              - id: both\n                text: id 和 question 都是必填\n            answer: both\n            explanation: quiz 块必须有稳定 id，同时必须有 question、options 和 answer。\n          - id: blk-table\n            type: table\n            caption: 内容块用途速查\n            headers: [块类型, 主要用途]\n            rows:\n              - [table, 多列静态对照]\n              - [flashcard, 正反面记忆]\n              - [fill, 单词或短语填空]\n              - [attachment, 补充资料下载]\n          - id: blk-flashcard\n            type: flashcard\n            front: 哪一种块适合做正反面记忆？\n            back: flashcard，块 id 必填。\n            hint: 想一想翻卡片的动作。\n          - id: blk-fill\n            type: fill\n            question: 填空块的哪个字段保存可接受答案？\n            answers: [answers, 答案]\n            caseSensitive: false\n            explanation: fill 使用 answers 数组保存 1 到 6 个可接受答案。\n          - id: blk-attachment\n            type: attachment\n            src: https://www.php.net/manual/zh/language.variables.basics.php\n            title: PHP 变量基础\n            description: 附件块也可以指向外部参考资料或站内受控文件。\n          - id: blk-divider\n            type: divider\n', '{\"schema\":\"course/v1\",\"meta\":{\"title\":\"内容块完整示例\",\"summary\":\"演示 v1 规范允许的全部十二种内容块类型。\",\"subjectid\":0,\"cover\":\"/assets/course/blocks-cover.png\",\"tags\":[\"示例\",\"内容块\"],\"locale\":\"zh-CN\",\"level\":\"intermediate\",\"estimatedMinutes\":12},\"scenes\":[{\"id\":\"scene-blocks\",\"no\":1,\"title\":\"内容块演示\",\"summary\":\"\",\"steps\":[{\"id\":\"step-blocks\",\"no\":1,\"title\":\"十二种内容块\",\"summary\":\"\",\"narration\":\"这一节集中演示标题、图片、视频、音频、提示框、代码、分割线、表格、记忆卡片、填空和附件的组合方式。\\n实际课件中不需要把全部块堆在同一步骤里，应当按讲解节奏拆分。\",\"blocks\":[{\"id\":\"blk-markdown\",\"type\":\"markdown\",\"content\":\"## Markdown\\n\\n这是普通正文，可以包含**强调**、列表和链接。\\n\\n- 第一项\\n- 第二项\\n\",\"html\":\"<h2>Markdown</h2>\\r\\n<p>这是普通正文，可以包含<strong>强调</strong>、列表和链接。</p>\\r\\n<ul>\\r\\n<li>第一项</li>\\r\\n<li>第二项</li>\\r\\n</ul>\"},{\"id\":\"blk-image\",\"type\":\"image\",\"src\":\"/assets/course/example-diagram.png\",\"alt\":\"一张用于演示的变量关系示意图\",\"caption\":\"图片说明会显示在图片下方\"},{\"id\":\"blk-video\",\"type\":\"video\",\"src\":\"/assets/course/example-video.mp4\",\"poster\":\"/assets/course/example-video-poster.jpg\",\"title\":\"视频演示\"},{\"id\":\"blk-audio\",\"type\":\"audio\",\"src\":\"/assets/course/example-audio.mp3\",\"title\":\"音频演示\",\"transcript\":\"这段音频用于演示 transcript 字段。播放器可以把这段文字用于无障碍阅读。\"},{\"id\":\"blk-callout\",\"type\":\"callout\",\"variant\":\"warning\",\"title\":\"注意事项\",\"content\":\"提示框的 variant 只能是 info、warning、success、danger。\",\"html\":\"<p>提示框的 variant 只能是 info、warning、success、danger。</p>\"},{\"id\":\"blk-code\",\"type\":\"code\",\"language\":\"php\",\"content\":\"<?php\\n$age = 18;\\necho $age;\\n\"},{\"id\":\"q-block-demo\",\"type\":\"quiz\",\"question\":\"下面哪一项是 quiz 块的必填字段？\",\"options\":[\"id\",\"question\",\"id 和 question 都是必填\"],\"optionItems\":[{\"id\":\"id-field\",\"no\":1,\"text\":\"id\",\"correct\":false},{\"id\":\"question-field\",\"no\":2,\"text\":\"question\",\"correct\":false},{\"id\":\"both\",\"no\":3,\"text\":\"id 和 question 都是必填\",\"correct\":true}],\"multiple\":false,\"answer\":2,\"answerId\":\"both\",\"answerIds\":[],\"explanation\":\"quiz 块必须有稳定 id，同时必须有 question、options 和 answer。\"},{\"id\":\"blk-table\",\"type\":\"table\",\"headers\":[\"块类型\",\"主要用途\"],\"rows\":[[\"table\",\"多列静态对照\"],[\"flashcard\",\"正反面记忆\"],[\"fill\",\"单词或短语填空\"],[\"attachment\",\"补充资料下载\"]],\"caption\":\"内容块用途速查\"},{\"id\":\"blk-flashcard\",\"type\":\"flashcard\",\"front\":\"哪一种块适合做正反面记忆？\",\"back\":\"flashcard，块 id 必填。\",\"hint\":\"想一想翻卡片的动作。\"},{\"id\":\"blk-fill\",\"type\":\"fill\",\"question\":\"填空块的哪个字段保存可接受答案？\",\"answers\":[\"answers\",\"答案\"],\"caseSensitive\":false,\"placeholder\":\"\",\"explanation\":\"fill 使用 answers 数组保存 1 到 6 个可接受答案。\"},{\"id\":\"blk-attachment\",\"type\":\"attachment\",\"src\":\"https://www.php.net/manual/zh/language.variables.basics.php\",\"title\":\"PHP 变量基础\",\"description\":\"附件块也可以指向外部参考资料或站内受控文件。\"},{\"id\":\"blk-divider\",\"type\":\"divider\"}],\"next\":\"\"}]}],\"stats\":{\"sceneCount\":1,\"stepCount\":1,\"blockCount\":12,\"quizCount\":1},\"assets\":[{\"type\":\"image\",\"src\":\"/assets/course/example-diagram.png\"},{\"type\":\"video\",\"src\":\"/assets/course/example-video.mp4\"},{\"type\":\"image\",\"src\":\"/assets/course/example-video-poster.jpg\"},{\"type\":\"audio\",\"src\":\"/assets/course/example-audio.mp3\"},{\"type\":\"attachment\",\"src\":\"https://www.php.net/manual/zh/language.variables.basics.php\"}]}', '{\"schema\":\"course/v1\",\"stats\":{\"sceneCount\":1,\"stepCount\":1,\"blockCount\":12,\"quizCount\":1},\"assetCount\":5}', 'ceac9df449f70ac9115da425935694c0016c7f857f583200c76f04dcd457a99e', 1, 1797485700);

-- ----------------------------
-- Table structure for x2_system_app
-- ----------------------------
DROP TABLE IF EXISTS `x2_system_app`;
CREATE TABLE `x2_system_app`  (
  `appid` int NOT NULL AUTO_INCREMENT,
  `appcode` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `appname` varchar(48) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `appthumb` varchar(240) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `appstatus` int NOT NULL DEFAULT 0,
  `appsetting` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  PRIMARY KEY (`appid`) USING BTREE,
  INDEX `appstatus`(`appstatus` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 8 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_system_app
-- ----------------------------
INSERT INTO `x2_system_app` VALUES (1, 'user', '用户', '', 1, '{\"closeregist\":false,\"loginmodel\":0,\"userverify\":0,\"emailverify\":0,\"emailaccount\":\"\",\"emailpassword\":\"\"}');
INSERT INTO `x2_system_app` VALUES (2, 'exam', '考试', '', 1, '{\"watermark\":1,\"fontsize\":\"18\",\"color\":\"#9c9c9c\",\"rotate\":\"15\"}');
INSERT INTO `x2_system_app` VALUES (3, 'demo', '示例插件', '', 1, '{}');
INSERT INTO `x2_system_app` VALUES (4, 'scriptcourse', '脚本课程库', '', 1, '{}');
INSERT INTO `x2_system_app` VALUES (5, 'discuss', '课后练习讨论', '', 1, '{}');
INSERT INTO `x2_system_app` VALUES (7, 'coach', '辅导项目', '', 1, '{}');

-- ----------------------------
-- Table structure for x2_system_cache
-- ----------------------------
DROP TABLE IF EXISTS `x2_system_cache`;
CREATE TABLE `x2_system_cache`  (
  `cachekey` varchar(191) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `cachegroup` varchar(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'default',
  `cachevalue` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `cacheexpiretime` int UNSIGNED NOT NULL DEFAULT 0,
  `cachecreatetime` int UNSIGNED NOT NULL DEFAULT 0,
  `cacheupdatetime` int UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`cachekey`) USING BTREE,
  INDEX `idx_group_expire`(`cachegroup` ASC, `cacheexpiretime` ASC) USING BTREE,
  INDEX `idx_expiretime`(`cacheexpiretime` ASC) USING BTREE
) ENGINE = InnoDB CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of x2_system_cache
-- ----------------------------
INSERT INTO `x2_system_cache` VALUES ('plugin.module.discovery.v3', 'plugin', '{\"v\":1,\"createdAt\":1798690067,\"data\":{\"fingerprint\":\"ecb1bfb4852056bdf4e41b40b96069f4bac690cc\",\"modules\":[{\"key\":\"core\",\"name\":\"核心框架\",\"type\":\"system\",\"enabled\":true,\"vendor\":\"phpems\",\"priority\":0,\"requires\":[],\"hookRegistrar\":null,\"version\":\"12.0.0\",\"dir\":\"Core\",\"adminEntry\":\"core/master\",\"schemaTables\":[]},{\"key\":\"audit\",\"name\":\"安全审计\",\"type\":\"system\",\"enabled\":true,\"vendor\":\"phpems\",\"priority\":5,\"requires\":[],\"hookRegistrar\":\"PHPEMS\\\\App\\\\Audit\\\\Service\\\\AuditHooks\",\"version\":\"1.0.0\",\"dir\":\"Audit\",\"adminEntry\":\"audit/master/log\",\"schemaTables\":[\"audit_log\",\"audit_chain\"]},{\"key\":\"user\",\"name\":\"用户与权限\",\"type\":\"system\",\"enabled\":true,\"vendor\":\"phpems\",\"priority\":10,\"requires\":[\"core\"],\"hookRegistrar\":null,\"version\":\"12.0.0\",\"dir\":\"User\",\"adminEntry\":\"user/master\",\"schemaTables\":[]},{\"key\":\"attach\",\"name\":\"附件\",\"type\":\"system\",\"enabled\":true,\"vendor\":\"phpems\",\"priority\":15,\"requires\":[\"core\"],\"hookRegistrar\":null,\"version\":\"12.0.0\",\"dir\":\"Attach\",\"adminEntry\":\"attach/master\",\"schemaTables\":[]},{\"key\":\"course\",\"name\":\"课程\",\"type\":\"system\",\"enabled\":true,\"vendor\":\"phpems\",\"priority\":20,\"requires\":[\"core\"],\"hookRegistrar\":null,\"version\":\"12.0.0\",\"dir\":\"Course\",\"adminEntry\":\"course/master\",\"schemaTables\":[]},{\"key\":\"exam\",\"name\":\"考试\",\"type\":\"system\",\"enabled\":true,\"vendor\":\"phpems\",\"priority\":30,\"requires\":[\"core\",\"user\",\"course\"],\"hookRegistrar\":null,\"version\":\"12.0.0\",\"dir\":\"Exam\",\"adminEntry\":\"exam/master\",\"schemaTables\":[]},{\"key\":\"content\",\"name\":\"内容管理\",\"type\":\"system\",\"enabled\":true,\"vendor\":\"phpems\",\"priority\":40,\"requires\":[\"core\"],\"hookRegistrar\":null,\"version\":\"12.0.0\",\"dir\":\"Content\",\"adminEntry\":\"content/master\",\"schemaTables\":[]},{\"key\":\"cert\",\"name\":\"证书\",\"type\":\"system\",\"enabled\":true,\"vendor\":\"phpems\",\"priority\":50,\"requires\":[\"core\",\"user\",\"course\"],\"hookRegistrar\":null,\"version\":\"12.0.0\",\"dir\":\"Cert\",\"adminEntry\":\"cert/master\",\"schemaTables\":[]},{\"key\":\"member\",\"name\":\"档案\",\"type\":\"system\",\"enabled\":true,\"vendor\":\"phpems\",\"priority\":60,\"requires\":[\"core\",\"user\"],\"hookRegistrar\":null,\"version\":\"12.0.0\",\"dir\":\"Member\",\"adminEntry\":\"member/master\",\"schemaTables\":[]},{\"key\":\"trade\",\"name\":\"交易\",\"type\":\"system\",\"enabled\":true,\"vendor\":\"phpems\",\"priority\":70,\"requires\":[\"core\",\"user\"],\"hookRegistrar\":null,\"version\":\"12.0.0\",\"dir\":\"Trade\",\"adminEntry\":\"trade/master\",\"schemaTables\":[]},{\"key\":\"task\",\"name\":\"任务调度\",\"type\":\"system\",\"enabled\":true,\"vendor\":\"phpems\",\"priority\":80,\"requires\":[\"core\"],\"hookRegistrar\":null,\"version\":\"12.0.0\",\"dir\":\"Task\",\"adminEntry\":\"task/master\",\"schemaTables\":[]},{\"key\":\"scriptcourse\",\"name\":\"脚本课程库\",\"type\":\"plugin\",\"enabled\":true,\"vendor\":\"phpems\",\"priority\":85,\"requires\":[],\"hookRegistrar\":null,\"version\":\"1.0.0\",\"dir\":\"ScriptCourse\",\"adminEntry\":\"scriptcourse/master/library\",\"schemaTables\":[\"scriptcourse_library\",\"scriptcourse_version\",\"scriptcourse_progress\",\"scriptcourse_tts\"]},{\"key\":\"discuss\",\"name\":\"课后练习讨论\",\"type\":\"plugin\",\"enabled\":true,\"vendor\":\"phpems\",\"priority\":90,\"requires\":[],\"hookRegistrar\":null,\"version\":\"1.0.0\",\"dir\":\"Discuss\",\"adminEntry\":\"discuss/master/index\",\"schemaTables\":[\"discuss_post\",\"discuss_audit\"]},{\"key\":\"plugin\",\"name\":\"插件管理\",\"type\":\"system\",\"enabled\":true,\"vendor\":\"phpems\",\"priority\":90,\"requires\":[],\"hookRegistrar\":null,\"version\":\"12.0.0\",\"dir\":\"Plugin\",\"adminEntry\":\"plugin/master\",\"schemaTables\":[]},{\"key\":\"coach\",\"name\":\"辅导项目\",\"type\":\"plugin\",\"enabled\":true,\"vendor\":\"phpems\",\"priority\":91,\"requires\":[],\"hookRegistrar\":null,\"version\":\"1.0.0\",\"dir\":\"Coach\",\"adminEntry\":\"coach/master/project\",\"schemaTables\":[\"coach_project\",\"coach_stage\",\"coach_stage_lesson\",\"coach_stage_exam\",\"coach_stage_progress\",\"coach_lesson_progress\",\"coach_lesson_point\",\"coach_enrollment\",\"coach_exam_attempt\",\"coach_exam_session\",\"coach_exam_history\",\"coach_exam_history_detail\",\"coach_question_exposure\",\"coach_project_teacher\"]},{\"key\":\"demo\",\"name\":\"示例插件\",\"type\":\"plugin\",\"enabled\":true,\"vendor\":\"phpems\",\"priority\":200,\"requires\":[\"core\"],\"hookRegistrar\":\"PHPEMS\\\\App\\\\Demo\\\\Service\\\\Hooks\",\"version\":\"1.0.0\",\"dir\":\"Demo\",\"adminEntry\":\"demo/master\",\"schemaTables\":[\"demo_note\"]}]}}', 1798690667, 1798690067, 1798690067);

-- ----------------------------
-- Table structure for x2_system_migration
-- ----------------------------
DROP TABLE IF EXISTS `x2_system_migration`;
CREATE TABLE `x2_system_migration`  (
  `migrationid` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '记录ID，自增主键',
  `migrationname` varchar(191) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT '' COMMENT '迁移文件名，含扩展名',
  `migrationscope` varchar(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'core' COMMENT '执行范围：core 或 plugin:<插件标识>',
  `migrationbatch` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '批次号，同一次执行共用',
  `migrationchecksum` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT '' COMMENT '文件内容 sha256',
  `migrationstatus` tinyint UNSIGNED NOT NULL DEFAULT 0 COMMENT '1执行中 / 2已完成 / 3失败',
  `migrationerror` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL COMMENT '失败摘要',
  `migrationlog` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL COMMENT '执行语句摘要、跳过原因与耗时',
  `migrationstarttime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '开始时间',
  `migrationendtime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '结束时间',
  PRIMARY KEY (`migrationid`) USING BTREE,
  UNIQUE INDEX `uk_scope_name`(`migrationscope` ASC, `migrationname` ASC) USING BTREE,
  INDEX `idx_scope_status`(`migrationscope` ASC, `migrationstatus` ASC) USING BTREE,
  INDEX `idx_batch`(`migrationbatch` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 34 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = '数据库迁移执行记录' ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of x2_system_migration
-- ----------------------------
INSERT INTO `x2_system_migration` VALUES (1, '2026_01_01_000000_create_demo_note.sql', 'plugin:demo', 1, 'a665773a7d7750c34e7ba51e1a95e762aaf744c6250e820b558a1851ea1b7cd1', 2, NULL, 'ok 36ms\nCREATE TABLE IF NOT EXISTS x2_demo_note (\n    noteid int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT \'主键\',\n    notetitle varchar(120) NOT NULL DEFAULT \'\' COMMENT \'标题\',\n    notecontent text NULL COMMENT \'内容\',\n    noteplugin varchar(50) NOT NULL DEFAULT \'demo\' COMMENT \'所属插件\',\n    notetime int(10) unsigned NOT NULL DEFAULT 0 COMMENT \'创建时间\',\n    PRIMARY KEY (noteid),\n    KEY idx_plugin_time (noteplugin, notetime)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT=\'示例插件便签表\';', 1797413269, 1797413269);
INSERT INTO `x2_system_migration` VALUES (2, '2026_12_16_090000_create_audit_log.sql', 'plugin:audit', 2, '4ccfa9730541bc1fb2375be521590a7b2eb04eb7d91ae653667d8f830dcce2a8', 2, NULL, 'ok 160ms\nCREATE TABLE IF NOT EXISTS `x2_audit_log` (\n  `logid` bigint unsigned NOT NULL,\n  `logtraceid` char(32) NOT NULL DEFAULT \'\',\n  `loguserid` int unsigned NOT NULL DEFAULT 0,\n  `logusername` varchar(64) NOT NULL DEFAULT \'\',\n  `logrole` varchar(32) NOT NULL DEFAULT \'\',\n  `logip` varchar(45) NOT NULL DEFAULT \'\',\n  `logua` varchar(255) NOT NULL DEFAULT \'\',\n  `logmodule` varchar(64) NOT NULL DEFAULT \'\',\n  `logaction` varchar(96) NOT NULL DEFAULT \'\',\n  `logtargettype` varchar(64) NOT NULL DEFAULT \'\',\n  `logtargetid` varchar(64) NOT NULL DEFAULT \'\',\n  `logresult` varchar(16) NOT NULL DEFAULT \'success\',\n  `logrisk` varchar(16) NOT NULL DEFAULT \'low\',\n  `logdetail` text NULL,\n  `logprevhash` char(64) NOT NULL DEFAULT \'\',\n  `loghash` char(64) NOT NULL DEFAULT \'\',\n  `loghashalgo` varchar(16) NOT NULL DEFAULT \'sha256\',\n  `logtime` int unsigned NOT NULL DEFAULT 0,\n  PRIMARY KEY (`logid`),\n  KEY `idx_audit_time` (`logtime`),\n  KEY `idx_audit_user` (`loguserid`),\n  KEY `idx_audit_action` (`logmodule`,`logaction`),\n  KEY `idx_audit_target` (`logtargettype`,`logtargetid`),\n  KEY `idx_audit_result_risk` (`logresult`,`logrisk`)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT=\'安全审计日志\';', 1797482294, 1797482294);
INSERT INTO `x2_system_migration` VALUES (3, '2026_12_16_090001_create_audit_chain.sql', 'plugin:audit', 2, '17fd0d0e0f2af9cf02594112640f92533b43ec8081d78f5969590483b83158b4', 2, NULL, 'ok 72ms\nCREATE TABLE IF NOT EXISTS `x2_audit_chain` (\n  `chainid` tinyint unsigned NOT NULL DEFAULT 1,\n  `chainlastid` bigint unsigned NOT NULL DEFAULT 0,\n  `chainhash` char(64) NOT NULL DEFAULT \'\',\n  `chaincount` bigint unsigned NOT NULL DEFAULT 0,\n  `chainanchortime` int unsigned NOT NULL DEFAULT 0,\n  `chainanchorhash` char(64) NOT NULL DEFAULT \'\',\n  `chainanchorsig` text NULL,\n  PRIMARY KEY (`chainid`)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT=\'安全审计哈希链头\';', 1797482294, 1797482294);
INSERT INTO `x2_system_migration` VALUES (4, '2026_12_16_090002_seed_audit_chain.sql', 'plugin:audit', 2, '77bbc4647b053e73cd22ee28cb350952db139f3cbe42aacf5d791b3b14009b9d', 2, NULL, 'ok 8ms\nINSERT INTO `x2_audit_chain` (`chainid`,`chainlastid`,`chainhash`,`chaincount`) VALUES (1,0,REPEAT(\'0\',64),0);', 1797482294, 1797482294);
INSERT INTO `x2_system_migration` VALUES (5, '2026_12_15_160000_create_scriptcourse_library.sql', 'plugin:scriptcourse', 3, '32f4e1b5f01653fa74a6192c78cff41ccc5b1b26cdb5742c67a489fe606ed74a', 2, NULL, 'ok 43ms\nCREATE TABLE IF NOT EXISTS `x2_scriptcourse_library` (\n  `sclid`             int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT \'脚本主键\',\n  `scltitle`          varchar(160) NOT NULL DEFAULT \'\' COMMENT \'脚本标题\',\n  `sclsubjectid`      int UNSIGNED NOT NULL DEFAULT 0 COMMENT \'关联科目ID，0为未指定\',\n  `sclsummary`        varchar(255) NOT NULL DEFAULT \'\' COMMENT \'脚本简介\',\n  `sclsourceformat`   varchar(10) NOT NULL DEFAULT \'json\' COMMENT \'源格式：json/yaml\',\n  `sclsource`         mediumtext NULL COMMENT \'最近一次保存的脚本源文\',\n  `sclast`            longtext NULL COMMENT \'最近一次编译通过的 AST JSON\',\n  `sclschemaversion`  varchar(32) NOT NULL DEFAULT \'course/v1\' COMMENT \'脚本结构版本\',\n  `sclversion`        int UNSIGNED NOT NULL DEFAULT 0 COMMENT \'当前已发布版本，0为未发布\',\n  `sclstatus`         tinyint UNSIGNED NOT NULL DEFAULT 0 COMMENT \'0草稿 1已发布 9已删除\',\n  `sclscenecount`     int UNSIGNED NOT NULL DEFAULT 0 COMMENT \'场景数量\',\n  `sclstepcount`      int UNSIGNED NOT NULL DEFAULT 0 COMMENT \'步骤数量\',\n  `sclblockcount`     int UNSIGNED NOT NULL DEFAULT 0 COMMENT \'内容块数量\',\n  `sclcreatorid`      int UNSIGNED NOT NULL DEFAULT 0 COMMENT \'创建人ID\',\n  `sclupdaterid`      int UNSIGNED NOT NULL DEFAULT 0 COMMENT \'最后更新人ID\',\n  `sclcreatetime`     int UNSIGNED NOT NULL DEFAULT 0 COMMENT \'创建时间\',\n  `sclupdatetime`     int UNSIGNED NOT NULL DEFAULT 0 COMMENT \'更新时间\',\n  `sclpublishtime`    int UNSIGNED NOT NULL DEFAULT 0 COMMENT \'最后发布时间\',\n  `scldeletetime`     int UNSIGNED NOT NULL DEFAULT 0 COMMENT \'删除时间\',\n  PRIMARY KEY (`sclid`),\n  KEY `idx_status_update` (`sclstatus`, `sclupdatetime`),\n  KEY `idx_subject_status` (`sclsubjectid`, `sclstatus`)\n) ENGINE = InnoDB CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = \'脚本课程库\';', 1797482294, 1797482295);
INSERT INTO `x2_system_migration` VALUES (6, '2026_12_15_160100_create_scriptcourse_version.sql', 'plugin:scriptcourse', 3, 'ace1ef3ab672dfa0df39bbaa05d48626f463cd3588724bff61d8ae96b2609766', 2, NULL, 'ok 36ms\nCREATE TABLE IF NOT EXISTS `x2_scriptcourse_version` (\n  `scvid`           int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT \'版本主键\',\n  `scvscriptid`     int UNSIGNED NOT NULL DEFAULT 0 COMMENT \'脚本ID\',\n  `scvversion`      int UNSIGNED NOT NULL DEFAULT 0 COMMENT \'版本号\',\n  `scvsourceformat` varchar(10) NOT NULL DEFAULT \'json\' COMMENT \'源格式：json/yaml\',\n  `scvsource`       mediumtext NULL COMMENT \'发布时的脚本源文\',\n  `scvast`          longtext NULL COMMENT \'发布时的 AST JSON\',\n  `scvmanifest`     text NULL COMMENT \'编译摘要 JSON\',\n  `scvchecksum`     char(64) NOT NULL DEFAULT \'\' COMMENT \'源文 SHA-256\',\n  `scvoperatorid`   int UNSIGNED NOT NULL DEFAULT 0 COMMENT \'发布人ID\',\n  `scvcreatetime`   int UNSIGNED NOT NULL DEFAULT 0 COMMENT \'发布时间\',\n  PRIMARY KEY (`scvid`),\n  UNIQUE KEY `uk_script_version` (`scvscriptid`, `scvversion`),\n  KEY `idx_script_time` (`scvscriptid`, `scvcreatetime`)\n) ENGINE = InnoDB CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = \'脚本课程发布快照\';', 1797482295, 1797482295);
INSERT INTO `x2_system_migration` VALUES (7, '2026_12_15_170000_create_scriptcourse_progress.sql', 'plugin:scriptcourse', 3, '1484b46e7c745d6c798a9ebf637dad9605ae82b70288345c0330ea2f6ed026d5', 2, NULL, 'ok 38ms\nCREATE TABLE IF NOT EXISTS `x2_scriptcourse_progress` (\n  `scpid`            bigint UNSIGNED NOT NULL AUTO_INCREMENT COMMENT \'进度主键\',\n  `scppassport`      varchar(64) NOT NULL DEFAULT \'\' COMMENT \'学员账号\',\n  `scpcontext`       varchar(16) NOT NULL DEFAULT \'course\' COMMENT \'学习上下文：course/coach\',\n  `scpcourseid`      int UNSIGNED NOT NULL DEFAULT 0 COMMENT \'课时ID\',\n  `scpstageid`       int UNSIGNED NOT NULL DEFAULT 0 COMMENT \'辅导阶段ID，课程模块为0\',\n  `scpscriptid`      int UNSIGNED NOT NULL DEFAULT 0 COMMENT \'脚本ID\',\n  `scpversion`       int UNSIGNED NOT NULL DEFAULT 0 COMMENT \'脚本版本\',\n  `scpstepid`        varchar(64) NOT NULL DEFAULT \'\' COMMENT \'当前步骤ID\',\n  `scpstepindex`     int UNSIGNED NOT NULL DEFAULT 0 COMMENT \'当前步骤下标，0起\',\n  `scpmaxstepindex`  int UNSIGNED NOT NULL DEFAULT 0 COMMENT \'最远到达步骤下标，0起\',\n  `scpstepcount`     int UNSIGNED NOT NULL DEFAULT 0 COMMENT \'步骤总数\',\n  `scppercent`       tinyint UNSIGNED NOT NULL DEFAULT 0 COMMENT \'最远进度百分比\',\n  `scpstatus`        tinyint UNSIGNED NOT NULL DEFAULT 0 COMMENT \'0学习中 1已到达末步\',\n  `scpcreatedat`     int UNSIGNED NOT NULL DEFAULT 0 COMMENT \'创建时间\',\n  `scpupdatedat`     int UNSIGNED NOT NULL DEFAULT 0 COMMENT \'更新时间\',\n  PRIMARY KEY (`scpid`),\n  UNIQUE KEY `uk_user_scope` (`scppassport`, `scpcontext`, `scpcourseid`, `scpstageid`, `scpscriptid`),\n  KEY `idx_course_scope` (`scpcontext`, `scpcourseid`, `scpstageid`, `scpupdatedat`)\n) ENGINE = InnoDB CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = \'脚本课程学员步骤进度\';', 1797482295, 1797482295);
INSERT INTO `x2_system_migration` VALUES (8, '2026_12_15_180000_create_scriptcourse_tts.sql', 'plugin:scriptcourse', 3, '711d771f4867c4261f0629994a8d5e02790a2fd17768da293319f4c5b2aaae08', 2, NULL, 'ok 36ms\nCREATE TABLE IF NOT EXISTS `x2_scriptcourse_tts` (\n  `stlid`           bigint UNSIGNED NOT NULL AUTO_INCREMENT COMMENT \'记录主键\',\n  `stlpassport`     varchar(64) NOT NULL DEFAULT \'\' COMMENT \'请求账号\',\n  `stlcontext`      varchar(16) NOT NULL DEFAULT \'\' COMMENT \'学习上下文：course/coach/master\',\n  `stlscriptid`     int UNSIGNED NOT NULL DEFAULT 0 COMMENT \'脚本ID\',\n  `stlstepid`       varchar(64) NOT NULL DEFAULT \'\' COMMENT \'步骤ID\',\n  `stlprovider`     varchar(32) NOT NULL DEFAULT \'aliyun\' COMMENT \'服务商标识\',\n  `stlmodel`        varchar(64) NOT NULL DEFAULT \'\' COMMENT \'TTS模型\',\n  `stlvoice`        varchar(64) NOT NULL DEFAULT \'\' COMMENT \'音色\',\n  `stlchars`        int UNSIGNED NOT NULL DEFAULT 0 COMMENT \'本次实际合成字符数，缓存命中为0\',\n  `stlcached`       tinyint UNSIGNED NOT NULL DEFAULT 0 COMMENT \'是否命中缓存：0否 1是\',\n  `stlcreatedat`    int UNSIGNED NOT NULL DEFAULT 0 COMMENT \'创建时间\',\n  PRIMARY KEY (`stlid`),\n  KEY `idx_user_time` (`stlpassport`, `stlcreatedat`),\n  KEY `idx_time` (`stlcreatedat`)\n) ENGINE = InnoDB CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = \'脚本课程云TTS用量记录\';', 1797482295, 1797482295);
INSERT INTO `x2_system_migration` VALUES (9, '2026_12_17_120000_create_attach.sql', 'core', 4, '1c5c32b2561b94c4ad4731d0ba4a1ac3360679092f51c9a5d8e2cf445992eba8', 2, NULL, 'ok 55ms\nCREATE TABLE IF NOT EXISTS `x2_attach` (\n  `attachid`        bigint UNSIGNED NOT NULL AUTO_INCREMENT COMMENT \'附件主键\',\n  `attachkey`       char(32) NOT NULL DEFAULT \'\' COMMENT \'对外唯一标识（32位hex随机）\',\n  `attachscope`     varchar(10) NOT NULL DEFAULT \'public\' COMMENT \'级别：public/private\',\n  `attachpath`      varchar(255) NOT NULL DEFAULT \'\' COMMENT \'相对路径，仅服务端使用\',\n  `attachname`      varchar(255) NOT NULL DEFAULT \'\' COMMENT \'原始文件名\',\n  `attachext`       varchar(16) NOT NULL DEFAULT \'\' COMMENT \'落盘扩展名\',\n  `attachmime`      varchar(100) NOT NULL DEFAULT \'\' COMMENT \'服务端 finfo 结果\',\n  `attachsize`      int UNSIGNED NOT NULL DEFAULT 0 COMMENT \'字节数\',\n  `attachhash`      char(64) NOT NULL DEFAULT \'\' COMMENT \'sha256，用于去重\',\n  `attachowner`     varchar(64) NOT NULL DEFAULT \'\' COMMENT \'归属人 passport，public 可为空\',\n  `attachreftype`   varchar(32) NOT NULL DEFAULT \'\' COMMENT \'业务类型，如 member.photo\',\n  `attachrefid`     varchar(64) NOT NULL DEFAULT \'\' COMMENT \'业务主键\',\n  `attachstatus`    tinyint UNSIGNED NOT NULL DEFAULT 1 COMMENT \'1正常 0已删除\',\n  `attachtime`      int UNSIGNED NOT NULL DEFAULT 0 COMMENT \'创建时间\',\n  `attachupdatetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT \'更新时间\',\n  `attachdeletetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT \'软删时间\',\n  PRIMARY KEY (`attachid`),\n  UNIQUE KEY `uniq_attachkey` (`attachkey`),\n  KEY `idx_owner_scope` (`attachowner`, `attachscope`),\n  KEY `idx_ref` (`attachreftype`, `attachrefid`),\n  KEY `idx_status_time` (`attachstatus`, `attachtime`)\n) ENGINE = InnoDB CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = \'附件登记\';', 1797513264, 1797513264);
INSERT INTO `x2_system_migration` VALUES (10, '2026_12_17_120100_create_attach_log.sql', 'core', 5, 'afeac7ad9bf1cf2e2215b85838b59a441fce5cbfa31d296f34cad43df2b14509', 2, NULL, 'ok 41ms\nCREATE TABLE IF NOT EXISTS `x2_attach_log` (\n  `logid`        bigint UNSIGNED NOT NULL AUTO_INCREMENT COMMENT \'日志主键\',\n  `logattachid`  bigint UNSIGNED NOT NULL DEFAULT 0 COMMENT \'附件ID\',\n  `logkey`       char(32) NOT NULL DEFAULT \'\' COMMENT \'附件key\',\n  `logpassport`  varchar(64) NOT NULL DEFAULT \'\' COMMENT \'访问者 passport\',\n  `logip`        varchar(45) NOT NULL DEFAULT \'\' COMMENT \'访问者IP\',\n  `logaction`    varchar(16) NOT NULL DEFAULT \'open\' COMMENT \'动作：open/download\',\n  `logtime`      int UNSIGNED NOT NULL DEFAULT 0 COMMENT \'访问时间\',\n  PRIMARY KEY (`logid`),\n  KEY `idx_attach` (`logattachid`),\n  KEY `idx_time` (`logtime`)\n) ENGINE = InnoDB CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = \'私有附件访问日志\';', 1797513280, 1797513280);
INSERT INTO `x2_system_migration` VALUES (11, '2026_12_17_130000_add_member_photo_keys.sql', 'core', 6, '30f19e171f9380737ab109d7bd4446d05fdb1dfd7023ac6c9715d5596ae8aa02', 2, NULL, 'ok 24ms\nALTER TABLE `x2_member`\n  ADD COLUMN `mphotokey` char(32) NOT NULL DEFAULT \'\' COMMENT \'证件照附件 key（private）\' AFTER `mphoto`,\n  ADD COLUMN `mpassportimgkey` char(32) NOT NULL DEFAULT \'\' COMMENT \'身份证照片附件 key（private）\' AFTER `mpassportimg`;', 1797513674, 1797513674);
INSERT INTO `x2_system_migration` VALUES (12, '2026_12_17_140016_create_exam_answer.sql', 'core', 7, 'd9f2d2340512b8483a52f87a03f63c3b63f0693b928acd0e55bc9adafabfd1ed', 2, NULL, 'ok 49ms\nCREATE TABLE IF NOT EXISTS `x2_exam_answer` (\n  `eanswerid` int NOT NULL AUTO_INCREMENT COMMENT \'主键\',\n  `eansweruserid` int NOT NULL COMMENT \'用户ID\',\n  `eanswerbasicid` int NOT NULL COMMENT \'考场/科目ID\',\n  `eanswerpointid` int NOT NULL COMMENT \'知识点ID\',\n  `eanswerquestionid` int NOT NULL COMMENT \'题目ID\',\n  `eanswermaterialid` int NOT NULL DEFAULT \'0\' COMMENT \'材料题父题ID，0表示无材料\',\n  `eanswerlasttext` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL COMMENT \'最近一次作答内容：选择题存选项字母，主观题存原文或自评值\',\n  `eanswerlastcorrect` tinyint DEFAULT NULL COMMENT \'最近一次判定：1正确、0错误、NULL未判定\',\n  `eanswerfirstcorrect` tinyint DEFAULT NULL COMMENT \'第一次判定：1正确、0错误、NULL未判定\',\n  `eanswertimes` int NOT NULL DEFAULT \'0\' COMMENT \'累计作答次数\',\n  `eanswerrightcount` int NOT NULL DEFAULT \'0\' COMMENT \'累计判定正确次数\',\n  `eanswerwrongcount` int NOT NULL DEFAULT \'0\' COMMENT \'累计判定错误次数\',\n  `eanswerfirsttime` int NOT NULL DEFAULT \'0\' COMMENT \'首次作答时间\',\n  `eanswerlasttime` int NOT NULL DEFAULT \'0\' COMMENT \'最后作答时间\',\n  PRIMARY KEY (`eanswerid`) USING BTREE,\n  UNIQUE KEY `uk_answer_user_basic_point_question` (`eansweruserid`,`eanswerbasicid`,`eanswerpointid`,`eanswerquestionid`) USING BTREE,\n  KEY `idx_answer_user_basic_result` (`eansweruserid`,`eanswerbasicid`,`eanswerlastcorrect`,`eanswerlasttime`) USING BTREE,\n  KEY `idx_answer_basic_point` (`eanswerbasicid`,`eanswerpointid`) USING BTREE\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci ROW_FORMAT=DYNAMIC COMMENT=\'练习答题明细\';', 1797520049, 1797520049);
INSERT INTO `x2_system_migration` VALUES (13, '2026_12_17_140017_create_exam_review.sql', 'core', 7, '01dfa8c4c693d0525739dadbc497efefa3468c2349c42a07fdbab52433f2ae85', 2, NULL, 'ok 49ms\nCREATE TABLE IF NOT EXISTS `x2_exam_review` (\n  `reviewid` int unsigned NOT NULL AUTO_INCREMENT,\n  `reviewuserid` int unsigned NOT NULL DEFAULT \'0\',\n  `reviewbasicid` int unsigned NOT NULL DEFAULT \'0\',\n  `reviewpointid` int unsigned NOT NULL DEFAULT \'0\',\n  `reviewquestionid` int unsigned NOT NULL DEFAULT \'0\',\n  `reviewstage` tinyint unsigned NOT NULL DEFAULT \'0\',\n  `reviewnexttime` int unsigned NOT NULL DEFAULT \'0\',\n  `reviewstreak` tinyint unsigned NOT NULL DEFAULT \'0\',\n  `reviewwrongcount` int unsigned NOT NULL DEFAULT \'0\',\n  `reviewlastresult` tinyint unsigned NOT NULL DEFAULT \'0\',\n  `reviewfirsttime` int unsigned NOT NULL DEFAULT \'0\',\n  `reviewlasttime` int unsigned NOT NULL DEFAULT \'0\',\n  `reviewcreatetime` int unsigned NOT NULL DEFAULT \'0\',\n  `reviewupdatetime` int unsigned NOT NULL DEFAULT \'0\',\n  PRIMARY KEY (`reviewid`),\n  UNIQUE KEY `uniq_review_user_question` (`reviewuserid`,`reviewbasicid`,`reviewpointid`,`reviewquestionid`),\n  KEY `idx_review_due` (`reviewuserid`,`reviewbasicid`,`reviewnexttime`),\n  KEY `idx_review_question` (`reviewquestionid`)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT=\'强化训练复习排期\';', 1797520049, 1797520049);
INSERT INTO `x2_system_migration` VALUES (14, '2026_12_17_140018_create_exam_review_log.sql', 'core', 7, '41a798d2034273b8c2ffd7673f94df1049a766302d11df83cc353c57f3a5edc7', 2, NULL, 'ok 39ms\nCREATE TABLE IF NOT EXISTS `x2_exam_review_log` (\n  `reviewlogid` int unsigned NOT NULL AUTO_INCREMENT,\n  `reviewloguserid` int unsigned NOT NULL DEFAULT \'0\',\n  `reviewlogbasicid` int unsigned NOT NULL DEFAULT \'0\',\n  `reviewlogpointid` int unsigned NOT NULL DEFAULT \'0\',\n  `reviewlogquestionid` int unsigned NOT NULL DEFAULT \'0\',\n  `reviewlogresult` tinyint unsigned NOT NULL DEFAULT \'0\',\n  `reviewlogstagebefore` tinyint unsigned NOT NULL DEFAULT \'0\',\n  `reviewlogstageafter` tinyint unsigned NOT NULL DEFAULT \'0\',\n  `reviewlognexttime` int unsigned NOT NULL DEFAULT \'0\',\n  `reviewlogtime` int unsigned NOT NULL DEFAULT \'0\',\n  PRIMARY KEY (`reviewlogid`),\n  KEY `idx_reviewlog_user_time` (`reviewloguserid`,`reviewlogbasicid`,`reviewlogtime`),\n  KEY `idx_reviewlog_question` (`reviewlogquestionid`)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT=\'强化训练复习记录\';', 1797520049, 1797520049);
INSERT INTO `x2_system_migration` VALUES (15, '2026_12_17_140019_create_user_teacher_scope.sql', 'core', 7, '33ebc33ee649fb01ac694c9cb97be820373d845d2a97a05cf0246cf329b2edce', 2, NULL, 'ok 50ms\nCREATE TABLE IF NOT EXISTS `x2_user_teacher_scope` (\n  `utsid` int unsigned NOT NULL AUTO_INCREMENT,\n  `utsuserid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'教师用户ID\',\n  `utsscope` varchar(24) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT \'\' COMMENT \'授权域：exam_subject/course_subject\',\n  `utssubjectid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'考试科目ID或课程科目ID\',\n  `utsoperatorid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'授权管理员ID\',\n  `utscreatetime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'授权时间\',\n  PRIMARY KEY (`utsid`),\n  UNIQUE KEY `uniq_user_teacher_scope` (`utsuserid`,`utsscope`,`utssubjectid`),\n  KEY `idx_user_teacher_scope_subject` (`utsscope`,`utssubjectid`),\n  KEY `idx_user_teacher_scope_user` (`utsuserid`)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT=\'教师课程/考试科目授权范围\';', 1797520049, 1797520049);
INSERT INTO `x2_system_migration` VALUES (16, '2026_12_17_140000_create_coach_enrollment.sql', 'plugin:coach', 7, '48910869926eab6916e8e8adef48775b1f0a8f9a06223ea35e6e69e8400058ef', 2, NULL, 'ok 46ms\nCREATE TABLE IF NOT EXISTS `x2_coach_enrollment` (\n  `ceid` int unsigned NOT NULL AUTO_INCREMENT COMMENT \'报名ID\',\n  `ceprojectid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'项目ID\',\n  `cepassport` varchar(100) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT \'\' COMMENT \'学员账号\',\n  `ceuserid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'学员用户ID\',\n  `ceprojectversion` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'报名时项目版本\',\n  `cestarttime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'报名开始时间\',\n  `ceendtime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'项目完成时间\',\n  `cestatus` tinyint unsigned NOT NULL DEFAULT \'1\' COMMENT \'状态：1进行中 2已完成 3已退出\',\n  `cecreatetime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'创建时间\',\n  `ceupdatetime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'更新时间\',\n  PRIMARY KEY (`ceid`),\n  UNIQUE KEY `uk_ceproject_passport` (`ceprojectid`,`cepassport`),\n  KEY `idx_cepassport` (`cepassport`),\n  KEY `idx_cestatus` (`cestatus`)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT=\'辅导报名\';', 1797520049, 1797520049);
INSERT INTO `x2_system_migration` VALUES (17, '2026_12_17_140001_create_coach_exam_attempt.sql', 'plugin:coach', 7, 'f24b705c56649d145ab4928dfcc523763204226f00678c49b7aed6f62b1f11c2', 2, NULL, 'ok 53ms\nCREATE TABLE IF NOT EXISTS `x2_coach_exam_attempt` (\n  `ceaid` int unsigned NOT NULL AUTO_INCREMENT COMMENT \'考试尝试ID\',\n  `ceaenrollid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'报名ID\',\n  `ceastageid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'阶段ID\',\n  `ceapapermode` tinyint unsigned NOT NULL DEFAULT \'1\' COMMENT \'组卷方式：1手动 2随机\',\n  `ceapaperid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'试卷ID\',\n  `ceasessionid` varchar(64) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT \'\' COMMENT \'答题会话ID\',\n  `ceaehid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'成绩记录ID\',\n  `ceascore` decimal(6,2) NOT NULL DEFAULT \'0.00\' COMMENT \'本次得分\',\n  `ceaispass` tinyint unsigned NOT NULL DEFAULT \'0\' COMMENT \'是否通过\',\n  `ceapassseq` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'通过序号\',\n  `ceastartedat` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'开始时间\',\n  `ceafinishedat` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'结束时间\',\n  `ceastatus` varchar(20) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT \'started\' COMMENT \'状态：started/reviewing/finished/abandoned\',\n  `ceacreatetime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'创建时间\',\n  `ceaupdatetime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'更新时间\',\n  PRIMARY KEY (`ceaid`),\n  KEY `idx_ceaenroll_stage` (`ceaenrollid`,`ceastageid`),\n  KEY `idx_ceasessionid` (`ceasessionid`),\n  KEY `idx_ceaehid` (`ceaehid`),\n  KEY `idx_ceastatus` (`ceastatus`)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT=\'阶段考试尝试\';', 1797520049, 1797520049);
INSERT INTO `x2_system_migration` VALUES (18, '2026_12_17_140002_create_coach_exam_history.sql', 'plugin:coach', 7, '537ed182d1f4e372521d7b49c521e0fa7777cdfeb024ed07abe9482bf09719d2', 2, NULL, 'ok 59ms\nCREATE TABLE IF NOT EXISTS `x2_coach_exam_history` (\n  `cehid` int unsigned NOT NULL AUTO_INCREMENT COMMENT \'成绩ID\',\n  `cehattemptid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'考试尝试ID\',\n  `cehenrollid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'报名ID\',\n  `cehstageid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'阶段ID\',\n  `cehpaperid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'试卷ID\',\n  `cehpassport` varchar(64) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT \'\' COMMENT \'通行证\',\n  `cehexam` varchar(255) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT \'\' COMMENT \'考试名称\',\n  `cehscore` decimal(6,2) NOT NULL DEFAULT \'0.00\' COMMENT \'得分\',\n  `cehispass` tinyint unsigned NOT NULL DEFAULT \'0\' COMMENT \'是否通过\',\n  `cehstatus` tinyint unsigned NOT NULL DEFAULT \'0\' COMMENT \'状态：0待阅卷 1已阅卷\',\n  `cehneedresit` tinyint unsigned NOT NULL DEFAULT \'0\' COMMENT \'是否作废\',\n  `cehteacher` varchar(64) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT \'\' COMMENT \'阅卷人\',\n  `cehdecidetime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'阅卷时间\',\n  `cehstarttime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'开始时间\',\n  `cehendtime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'结束时间\',\n  `cehtime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'用时（秒）\',\n  `cehstats` text COLLATE utf8mb4_unicode_520_ci COMMENT \'统计快照\',\n  `cehstartip` varchar(64) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT \'\' COMMENT \'开始IP\',\n  `cehendip` varchar(64) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT \'\' COMMENT \'结束IP\',\n  `cehstartclient` varchar(255) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT \'\' COMMENT \'开始客户端\',\n  `cehendclient` varchar(255) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT \'\' COMMENT \'结束客户端\',\n  `cehcreatetime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'创建时间\',\n  `cehupdatetime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'更新时间\',\n  PRIMARY KEY (`cehid`),\n  UNIQUE KEY `uk_cehattemptid` (`cehattemptid`),\n  KEY `idx_cehenroll_stage` (`cehenrollid`,`cehstageid`),\n  KEY `idx_cehpassport` (`cehpassport`),\n  KEY `idx_cehstatus` (`cehstatus`),\n  KEY `idx_cehendtime` (`cehendtime`)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT=\'辅导阶段考试成绩\';', 1797520049, 1797520049);
INSERT INTO `x2_system_migration` VALUES (19, '2026_12_17_140003_create_coach_exam_history_detail.sql', 'plugin:coach', 7, '80c463056f1b180fdea06765066610b17c427f039ee7d220f88a4401d8c0e7fa', 2, NULL, 'ok 37ms\nCREATE TABLE IF NOT EXISTS `x2_coach_exam_history_detail` (\n  `cehdid` int unsigned NOT NULL AUTO_INCREMENT COMMENT \'明细ID\',\n  `cehdehid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'成绩ID\',\n  `cehdscores` text COLLATE utf8mb4_unicode_520_ci COMMENT \'逐题得分\',\n  `cehdsetting` text COLLATE utf8mb4_unicode_520_ci COMMENT \'试卷设置快照\',\n  `cehdquestion` mediumtext COLLATE utf8mb4_unicode_520_ci COMMENT \'题目快照\',\n  `cehdanswer` mediumtext COLLATE utf8mb4_unicode_520_ci COMMENT \'考生答案\',\n  `cehdtimes` text COLLATE utf8mb4_unicode_520_ci COMMENT \'答题时间轨迹\',\n  `cehdcreatetime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'创建时间\',\n  `cehdupdatetime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'更新时间\',\n  PRIMARY KEY (`cehdid`),\n  UNIQUE KEY `uk_cehdehid` (`cehdehid`)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT=\'辅导阶段考试成绩明细\';', 1797520049, 1797520049);
INSERT INTO `x2_system_migration` VALUES (20, '2026_12_17_140004_create_coach_exam_session.sql', 'plugin:coach', 7, '6bcf9a9e319596c891d063f93de84b13f2ed5ba1577cacf4e1fde8d21019f376', 2, NULL, 'ok 52ms\nCREATE TABLE IF NOT EXISTS `x2_coach_exam_session` (\n  `cesid` int unsigned NOT NULL AUTO_INCREMENT COMMENT \'会话ID\',\n  `cesattemptid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'考试尝试ID\',\n  `cesenrollid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'报名ID\',\n  `cesstageid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'阶段ID\',\n  `cespaperid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'试卷ID\',\n  `cespassport` varchar(64) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT \'\' COMMENT \'通行证\',\n  `cessessionid` varchar(64) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT \'\' COMMENT \'会话标识\',\n  `cesexam` varchar(255) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT \'\' COMMENT \'考试名称\',\n  `cesquestions` mediumtext COLLATE utf8mb4_unicode_520_ci COMMENT \'题目快照\',\n  `cessetting` text COLLATE utf8mb4_unicode_520_ci COMMENT \'试卷设置快照\',\n  `cesanswers` mediumtext COLLATE utf8mb4_unicode_520_ci COMMENT \'考生答案\',\n  `cessigns` text COLLATE utf8mb4_unicode_520_ci COMMENT \'题目标记\',\n  `cesstarttime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'开始时间\',\n  `cesstatus` varchar(20) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT \'answering\' COMMENT \'状态：answering/finished/abandoned\',\n  `cestoken` varchar(64) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT \'\' COMMENT \'会话令牌\',\n  `cesip` varchar(64) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT \'\' COMMENT \'开始IP\',\n  `cesclient` varchar(255) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT \'\' COMMENT \'开始客户端\',\n  `cescreatetime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'创建时间\',\n  `cesupdatetime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'更新时间\',\n  PRIMARY KEY (`cesid`),\n  UNIQUE KEY `uk_cessessionid` (`cessessionid`),\n  KEY `idx_cesattemptid` (`cesattemptid`),\n  KEY `idx_cesenroll_stage` (`cesenrollid`,`cesstageid`),\n  KEY `idx_cespassport` (`cespassport`),\n  KEY `idx_cesstatus` (`cesstatus`)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT=\'辅导阶段考试会话\';', 1797520049, 1797520049);
INSERT INTO `x2_system_migration` VALUES (21, '2026_12_17_140005_create_coach_lesson_point.sql', 'plugin:coach', 7, '5f8f4a158bd924ad73aafbfdce2f395785c9b249f56d2fdaeadd4d45444209f8', 2, NULL, 'ok 51ms\nCREATE TABLE IF NOT EXISTS `x2_coach_lesson_point` (\n  `clpid` int unsigned NOT NULL AUTO_INCREMENT COMMENT \'映射ID\',\n  `clpcourseid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'原课时ID\',\n  `clppointid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'考试知识点ID\',\n  `clpweight` int unsigned NOT NULL DEFAULT \'1\' COMMENT \'权重\',\n  `clprequired` tinyint unsigned NOT NULL DEFAULT \'1\' COMMENT \'是否必修映射\',\n  `clpversion` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'映射版本\',\n  `clpstatus` tinyint unsigned NOT NULL DEFAULT \'1\' COMMENT \'状态：1启用 0停用\',\n  `clpcreatetime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'创建时间\',\n  `clpupdatetime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'更新时间\',\n  PRIMARY KEY (`clpid`),\n  UNIQUE KEY `uk_clpcourse_point_version` (`clpcourseid`,`clppointid`,`clpversion`),\n  KEY `idx_clppointid` (`clppointid`),\n  KEY `idx_clpstatus` (`clpstatus`)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT=\'课时与考试知识点映射\';', 1797520049, 1797520049);
INSERT INTO `x2_system_migration` VALUES (22, '2026_12_17_140006_create_coach_lesson_progress.sql', 'plugin:coach', 7, '26044f7d51c617d2cfcfe6d2c38e53e35790f28fd457aaddc9a34e41952ba8e8', 2, NULL, 'ok 41ms\nCREATE TABLE IF NOT EXISTS `x2_coach_lesson_progress` (\n  `clspid` int unsigned NOT NULL AUTO_INCREMENT COMMENT \'计划课时进度ID\',\n  `clspenrollid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'报名ID\',\n  `clspstageid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'阶段ID\',\n  `clspcourseid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'原课时ID\',\n  `clspstatus` tinyint unsigned NOT NULL DEFAULT \'0\' COMMENT \'状态：1已完成 0未完成\',\n  `clspprogress` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'视频播放位置（秒）\',\n  `clspfinishtime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'完成时间\',\n  `clspcourselogid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'全局学习记录ID\',\n  `clspcreatetime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'创建时间\',\n  `clspupdatetime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'更新时间\',\n  PRIMARY KEY (`clspid`),\n  UNIQUE KEY `uk_clspenroll_stage_course` (`clspenrollid`,`clspstageid`,`clspcourseid`),\n  KEY `idx_clspstatus` (`clspstatus`)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT=\'计划内课时完成进度\';', 1797520049, 1797520050);
INSERT INTO `x2_system_migration` VALUES (23, '2026_12_17_140007_create_coach_project.sql', 'plugin:coach', 7, 'eaa2c0c5f28c31163ff1aeadb9ddc7ea0cd33ed673dec7ce58b94739ebe50c65', 2, NULL, 'ok 66ms\nCREATE TABLE IF NOT EXISTS `x2_coach_project` (\n  `cpid` int unsigned NOT NULL AUTO_INCREMENT COMMENT \'项目ID\',\n  `cpname` varchar(120) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT \'\' COMMENT \'项目名称\',\n  `cpsubjectid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'主考试科目ID\',\n  `cpcover` varchar(255) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT \'\' COMMENT \'项目封面\',\n  `cpintro` text COLLATE utf8mb4_unicode_520_ci COMMENT \'项目简介\',\n  `cpgoal` text COLLATE utf8mb4_unicode_520_ci COMMENT \'学习目标\',\n  `cpaudience` varchar(255) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT \'\' COMMENT \'适合人群\',\n  `cpdays` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'总周期天数\',\n  `cpversion` int unsigned NOT NULL DEFAULT \'1\' COMMENT \'项目版本\',\n  `cpstatus` tinyint unsigned NOT NULL DEFAULT \'1\' COMMENT \'状态：1上架 0下架\',\n  `cpcreatetime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'创建时间\',\n  `cpupdatetime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'更新时间\',\n  PRIMARY KEY (`cpid`),\n  KEY `idx_cpstatus` (`cpstatus`),\n  KEY `idx_cpsubjectid` (`cpsubjectid`)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT=\'辅导项目模板\';', 1797520050, 1797520050);
INSERT INTO `x2_system_migration` VALUES (24, '2026_12_17_140008_create_coach_project_teacher.sql', 'plugin:coach', 7, 'b8e232961dceef691e174a82ddfb8f5ef1f24e90c473be68af5d12ad658836c1', 2, NULL, 'ok 45ms\nCREATE TABLE IF NOT EXISTS `x2_coach_project_teacher` (\n  `cptid` int unsigned NOT NULL AUTO_INCREMENT COMMENT \'授权ID\',\n  `cptprojectid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'辅导项目ID\',\n  `cptuserid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'教师用户ID\',\n  `cptoperatorid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'授权管理员ID\',\n  `cptcreatetime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'授权时间\',\n  PRIMARY KEY (`cptid`),\n  UNIQUE KEY `uk_coach_project_teacher` (`cptprojectid`,`cptuserid`),\n  KEY `idx_coach_project_teacher_user` (`cptuserid`)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT=\'辅导项目管理教师\';', 1797520050, 1797520050);
INSERT INTO `x2_system_migration` VALUES (25, '2026_12_17_140009_create_coach_question_exposure.sql', 'plugin:coach', 7, 'd5b250e66e670c1bb55fa692368741c8194cfebe288fb881a7f8ea8b8587a053', 2, NULL, 'ok 41ms\nCREATE TABLE IF NOT EXISTS `x2_coach_question_exposure` (\n  `cqeid` int unsigned NOT NULL AUTO_INCREMENT COMMENT \'曝光ID\',\n  `cqeenrollid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'报名ID\',\n  `cqequestionid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'题目ID\',\n  `cqelaststageid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'最近阶段ID\',\n  `cqelastattemptid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'最近考试尝试ID\',\n  `cqeseencount` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'累计出现次数\',\n  `cqelastseenat` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'最近出现时间\',\n  PRIMARY KEY (`cqeid`),\n  UNIQUE KEY `uk_cqeenroll_question` (`cqeenrollid`,`cqequestionid`),\n  KEY `idx_cqelastseenat` (`cqelastseenat`)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT=\'学员题目曝光\';', 1797520050, 1797520050);
INSERT INTO `x2_system_migration` VALUES (26, '2026_12_17_140010_create_coach_stage.sql', 'plugin:coach', 7, '151fd0d26ab8d72e8cd4d694e1ce0a4affde7efd839f70db96981fa2cfe38365', 2, NULL, 'ok 57ms\nCREATE TABLE IF NOT EXISTS `x2_coach_stage` (\n  `csid` int unsigned NOT NULL AUTO_INCREMENT COMMENT \'阶段ID\',\n  `csprojectid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'所属项目ID\',\n  `csname` varchar(120) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT \'\' COMMENT \'阶段名称\',\n  `csgoal` text COLLATE utf8mb4_unicode_520_ci COMMENT \'阶段学习目标\',\n  `cssequence` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'阶段顺序\',\n  `csdays` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'阶段时限天数\',\n  `csallowoverdue` tinyint unsigned NOT NULL DEFAULT \'1\' COMMENT \'逾期后是否允许继续学习\',\n  `csstatus` tinyint unsigned NOT NULL DEFAULT \'1\' COMMENT \'状态：1启用 0停用\',\n  `cscreatetime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'创建时间\',\n  `csupdatetime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'更新时间\',\n  PRIMARY KEY (`csid`),\n  KEY `idx_csprojectid_sequence` (`csprojectid`,`cssequence`),\n  KEY `idx_csstatus` (`csstatus`)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT=\'辅导阶段\';', 1797520050, 1797520050);
INSERT INTO `x2_system_migration` VALUES (27, '2026_12_17_140011_create_coach_stage_exam.sql', 'plugin:coach', 7, '35e4d3cca32d19b6dd3e2e8355fbfb0b59f93d67c0f17cd8c3883bb7694f0c04', 2, NULL, 'ok 164ms\nCREATE TABLE IF NOT EXISTS `x2_coach_stage_exam` (\n  `cseid` int unsigned NOT NULL AUTO_INCREMENT COMMENT \'阶段考试配置ID\',\n  `csestageid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'阶段ID\',\n  `csesubjectid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'考试科目ID\',\n  `csepapermode` tinyint unsigned NOT NULL DEFAULT \'1\' COMMENT \'组卷方式：1手动固定卷 2随机卷\',\n  `csepaperid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'固定卷试卷ID\',\n  `csepointset` text COLLATE utf8mb4_unicode_520_ci COMMENT \'阶段知识点快照\',\n  `csepointversion` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'知识点快照版本\',\n  `cseblueprint` text COLLATE utf8mb4_unicode_520_ci COMMENT \'随机卷蓝图（题型/难度/section配额）\',\n  `cserequiredpass` int unsigned NOT NULL DEFAULT \'2\' COMMENT \'要求通过次数\',\n  `csemaxattempts` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'最多考试次数，0不限\',\n  `csecooldown` int unsigned NOT NULL DEFAULT \'10\' COMMENT \'两次考试冷却分钟\',\n  `csepassmark` decimal(6,2) NOT NULL DEFAULT \'0.00\' COMMENT \'阶段及格线，0取试卷默认\',\n  `cseduration` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'阶段考试时长分钟，0取试卷默认\',\n  `csestatus` tinyint unsigned NOT NULL DEFAULT \'1\' COMMENT \'状态：1启用 0停用\',\n  `csecreatetime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'创建时间\',\n  `cseupdatetime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'更新时间\',\n  PRIMARY KEY (`cseid`),\n  UNIQUE KEY `uk_csestageid` (`csestageid`),\n  KEY `idx_csepaperid` (`csepaperid`),\n  KEY `idx_csestatus` (`csestatus`),\n  KEY `idx_csesubjectid` (`csesubjectid`)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT=\'阶段考试配置\';', 1797520050, 1797520050);
INSERT INTO `x2_system_migration` VALUES (28, '2026_12_17_140012_create_coach_stage_lesson.sql', 'plugin:coach', 7, '0e135921992a2ade8157a5d26d0a1537fcd31067c6e47cbb247cf5d10c572419', 2, NULL, 'ok 46ms\nCREATE TABLE IF NOT EXISTS `x2_coach_stage_lesson` (\n  `cslid` int unsigned NOT NULL AUTO_INCREMENT COMMENT \'阶段课时ID\',\n  `cslstageid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'阶段ID\',\n  `cslcourseid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'原课时ID\',\n  `cslsourcesubjectid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'原课程科目ID\',\n  `cslsequence` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'阶段内顺序\',\n  `cslrequired` tinyint unsigned NOT NULL DEFAULT \'1\' COMMENT \'是否必修：1是 0否\',\n  `csltitle` varchar(255) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT \'\' COMMENT \'课时标题快照\',\n  `cslmodule` varchar(30) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT \'\' COMMENT \'课时类型快照\',\n  `csltime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'预计学习分钟\',\n  `cslstatus` tinyint unsigned NOT NULL DEFAULT \'1\' COMMENT \'状态：1启用 0停用\',\n  `cslcreatetime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'创建时间\',\n  `cslupdatetime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'更新时间\',\n  PRIMARY KEY (`cslid`),\n  UNIQUE KEY `uk_cslstage_course` (`cslstageid`,`cslcourseid`),\n  KEY `idx_cslstage_sequence` (`cslstageid`,`cslsequence`),\n  KEY `idx_cslcourseid` (`cslcourseid`)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT=\'阶段课时编排\';', 1797520050, 1797520050);
INSERT INTO `x2_system_migration` VALUES (29, '2026_12_17_140013_create_coach_stage_progress.sql', 'plugin:coach', 7, 'af49e2f53a33931c1c69391bf8c6da0ff20ab1d0bffa04569702cebce5ba68cb', 2, NULL, 'ok 48ms\nCREATE TABLE IF NOT EXISTS `x2_coach_stage_progress` (\n  `cspid` int unsigned NOT NULL AUTO_INCREMENT COMMENT \'阶段进度ID\',\n  `cspenrollid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'报名ID\',\n  `cspstageid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'阶段ID\',\n  `csplessoncompleted` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'已完成必修课时数\',\n  `csplessontotal` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'必修课时总数\',\n  `csppasscount` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'已通过次数\',\n  `cspattemptcount` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'已考试次数\',\n  `cspstatus` varchar(20) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT \'locked\' COMMENT \'状态：locked/learning/exam_ready/passed/overdue\',\n  `cspstartedat` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'解锁时间\',\n  `cspdeadline` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'截止时间\',\n  `csppassedat` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'通过时间\',\n  `cspupdatetime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'更新时间\',\n  PRIMARY KEY (`cspid`),\n  UNIQUE KEY `uk_cspenroll_stage` (`cspenrollid`,`cspstageid`),\n  KEY `idx_cspstatus` (`cspstatus`),\n  KEY `idx_cspdeadline` (`cspdeadline`)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT=\'学员阶段进度\';', 1797520050, 1797520050);
INSERT INTO `x2_system_migration` VALUES (30, '2026_12_17_140014_create_discuss_audit.sql', 'plugin:discuss', 7, 'e7a135a712b7fa071c0f66a16667712ed80d418e682cdc17ae20e5b6e2b77bc3', 2, NULL, 'ok 39ms\nCREATE TABLE IF NOT EXISTS `x2_discuss_audit` (\n  `auditid` int unsigned NOT NULL AUTO_INCREMENT COMMENT \'审核记录主键\',\n  `auditpostid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'留言ID\',\n  `auditadminid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'审核人ID\',\n  `auditaction` tinyint unsigned NOT NULL DEFAULT \'0\' COMMENT \'1通过 2拒绝 3删除\',\n  `auditnote` varchar(200) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT \'\' COMMENT \'审核备注\',\n  `audittime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'审核时间\',\n  PRIMARY KEY (`auditid`),\n  KEY `idx_post_time` (`auditpostid`,`audittime`),\n  KEY `idx_admin_time` (`auditadminid`,`audittime`)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT=\'课后练习讨论审核记录\';', 1797520050, 1797520050);
INSERT INTO `x2_system_migration` VALUES (31, '2026_12_17_140015_create_discuss_post.sql', 'plugin:discuss', 7, '999639e86d0927d94b1955db873aa9068ee257f22ac1d5bd3c609814fb6ccf4c', 2, NULL, 'ok 40ms\nCREATE TABLE IF NOT EXISTS `x2_discuss_post` (\n  `discussid` int unsigned NOT NULL AUTO_INCREMENT COMMENT \'留言主键\',\n  `discussbasicid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'考场ID\',\n  `discussquestionid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'题目ID\',\n  `discusspointid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'知识点ID\',\n  `discussuserid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'留言用户ID\',\n  `discussparentid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'父留言ID，0为一级留言\',\n  `discusscontent` text COLLATE utf8mb4_unicode_520_ci COMMENT \'留言正文\',\n  `discussstatus` tinyint unsigned NOT NULL DEFAULT \'0\' COMMENT \'0待审核 1已通过 2已拒绝 3已删除\',\n  `discussaudituserid` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'审核人ID\',\n  `discussaudittime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'审核时间\',\n  `discussauditnote` varchar(200) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT \'\' COMMENT \'审核备注/拒绝原因\',\n  `discussip` varchar(64) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT \'\' COMMENT \'留言IP，用于审核追溯\',\n  `discussua` varchar(255) COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT \'\' COMMENT \'User-Agent，用于审核追溯\',\n  `discusscreatetime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'创建时间\',\n  `discussupdatetime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'更新时间\',\n  `discussdeletetime` int unsigned NOT NULL DEFAULT \'0\' COMMENT \'作者删除时间\',\n  PRIMARY KEY (`discussid`),\n  KEY `idx_question_status_time` (`discussbasicid`,`discussquestionid`,`discussstatus`,`discussparentid`,`discusscreatetime`),\n  KEY `idx_user_time` (`discussuserid`,`discusscreatetime`)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT=\'课后练习讨论留言\';', 1797520050, 1797520050);
INSERT INTO `x2_system_migration` VALUES (32, '2026_12_29_120000_alter_exam_session_token.sql', 'core', 8, '85eb47d85d49a11aeda5f5546ce4d30b311ad8ff8bdb68f4b09e6e123574c09b', 2, NULL, 'ok 133ms\nALTER TABLE `x2_exam_paper_session`\n    MODIFY COLUMN `examsessiontoken` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL COMMENT \'答题会话token（HMAC-SHA256 hex）\';', 1798555717, 1798555717);
INSERT INTO `x2_system_migration` VALUES (33, '2026_12_30_090000_alter_user_expense_balance.sql', 'core', 9, 'a02fd880d4a8b8fb865176958757d9fafcb73945346bd1f0e1b08cbccc57b274', 2, NULL, 'ok 29ms\nALTER TABLE `x2_user_expense`\n    ADD COLUMN `uebalance` int NULL DEFAULT NULL COMMENT \'本次变动后的账户余额（历史记录为 NULL）\' AFTER `ueamount`;', 1798595397, 1798595397);

-- ----------------------------
-- Table structure for x2_system_session
-- ----------------------------
DROP TABLE IF EXISTS `x2_system_session`;
CREATE TABLE `x2_system_session`  (
  `serialid` int NOT NULL AUTO_INCREMENT,
  `sessionid` varchar(36) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  `sessionuserid` int NOT NULL DEFAULT 0,
  `sessionauthtoken` varchar(72) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `sessiongracetoken` varchar(72) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  `sessiongraceexpire` int NULL DEFAULT NULL,
  `sessionsalt` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  `sessionip` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `sessioncurrent` varchar(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT '',
  `sessionlogintime` int NOT NULL DEFAULT 0,
  `sessionlasttime` int NOT NULL DEFAULT 0,
  PRIMARY KEY (`serialid`) USING BTREE,
  UNIQUE INDEX `sessionuserid`(`sessionuserid` ASC) USING BTREE,
  UNIQUE INDEX `sessionid`(`sessionid` ASC) USING BTREE,
  INDEX `sessionauthtoken`(`sessionauthtoken` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 43 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_system_session
-- ----------------------------
INSERT INTO `x2_system_session` VALUES (22, '6e88fd463c7fc68369856c397a85aba3', 8, 'dd0a99ec7732f675f078b0307a6bf7707dd3eea37d8fb76216ee94295950bb43', NULL, NULL, '3e0eba05fcda7adb6d38d47e68c22290346943275d7a1037a6f107004e3bd870', '127.0.0.1', '', 1795876304, 1795876304);
INSERT INTO `x2_system_session` VALUES (36, 'i2kao1o8fcvq725sre37shlul5', 7, 'e1735bbb04908f25a8773c38ec9603ce9dbb9eb3d99bed43574f543d31b5403c', 'c61902181ed22471c3366f6b771dd4ea98b8f54454937b215d6d80e4c3feedf1', 1797569436, '1fa6273cdc06680a358505bcfc45326ac59d78c48e706772f3b9248222386bc4', '127.0.0.1', '', 1797562212, 1797562212);
INSERT INTO `x2_system_session` VALUES (37, '542ac543b6895ac2ec981f6c1d04101c', 10, '81dea3d0f1efcf2b4f9eae16d0aecce0be298b189f087ec50f9e4ee80ccc77ad', '40f3868ced18b9918efde1f6ab841b236788864610d61edb54d6667301bcc8f1', 1797588263, '1a6df953fdaf41468ccc2e1204ed8039dbf9a59110fef0fbecbce4588de78349', '127.0.0.1', '', 1797567945, 1797567945);
INSERT INTO `x2_system_session` VALUES (39, 'acbd99eaab83f33de619f758f16ffdd8', 2, 'ca2c90413965547679dbb20973d2275defdc55350dd6b5e4f48c2e296bb32b13', 'd4e6f8fd2c0611f97d0cca9d1047bc03f247395455f214bb0549d4f732bc053f', 1798625422, '14de3bd8e514e233db0d63a18d4aa203624ddc470dbd06d2cf09d9b125c753c0', '127.0.0.1', '', 1797675064, 1797675064);
INSERT INTO `x2_system_session` VALUES (42, '5d1f858383fedc6dc0a53dc6212e533d', 1, '5cb810555340023be16bb5514779523855c77e545fdf8a94375f1b831b6db3a9', '5c6338e6d349821b0f3148f3ac553980ccc6448096779eb6b138ca65df38a51a', 1798690481, '33515bb52b4c97dcf9da0072ee109f8bc047bc93455a9a18f2e220e3054694be', '::1', '', 1797833799, 1797833799);

-- ----------------------------
-- Table structure for x2_task
-- ----------------------------
DROP TABLE IF EXISTS `x2_task`;
CREATE TABLE `x2_task`  (
  `taskid` bigint UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '任务ID',
  `tasksid` bigint UNSIGNED NOT NULL DEFAULT 0 COMMENT '所属任务计划ID（0表示手动即时任务）',
  `taskname` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '任务名称（手动任务为添加时名称，循环任务为计划名）',
  `taskclass` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '任务调用的类（如 SendEmailTask）',
  `taskpayload` json NOT NULL COMMENT '类参数（JSON格式）',
  `tasktype` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'default' COMMENT '类别/队列（email/report/payment）',
  `taskmaxattempts` tinyint UNSIGNED NOT NULL DEFAULT 3 COMMENT '最大尝试次数',
  `taskpriority` int NULL DEFAULT NULL,
  `tasktimeout` int UNSIGNED NULL DEFAULT 300 COMMENT '超时时间（秒，0表示不限制）',
  `taskattempts` tinyint UNSIGNED NOT NULL DEFAULT 0 COMMENT '已尝试次数',
  `taskstatus` enum('pending','locked','finished') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending' COMMENT '任务状态（pending=待处理，locked=处理中，finished=已完成）',
  `taskscheduletime` bigint UNSIGNED NOT NULL DEFAULT 0 COMMENT '预期执行时间（Unix时间戳，0表示立即执行）',
  `tasklocktime` bigint UNSIGNED NULL DEFAULT NULL COMMENT '锁定时间（Unix时间戳）',
  `taskresult` tinyint NOT NULL DEFAULT 0 COMMENT '执行结果（0=未执行，1=失败，2=成功）',
  `taskinfo` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL COMMENT '执行返回信息（成功时存结果，失败时存错误信息）',
  `taskstarttime` bigint UNSIGNED NULL DEFAULT NULL COMMENT '任务开始执行时间（Unix时间戳）',
  `taskfinishtime` bigint UNSIGNED NULL DEFAULT NULL COMMENT '任务结束时间（Unix时间戳）',
  PRIMARY KEY (`taskid`) USING BTREE,
  INDEX `idx_status_type_schedule`(`taskstatus` ASC, `tasktype` ASC, `taskscheduletime` ASC) USING BTREE,
  INDEX `idx_tasksid`(`tasksid` ASC) USING BTREE,
  INDEX `idx_tasktype`(`tasktype` ASC) USING BTREE,
  INDEX `idx_taskstatus`(`taskstatus` ASC) USING BTREE,
  INDEX `idx_taskscheduletime`(`taskscheduletime` ASC) USING BTREE,
  INDEX `idx_tasklocktime`(`tasklocktime` ASC) USING BTREE,
  INDEX `idx_taskresult`(`taskresult` ASC) USING BTREE,
  INDEX `taskpriority`(`taskpriority` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 4 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci COMMENT = '任务队列表' ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of x2_task
-- ----------------------------
INSERT INTO `x2_task` VALUES (1, 0, '临时任务队列', '\\PHPEMS\\App\\Task\\Service\\Event\\TaskDemo', 'null', 'default', 3, 5, 30, 1, 'finished', 0, 1784949424, 2, '{\"duration\":0,\"timestamp\":1784949424,\"worker_id\":\"worker_35492_6a642ab033f80\"}', 1784949424, 1784949424);
INSERT INTO `x2_task` VALUES (2, 2, '循环任务测试', '\\PHPEMS\\App\\Task\\Service\\Event\\TaskDemo', 'null', 'default', 3, 10, 300, 1, 'finished', 1784911784, 1784949424, 2, '{\"duration\":0,\"timestamp\":1784949424,\"worker_id\":\"worker_35492_6a642ab033f80\"}', 1784949424, 1784949424);
INSERT INTO `x2_task` VALUES (3, 2, '循环任务测试1', '\\PHPEMS\\App\\Task\\Service\\Event\\TaskDemo', 'null', 'default', 3, NULL, 300, 1, 'finished', 1785031831, 1785032282, 2, '{\"duration\":0,\"timestamp\":1785032282,\"worker_id\":\"worker_39944_6a656e5a1dc8c\"}', 1785032282, 1785032282);

-- ----------------------------
-- Table structure for x2_task_schedules
-- ----------------------------
DROP TABLE IF EXISTS `x2_task_schedules`;
CREATE TABLE `x2_task_schedules`  (
  `tsid` bigint UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '配置ID',
  `tsname` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL COMMENT '任务名称（便于识别）',
  `tsdescribe` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL COMMENT '任务描述',
  `tsuserid` bigint UNSIGNED NULL DEFAULT NULL COMMENT '创建人用户ID',
  `tsclass` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL COMMENT '任务调用的类（如 SendEmailTask）',
  `tspayload` json NOT NULL COMMENT '类参数（JSON格式）',
  `tstype` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT 'default' COMMENT '类别/队列（email/report/payment）',
  `tspriority` tinyint NOT NULL DEFAULT 5 COMMENT '优先级（1-10，数字越大越优先）',
  `tsattempts` tinyint UNSIGNED NOT NULL DEFAULT 3 COMMENT '重试次数',
  `tsloop` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL COMMENT '循环周期（如 */5 * * * * 表示每5分钟，或 forever 表示无限）',
  `tstimes` bigint UNSIGNED NOT NULL DEFAULT 0 COMMENT '已经循环的次数',
  `tsenabled` tinyint(1) NOT NULL DEFAULT 1 COMMENT '是否启用（1=启用，0=禁用）',
  `tslastrun` int NULL DEFAULT 0 COMMENT '最后调度入列时间',
  `tsnextrun` int NULL DEFAULT 0 COMMENT '预计下次执行时间',
  `tstime` int NOT NULL DEFAULT 0 COMMENT '创建时间',
  PRIMARY KEY (`tsid`) USING BTREE,
  INDEX `idx_enabled_nextrun`(`tsenabled` ASC, `tsnextrun` ASC) USING BTREE,
  INDEX `idx_type`(`tstype` ASC) USING BTREE,
  INDEX `idx_userid`(`tsuserid` ASC) USING BTREE,
  INDEX `idx_tslastrun`(`tslastrun` ASC) USING BTREE,
  INDEX `idx_tstime`(`tstime` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 3 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = '循环任务配置表' ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of x2_task_schedules
-- ----------------------------
INSERT INTO `x2_task_schedules` VALUES (2, '循环任务测试', '循环任务测试', 1, '\\PHPEMS\\App\\Task\\Service\\Event\\TaskDemo', 'null', 'default', 5, 3, '0 0 * * *', 2, 1, 1785031831, 1785031831, 1784852741);

-- ----------------------------
-- Table structure for x2_trade_order
-- ----------------------------
DROP TABLE IF EXISTS `x2_trade_order`;
CREATE TABLE `x2_trade_order`  (
  `orderid` int NOT NULL AUTO_INCREMENT,
  `ordersn` varchar(18) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `ordertitle` varchar(240) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `orderpassport` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `orderitems` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `orderprice` decimal(10, 2) NOT NULL,
  `orderstatus` int NOT NULL,
  `orderrawprice` decimal(10, 2) NOT NULL,
  `ordercreatetime` int NOT NULL,
  `orderpaytime` int NOT NULL,
  `orderpaytype` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  `orderfinishtime` int NOT NULL,
  `orderfaq` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `orderdescribe` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  PRIMARY KEY (`orderid`) USING BTREE,
  UNIQUE INDEX `ordersn`(`ordersn` ASC) USING BTREE,
  INDEX `orderprice`(`orderprice` ASC) USING BTREE,
  INDEX `orderpaytype`(`orderpaytype` ASC) USING BTREE,
  INDEX `ordercreatetime`(`ordercreatetime` ASC) USING BTREE,
  INDEX `orderpaytime`(`orderpaytime` ASC) USING BTREE,
  INDEX `orderpassport`(`orderpassport` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 7 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_trade_order
-- ----------------------------
INSERT INTO `x2_trade_order` VALUES (1, '20260827213728399', '充值积分10', '0025896gd42safx0001', '{\"itemtype\":\"recharge\",\"items\":{\"rate\":10}}', 1.00, 1, 1.00, 1787837848, 0, '', 0, '', '');
INSERT INTO `x2_trade_order` VALUES (2, '20260829170529681', '充值积分10', '0025896gd42safx0001', '{\"itemtype\":\"recharge\",\"items\":{\"rate\":10}}', 1.00, 1, 1.00, 1787994329, 0, '', 0, '', '');
INSERT INTO `x2_trade_order` VALUES (3, '20260829193933976', '充值积分10', '0025896gd42safx0001', '{\"itemtype\":\"recharge\",\"items\":{\"rate\":10}}', 1.00, 1, 1.00, 1788003573, 0, '', 0, '', '');
INSERT INTO `x2_trade_order` VALUES (4, '20260829194038100', '充值积分10', '0025896gd42safx0001', '{\"itemtype\":\"recharge\",\"items\":{\"rate\":10}}', 1.00, 1, 1.00, 1788003638, 0, '', 0, '', '');
INSERT INTO `x2_trade_order` VALUES (5, '20260829220229284', '充值积分10', '0025896gd42safx0001', '{\"itemtype\":\"recharge\",\"items\":{\"rate\":10}}', 1.00, 1, 1.00, 1788012149, 0, '', 0, '', '');
INSERT INTO `x2_trade_order` VALUES (6, '20261218103324495', '充值积分10', '00000d69ad4e72d9e9801269', '{\"itemtype\":\"recharge\",\"items\":{\"rate\":10}}', 1.00, 1, 1.00, 1797561204, 0, '', 0, '', '');

-- ----------------------------
-- Table structure for x2_user
-- ----------------------------
DROP TABLE IF EXISTS `x2_user`;
CREATE TABLE `x2_user`  (
  `userid` int NOT NULL AUTO_INCREMENT,
  `useropenid` varchar(48) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `userunionid` varchar(48) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  `username` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `userpassport` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  `usersalt` varchar(6) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  `useremail` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `userpassword` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `userphoto` varchar(240) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `usercoin` int NOT NULL DEFAULT 0,
  `userregip` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `userregtime` int NOT NULL DEFAULT 0,
  `userlogtime` int NOT NULL DEFAULT 0,
  `userverifytime` int NULL DEFAULT NULL,
  `usergroupid` int NOT NULL DEFAULT 0,
  `manager_apps` varchar(240) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `usertruename` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `teacher_subjects` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `userprofile` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `usergender` varchar(6) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `userphone` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `useraddress` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `userstatus` int NULL DEFAULT NULL,
  PRIMARY KEY (`userid`) USING BTREE,
  UNIQUE INDEX `useremail`(`useremail` ASC) USING BTREE,
  INDEX `username`(`username` ASC) USING BTREE,
  INDEX `userregtime`(`userregtime` ASC) USING BTREE,
  INDEX `useropenid`(`useropenid` ASC) USING BTREE,
  INDEX `userphone`(`userphone` ASC) USING BTREE,
  INDEX `userunionid`(`userunionid` ASC) USING BTREE,
  INDEX `userpassport`(`userpassport` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 11 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_user
-- ----------------------------
INSERT INTO `x2_user` VALUES (1, '', NULL, 'peadmin', '0025896gd42safx0001', NULL, '958074@163.com', '$2y$12$0QKe5O6bSL1AW95Jwk/tX.tj9t8TiD3.WpEnnfvgyb6Lp2qLKLtJS', 'storage/attach/public/20260630/ce9ce3121a4a8fcbead542e4704b65da.jpg', 259, '127.0.0.1', 1471795200, 0, 1784602372, 1, 'a:7:{i:0;s:4:\"user\";i:1;s:7:\"content\";i:2;s:4:\"exam\";i:3;s:8:\"document\";i:4;s:6:\"course\";i:5;s:4:\"bank\";i:6;s:8:\"autoform\";}', '火眼', '', '', '男', '', '信息部', 3);
INSERT INTO `x2_user` VALUES (2, '', '', 'redrangon', '00000d69ad4e72d9e9801269', NULL, 'redrangon@163.com', '$2y$10$poDYkf5YbDsUXQkrtKRQqOkvOdATaZzeTCBMGH3XkfCucA9rm2Xqm', 'storage/attach/public/20260618/f17ce7f87ee05c1fe25f4cfd08300c5f.jpg', 0, '127.0.0.1', 1781780670, 0, 1795876107, 1, '', '火眼', '', '', '男', '', '', 3);
INSERT INTO `x2_user` VALUES (3, '', '', 'bipowang', '000ba06a730f38defa429b86', NULL, '278768688@qq.com', '$2y$10$4x3n5QGvE5dyZeP8h.XTuuspcn4KOcI.bVNTlAdrdRsvIEnoifWn.', '', 0, '127.0.0.1', 1784907061, 0, 1795876107, 8, '', '无名', '', '', '男', '', '', 3);
INSERT INTO `x2_user` VALUES (7, '', '', 'ltester', '0045c699d234336630dd18e4', NULL, 'ltester@163.com', '$2y$10$ddC4nsrrp9HTlkY2Misfg.q8k5p07AFDMym.v76ou05rTR8fBTXQe', '', 0, '127.0.0.1', 1787836894, 0, 1795876107, 8, '', '张三22222', '', '', '', '', '', 3);
INSERT INTO `x2_user` VALUES (8, '', '', '老虎tiger', '0020024bd46bef7c597f8475', NULL, 'tiger1@163.com', '$2y$12$1NlrQhMWV7/Jdi5DheLXVO93xBuIzE3KK3f0OvSQmDnQltrYiRhce', '', 0, '127.0.0.1', 1795875885, 0, 1795876032, 8, '', '老虎', '', '', '男', '', '', 3);
INSERT INTO `x2_user` VALUES (10, '', '', 'teacher', '0021aef1b8258bba9e93e805', NULL, 'teacher@163.com', '$2y$12$bL7gZdhSqMovOCGeTFZeU.qMcEabXd.RlUE8.UAPiw1KxOgh8v5Pm', '', 0, '127.0.0.1', 1797567925, 0, 0, 9, '', '火眼', '', '', '男', '', '', 0);

-- ----------------------------
-- Table structure for x2_user_expense
-- ----------------------------
DROP TABLE IF EXISTS `x2_user_expense`;
CREATE TABLE `x2_user_expense`  (
  `ueid` int NOT NULL AUTO_INCREMENT,
  `uepassport` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  `ueuserid` int NULL DEFAULT NULL,
  `ueamount` int NULL DEFAULT NULL,
  `uebalance` int NULL DEFAULT NULL COMMENT '本次变动后的账户余额（历史记录为 NULL）',
  `uetime` int NULL DEFAULT NULL,
  `uedescribe` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  PRIMARY KEY (`ueid`) USING BTREE,
  INDEX `uepassport`(`uepassport` ASC) USING BTREE,
  INDEX `ueuserid`(`ueuserid` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 16 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_user_expense
-- ----------------------------
INSERT INTO `x2_user_expense` VALUES (1, '0025896gd42safx0001', 1, -1000, NULL, 1784461368, '管理员peadmin积分充值');
INSERT INTO `x2_user_expense` VALUES (2, '0025896gd42safx0001', NULL, 30, NULL, 1784558436, '购买考场植物学');
INSERT INTO `x2_user_expense` VALUES (3, '0025896gd42safx0001', NULL, 0, NULL, 1784601804, '购买课程PHPEMS LITE');
INSERT INTO `x2_user_expense` VALUES (4, '0025896gd42safx0001', NULL, 0, NULL, 1787841258, '购买课程PHPEMS LITE');
INSERT INTO `x2_user_expense` VALUES (5, '0025896gd42safx0001', NULL, 0, NULL, 1791472936, '购买课程PHPEMS LITE');
INSERT INTO `x2_user_expense` VALUES (6, '0020024bd46bef7c597f8475', 1, -1000, NULL, 1795876259, '管理员peadmin积分充值');
INSERT INTO `x2_user_expense` VALUES (7, '0020024bd46bef7c597f8475', NULL, 30, NULL, 1795876316, '购买考场植物学');
INSERT INTO `x2_user_expense` VALUES (8, '0020024bd46bef7c597f8475', 1, -1000, NULL, 1796555199, '管理员peadmin积分充值');
INSERT INTO `x2_user_expense` VALUES (9, '0025896gd42safx0001', NULL, 0, NULL, 1797435893, '购买课程PHPEMS LITE');
INSERT INTO `x2_user_expense` VALUES (10, '00000d69ad4e72d9e9801269', NULL, 0, NULL, 1797471062, '购买课程PHPEMS LITE');
INSERT INTO `x2_user_expense` VALUES (11, '00000d69ad4e72d9e9801269', 2, -1000, NULL, 1797519506, '管理员redrangon积分充值');
INSERT INTO `x2_user_expense` VALUES (12, '00000d69ad4e72d9e9801269', NULL, 30, NULL, 1797519523, '购买考场植物学');
INSERT INTO `x2_user_expense` VALUES (14, '0025896gd42safx0001', NULL, 0, 910, 1798595493, '购买课程Rust编程');
INSERT INTO `x2_user_expense` VALUES (15, '0025896gd42safx0001', NULL, 30, 880, 1798596049, '购买课程Rust编程');

-- ----------------------------
-- Table structure for x2_user_group
-- ----------------------------
DROP TABLE IF EXISTS `x2_user_group`;
CREATE TABLE `x2_user_group`  (
  `groupid` int NOT NULL AUTO_INCREMENT,
  `groupname` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '',
  `groupmoduleid` tinyint NOT NULL DEFAULT 0,
  `groupdescribe` tinytext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `groupright` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `groupmoduledefault` int NOT NULL DEFAULT 0,
  `groupdefault` int NOT NULL DEFAULT 0,
  PRIMARY KEY (`groupid`) USING BTREE,
  INDEX `groupname`(`groupname` ASC, `groupmoduleid` ASC) USING BTREE,
  INDEX `groupmoduledefault`(`groupmoduledefault` ASC) USING BTREE,
  INDEX `groupdefault`(`groupdefault` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 11 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_user_group
-- ----------------------------
INSERT INTO `x2_user_group` VALUES (1, '管理员', 1, '管理员', '', 1, 0);
INSERT INTO `x2_user_group` VALUES (8, '普通用户', 9, '普通用户', '', 0, 1);
INSERT INTO `x2_user_group` VALUES (9, '教师', 12, '教师', '', 0, 0);
INSERT INTO `x2_user_group` VALUES (10, '额外用户组', 0, '额外用户组', '', 0, 0);

-- ----------------------------
-- Table structure for x2_user_log
-- ----------------------------
DROP TABLE IF EXISTS `x2_user_log`;
CREATE TABLE `x2_user_log`  (
  `ulid` int NOT NULL AUTO_INCREMENT,
  `uluserid` int NULL DEFAULT NULL,
  `ulip` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  `ulclient` varchar(12) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  `ultime` int NULL DEFAULT NULL,
  PRIMARY KEY (`ulid`) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 230 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_user_log
-- ----------------------------

-- ----------------------------
-- Table structure for x2_user_money
-- ----------------------------
DROP TABLE IF EXISTS `x2_user_money`;
CREATE TABLE `x2_user_money`  (
  `umid` int NOT NULL AUTO_INCREMENT,
  `umpassport` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NULL DEFAULT NULL,
  `umamount` int UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`umid` DESC) USING BTREE,
  UNIQUE INDEX `umpassport`(`umpassport` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 4 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_user_money
-- ----------------------------
INSERT INTO `x2_user_money` VALUES (3, '00000d69ad4e72d9e9801269', 970);
INSERT INTO `x2_user_money` VALUES (2, '0020024bd46bef7c597f8475', 1940);
INSERT INTO `x2_user_money` VALUES (1, '0025896gd42safx0001', 880);

-- ----------------------------
-- Table structure for x2_user_rand_code
-- ----------------------------
DROP TABLE IF EXISTS `x2_user_rand_code`;
CREATE TABLE `x2_user_rand_code`  (
  `urcid` int NOT NULL AUTO_INCREMENT,
  `urctarget` varchar(72) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL,
  `urctype` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL,
  `urcsendtime` int NULL DEFAULT NULL,
  `urcstring` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL,
  PRIMARY KEY (`urcid`) USING BTREE,
  INDEX `urctarget`(`urctarget` ASC) USING BTREE,
  INDEX `urctype`(`urctype` ASC) USING BTREE,
  INDEX `urcsendtime`(`urcsendtime` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 8 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_user_rand_code
-- ----------------------------
INSERT INTO `x2_user_rand_code` VALUES (1, '278768688@qq.com', 'register', 1784906652, '874781');
INSERT INTO `x2_user_rand_code` VALUES (2, '278768688@qq.com', 'register', 1784906844, '606745');
INSERT INTO `x2_user_rand_code` VALUES (3, '278768688@qq.com', 'register', 1784906965, '709774');
INSERT INTO `x2_user_rand_code` VALUES (6, '958074@163.com', 'findpassword', 1788097351, '907558');

-- ----------------------------
-- Table structure for x2_user_teacher_scope
-- ----------------------------
DROP TABLE IF EXISTS `x2_user_teacher_scope`;
CREATE TABLE `x2_user_teacher_scope`  (
  `utsid` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `utsuserid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '教师用户ID',
  `utsscope` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL DEFAULT '' COMMENT '授权域：exam_subject/course_subject',
  `utssubjectid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '考试科目ID或课程科目ID',
  `utsoperatorid` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '授权管理员ID',
  `utscreatetime` int UNSIGNED NOT NULL DEFAULT 0 COMMENT '授权时间',
  PRIMARY KEY (`utsid`) USING BTREE,
  UNIQUE INDEX `uniq_user_teacher_scope`(`utsuserid` ASC, `utsscope` ASC, `utssubjectid` ASC) USING BTREE,
  INDEX `idx_user_teacher_scope_subject`(`utsscope` ASC, `utssubjectid` ASC) USING BTREE,
  INDEX `idx_user_teacher_scope_user`(`utsuserid` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 12 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci COMMENT = '教师课程/考试科目授权范围' ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of x2_user_teacher_scope
-- ----------------------------

-- ----------------------------
-- Table structure for x2_user_wxlogin
-- ----------------------------
DROP TABLE IF EXISTS `x2_user_wxlogin`;
CREATE TABLE `x2_user_wxlogin`  (
  `wxsid` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `wxinfo` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  `wxtime` int NOT NULL,
  `wxtoken` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci NOT NULL,
  PRIMARY KEY (`wxsid`) USING BTREE,
  INDEX `wxtime`(`wxtime` ASC) USING BTREE,
  INDEX `wxtoken`(`wxtoken` ASC) USING BTREE
) ENGINE = InnoDB CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_520_ci ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of x2_user_wxlogin
-- ----------------------------

SET FOREIGN_KEY_CHECKS = 1;
