<?php

namespace PHPEMS\Lib\Config\Site;

use PHPEMS\Lib\Config\Config;

class Attach extends Config
{
    public array $config = [
        'default' => [
            'privateSavePath' => PEPATH . '/storage/attach/private',
            'publicSavePath' => PEPATH . '/storage/attach/public',
            'convertSavePath' => PEPATH . '/storage/attach/convert',

            // 各级别上传策略（唯一数据源：上传校验与下载输出都以此为准）
            'scopes' => [
                'public' => [
                    'maxSize' => 67108864, // 64MB，略高于 php.ini 的 50M 上限
                    'mimes' => [
                        'image/jpeg',
                        'image/png',
                        'image/gif',
                        'application/pdf',
                        'text/plain',
                        'application/zip',
                        'application/vnd.rar',
                        'application/json',
                        'video/mp4',
                        // HLS 课件：m3u8 播放列表 + ts 分片（小资源可由运维 FTP 上传后直链）
                        'application/vnd.apple.mpegurl',
                        'application/x-mpegURL',
                        'video/mp2t',
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    ],
                ],
                'private' => [
                    'maxSize' => 10485760, // 10MB
                    'mimes' => [
                        'image/jpeg',
                        'image/png',
                        'application/pdf',
                        // 不含 application/msword：.doc 可携带 VBA 宏
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    ],
                ],
            ],

            // MIME => 落盘扩展名（防 .jpg.php 类扩展名欺骗）
            'extensions' => [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/gif' => 'gif',
                'application/pdf' => 'pdf',
                'application/json' => 'json',
                'text/plain' => 'txt',
                'application/zip' => 'zip',
                'application/vnd.rar' => 'rar',
                'video/mp4' => 'mp4',
                'application/vnd.apple.mpegurl' => 'm3u8',
                'application/x-mpegURL' => 'm3u8',
                'video/mp2t' => 'ts',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            ],

            // 扩展名别名
            'aliases' => ['jpeg' => 'jpg'],

            // 可内联输出（直接给原 MIME）的类型，其余统一 octet-stream
            'inlineMimes' => [
                'image/jpeg',
                'image/png',
                'image/gif',
                'application/pdf',
                // 视频课件必须按真实 MIME 输出，否则浏览器拒绝播放 / VHS 拉不到分片
                'video/mp4',
                'application/vnd.apple.mpegurl',
                'application/x-mpegURL',
                'video/mp2t',
            ],

            // 下载流式输出分块大小（字节）
            'chunkSize' => 8192,
        ],
    ];
}