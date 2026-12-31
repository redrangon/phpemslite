# share —— 跨模块公用组件

本目录放**多个模块都要用**的 Vue 组件。只服务某一个模块的组件不要放这里，放到
`frontend/views/components/<模块名>/`（如 `components/master/` 是后台外壳、`components/mobile/` 是移动端外壳）。

## 目录约定

| 位置 | 用途 |
|---|---|
| `components/share/` | 公用组件（学员端、后台、移动端都可能引用） |
| `components/desktop/` | PC 前台专用 |
| `components/mobile/` | 移动端专用 |
| `components/master/` | 后台外壳专用（菜单、布局等） |

## 现有组件

### ScriptCoursePlayer（脚本课程播放器）

脚本课程（`course/v1` DSL）的通用播放器，后台预览试播与学员端学习共用同一个组件。

```vue
<ScriptCoursePlayer
  :courseid="0"
  :scriptid="18"
  :stageid="0"
  mode="preview"
  :start-step-id="''"
  @complete="onComplete"
  @progress="onProgress"
  @error="onError" />
```

| prop | 说明 |
|---|---|
| `courseid` / `stageid` | 走课程模块时的上下文；单独学习脚本课程时传 `0` |
| `scriptid` | 脚本 ID，必填 |
| `mode` | `study`（默认，记录进度、写学习轨迹）或 `preview`（后台试播，不记进度） |
| `startStepId` | 从指定步骤开始，通常来自上次进度 |

| 事件 | 载荷 |
|---|---|
| `complete` | `{ scriptid, version }` |
| `progress` | 进度对象（`stepNo`/`percent`/`mode` 等，见 `ProgressService::view`） |
| `error` | `{ errcode, message }`，如 `course.tts_not_ready` |

约定：

- **不渲染 Markdown**。`markdown`、`callout` 等块的 `html` 已由后端
  `RichTextSanitizer` 清洗，前端只 `v-html` 挂载，不要引入 markdown 库。
- **不判题**。`quiz` / `fill` 一律调服务端判题接口拿 `correct` / `explanation`，
  学员端数据里没有 `correct` 字段，正确项靠返回的 `correctOptionIds` 高亮。
- 样式分三层，都靠 `sc-` 前缀隔离（组件内 `<style>` **不带 scoped**）：
  - `scriptcourse/tokens.css` —— 设计变量宿主 `.scScope`、`.scBlock`、按钮、答题公共类；
  - `scriptcourse/player.css` —— 播放器骨架（头部 / 主体 / 底栏 / 状态 / 768px 断点）；
  - 各块组件自己的 `<style>` —— 只写本块样式，就近维护。
  - 单独使用某个块时，外面套一层 `.scScope` 即可拿到完整配色，不依赖播放器。
- 不依赖 Element Plus / Vant，两套 UI 框架下都能用。
- 块组件在 `scriptcourse/blocks/`，一种块一个文件，新增块类型时同时补
  `ScriptCourseValidator` 白名单与这里的分发。

#### 语音朗读与「本机朗读」兜底

`scriptcourse/browserTts.js` 封装浏览器 Web Speech API，只在**云端 TTS 不可用**时作为降级入口：

- 触发条件：接口返回 `course.tts_not_ready`（云端未开启或未配 Key），且后台开关
  「允许学员用本机语音朗读」（`ScriptCourseTtsConfig` 的 `browser_fallback`，默认开启）为真；
- 页面上必须写清是本机语音：按钮文案变「本机朗读」，提示条说明音色由设备决定；
- 检测不到中文语音包（`loadVoices()` 返回 false）时不进入降级，直接隐藏按钮并提示；
- 长文本按标点切段排队（单段上限 120 字），`speechSynthesis` 是全局单例——
  换步骤、卸载组件、开始播云端音频前都会 `stop()`；
- 不产生缓存、不计量服务端额度，也不要把它当课程配音用。