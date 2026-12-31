<?php

use PHPEMS\Lib\Core\ErrorPage;
use PHPEMS\Lib\Core\Request\RequestInterface;
use PHPEMS\Lib\Core\Request\RequestProvider;
use PHPEMS\Lib\Core\Router;
use PHPEMS\Lib\DataBase\DBProvider;
use PHPEMS\Lib\DI\DI;
use PHPEMS\Lib\Plugin\Hook\HookProvider;
use PHPEMS\Lib\Session\SessionProvider;
use PHPEMS\Lib\Tpl\TplProvider;
use PHPEMS\Lib\Utils\Style;

define("TIME",time());
define("SSL","OFF");
require_once(PEPATH."/vendor/autoload.php");
require_once (PEPATH."/boot/helpers.php");
ErrorPage::registerHandlers();
DI::bind(RequestInterface::class,function(){
    return DI(RequestProvider::class)->getInstance();
});
DI::bind('mysql.default',function(){
    return DBProvider::Create();
});
DI::bind('mysql.phpems',function(){
    return DBProvider::Create('phpems');
});
DI::bind('redis.default',function(){
    return DBProvider::CreateRedis();
});
DI::bind('tpl.default', function(){
    return TplProvider::Create();
});
DI::bind('style.default', function(){
    return new Style();
});
// 只固定 Session 配置并注册处理器，不启动会话；首次读写时才 session_start()
SessionProvider::init();
// 注册各模块声明的 Hook（插件停用时不加载），完成后冻结，运行期不再接受注册
HookProvider::boot();
Router::regFlow(['Init']);
Router::dispatch();
