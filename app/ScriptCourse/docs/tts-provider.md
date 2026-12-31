# 云 TTS 接入与更换服务商

本文说明脚本课程库的云端语音合成链路。第一版默认使用阿里云百炼 `qwen3-tts-flash`，后台入口：`index.php/scriptcourse/master/library/tts`。

## 1. 链路结构

```text
播放器 pe-script-course
  -> POST 合成接口（只传 scriptid / stepid / version，不传正文）
  -> ScriptCourseTtsService 从已发布 AST 取旁白
  -> Provider（阿里云 / 其他云服务商）
  -> 下载音频到 storage/attach/public/tts/{sha1}.wav
  -> 播放器按分片顺序播放，倍速用 playbackRate
```

- API Key 只存 `secret/scriptcourse/tts.php`，后台显示掩码，不下发前端。
- 缓存键由 `provider + endpoint + model + voice + language + 文本` 生成；同一段文字只合成一次。
- 合成失败、未配置、额度不足时，播放器自动退回浏览器 `speechSynthesis`，不阻断学习。

## 2. 阿里云配置

在阿里云百炼控制台创建 API Key，后台填写：

| 字段 | 默认值 | 说明 |
|---|---|---|
| 服务商 | `aliyun` | 当前已实现的服务商 |
| 接口地址 | `https://dashscope.aliyuncs.com/api/v1/services/aigc/multimodal-generation/generation` | 百炼非实时 TTS |
| 模型 | `qwen3-tts-flash` | 中文自然度与价格较均衡 |
| 音色 | `Cherry` | 可在控制台音色列表中选择其他音色 |
| 语种 | `Chinese` | 中文课件建议显式填写，效果优于 Auto |
| 单段字数 | `420` | 服务商单次输入上限为 600 字符，留余量 |
| 单步上限 | `3000` | 超过后回退浏览器朗读 |
| 月额度 | `500000` | 0 表示不限；超过后拒绝云端合成 |
| 每分钟上限 | `60` | 按账号限流，防止循环请求 |

请求体示例：

```json
{
  "model": "qwen3-tts-flash",
  "input": {
    "text": "要合成的文本",
    "voice": "Cherry",
    "language_type": "Chinese"
  }
}
```

返回的 `output.audio.url` 是临时地址，有效期 24 小时。插件会立即下载到本地缓存，不把临时地址给浏览器。

## 3. 更换云服务商

### 3.1 新增 Provider

1. 在 `app/ScriptCourse/Service/Tts/` 新建实现类，实现 `TtsProviderInterface`：

```php
public function key(): string;      // 配置中的 provider 值
public function label(): string;    // 后台展示名称
public function synthesize(string $text, array $config): array;
// 返回 ['url' => 临时音频URL, 'chars' => 实际字符数, 'requestId' => 请求ID]
```

2. 在 `ScriptCourseTtsService::provider()` 的 `match` 中注册新服务商。
3. 在 `ScriptCourseTtsConfig::providers()` 增加后台选项。
4. 在 `ScriptCourseTtsConfig::normalize()` 的 provider 白名单中放行。

### 3.2 配置字段

新服务商需要的字段优先复用现有字段；确实需要新增时：

1. 在 `ScriptCourseTtsConfig::defaults()` 加默认值。
2. 在 `normalize()` / `validate()` 加校验。
3. 在后台 `TtsSettings.tpl` 加输入项，并在 `tts-settings.js` 的 `collect()` / `fillForm()` 中映射。
4. 在 `docs/tts-provider.md` 更新说明。

### 3.3 注意服务商限制

- 单次文本上限：阿里云 Qwen TTS 为 600 字符，插件按 420 字分片。
- 音频格式：当前按返回的 `Content-Type` 识别 `wav` / `mp3`，保存在同一缓存目录。
- 临时 URL 有效期：必须由服务端下载落盘，不要让浏览器直接播放临时地址。
- 密钥地域：阿里云北京和新加坡的 API Key 不同，换地域要同时换 Key。
- 计费单位：多数服务商按字符计费，长旁白会分成多次请求；后台“本月合成”统计的是实际合成字符，不包含缓存命中。

## 4. 缓存与清理

- 缓存目录：`storage/attach/public/tts/`
- 文件命名：`{sha1(provider+endpoint+model+voice+language+text)}.wav` 或 `.mp3`
- 后台“清理音频缓存”只删除缓存文件，不修改配置和统计记录。
- 修改模型、音色或接口地址后，旧缓存仍保留；新配置会生成新缓存键。需要释放空间时手动清理。

## 5. 验收清单

1. 后台保存配置，确认 `secret/scriptcourse/tts.php` 已生成，API Key 显示掩码。
2. 点击“试听”，确认返回音频地址并能播放。
3. 前台课程/辅导首次朗读，确认显示“正在合成…”，音频播放正常。
4. 再次朗读同一步骤，确认命中缓存，后台“本月合成”字符数不增加。
5. 切换 0.8x / 1x / 1.2x，确认不重复请求合成。
6. 临时填错 API Key 或断网，确认自动回退浏览器朗读。
7. 清理缓存后再次朗读，确认重新生成。
