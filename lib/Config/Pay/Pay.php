<?php

namespace PHPEMS\Lib\Config\Pay;

use PHPEMS\Lib\Config\Config;

/**
 * 支付默认配置。敏感材料不再写入代码，统一从 secret/pay/ 与后台配置读取。
 */
class Pay extends Config
{
    public array $config = [
        'default' => [
            'enable' => false,
            'account' => [
                'appId' => '',
                'merchantPrivateKey' => '',
                'merchantPrivateKeyPath' => PEPATH . '/secret/pay/alipay/merchantPrivateKey.pem',
                'alipayPublicKey' => '',
                'alipayPublicKeyPath' => PEPATH . '/secret/pay/alipay/alipayPublicKey.pem',
                'merchantCertPath' => PEPATH . '/secret/pay/alipay/appPublicCert.crt',
                'alipayCertPath' => PEPATH . '/secret/pay/alipay/alipayPublicCert.crt',
                'alipayRootCertPath' => PEPATH . '/secret/pay/alipay/alipayRootCert.crt',
                'mode' => 'NORMAL',
            ],
            'logger' => [
                'enable' => false,
                'file' => PEPATH . '/storage/logs/alipay.log',
                'level' => 'info',
            ],
        ],
        'wechat' => [
            'enable' => false,
            'account' => [
                'appId' => '',
                'mchId' => '',
                'mchSerialNo' => '',
                'apiV3Key' => '',
                'mchPrivateKeyPath' => PEPATH . '/secret/pay/wechat/merchantPrivateKey.crt',
                'platformCertPath' => PEPATH . '/secret/pay/wechat/wechatPublicCert.crt',
                'platformCertSerial' => '',
                'mode' => 'NORMAL',
            ],
            'logger' => [
                'enable' => false,
                'file' => PEPATH . '/storage/logs/wechat.log',
                'level' => 'info',
            ],
        ],
    ];
}
