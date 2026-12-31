# 脚本课程 DSL 规范：`course/v1`

- 状态：规范冻结，实现已对齐
- 适用模块：`app/ScriptCourse`
- 主格式：YAML
- 交换格式：JSON（数据结构与 YAML 完全一致）
- 运行时 AST：不属于本规范，由插件编译产生，内部结构可调整
- 最近增量：新增 `table`、`flashcard`、`fill`、`attachment` 四类内容块，以及 `quiz.multiple` 多选题；`schema` 仍为 `course/v1`

本文中的“必须”“不得”是强制规则；“应当”“建议”是实现或编写课件时应遵循的规则。

## 1. 范围与非目标

本规范定义作者编写脚本课件时的数据格式、字段语义、导航规则、TTS 规则和校验边界。

本规范不定义：

- 课程模块的 `courseid`、`sclid`、发布状态和数据库字段；
- 播放器内部 AST 的字段结构；
- 服务端判题、学习进度持久化和权限模型；
- 跨场景条件分支、自由输入、拖拽题等交互题型；
- 任意 HTML、CSS、JavaScript 或第三方嵌入页面。

## 2. 文件与编码

1. 一个文件只能包含一个课件文档。
2. 文件编码必须是 UTF-8。
3. YAML 不得使用制表符缩进；多行 Markdown、代码、旁白应使用块标量 `|`。
4. 不得使用自定义 YAML 标签；不建议使用锚点和别名。
5. 源文件最大 2 MiB，场景最多 100 个，步骤最多 500 个，内容块最多 5000 个。
6. JSON 文件必须是一个对象，字段名和层级与 YAML 相同。

## 3. 标识与顺序

- `scene.id`、`step.id` 必须填写，且在整份文档内全局唯一。
- 标识只允许字母、数字、下划线、短横线，长度 1–64，例如 `scene-intro`、`step-welcome`。
- `block.id` 可选；`quiz`、`flashcard`、`fill` 块必须填写 `id`。
- 标识发布后应当保持稳定，不得回收或复用已删除的标识。
- 场景、步骤、内容块的数组顺序就是阅读顺序；不得依赖 YAML 映射的键顺序表达业务顺序。

## 4. 顶层结构

```yaml
schema: course/v1
meta: {}
scenes: []
```

| 字段 | 必填 | 说明 |
|---|---:|---|
| `schema` | 是 | 必须精确等于 `course/v1` |
| `meta` | 是 | 课件元信息对象 |
| `scenes` | 是 | 非空场景数组 |

未识别的普通字段应当给出 warning，不阻断保存；未识别的 `block.type` 必须报 error。

## 5. `meta`

| 字段 | 必填 | 类型/限制 | 说明 |
|---|---:|---|---|
| `title` | 是 | 字符串，≤160 字 | 课件标题 |
| `summary` | 否 | 字符串，≤255 字 | 课件简介 |
| `cover` | 否 | URL | 封面地址，允许 http/https 或站内相对路径 |
| `subjectid` | 否 | 非负整数 | 科目提示，不作为权限或归属依据 |
| `tags` | 否 | 字符串数组，单个 ≤30 字 | 检索标签；建议不超过 20 个 |
| `locale` | 否 | BCP 47 语言标签 | 默认 `zh-CN` |
| `level` | 否 | `beginner` / `intermediate` / `advanced` | 难度提示 |
| `estimatedMinutes` | 否 | 1–600 的整数 | 预计学习时长 |

`meta` 不得包含 `sclid`、`courseid`、发布状态、创建人等运行时字段。

## 6. `scene`

| 字段 | 必填 | 限制 | 说明 |
|---|---:|---|---|
| `id` | 是 | 全局唯一标识 | 场景标识 |
| `title` | 是 | ≤160 字 | 场景标题 |
| `summary` | 否 | ≤255 字 | 场景简介 |
| `steps` | 是 | 非空数组 | 场景内的步骤 |

场景按数组顺序播放；v1 不支持场景嵌套和条件场景。

## 7. `step`

| 字段 | 必填 | 限制 | 说明 |
|---|---:|---|---|
| `id` | 是 | 全局唯一标识 | 步骤标识 |
| `title` | 是 | ≤160 字 | 步骤标题 |
| `summary` | 否 | ≤255 字 | 步骤摘要，可用于目录和辅助信息 |
| `narration` | 否 | 纯文本，≤5000 字 | TTS 专用旁白；存在时优先于正文自动抽取 |
| `blocks` | 是 | 非空数组 | 内容块 |
| `next` | 否 | 同场景步骤 id | 向前跳转覆盖，见第 9 节 |

`narration` 不写屏幕排版用的 Markdown，也不使用 SSML；它应当是可以直接朗读的完整口语文本。

## 8. 内容块

### 8.1 通用字段

| 字段 | 必填 | 说明 |
|---|---:|---|
| `type` | 是 | 必须是下方白名单中的值 |
| `id` | 视类型 | 交互块和 quiz 必须稳定；其他块可选 |

v1 允许的 `type`：

`markdown`、`image`、`video`、`audio`、`quiz`、`callout`、`code`、`divider`、`table`、`flashcard`、`fill`、`attachment`。

不得使用 `html`、`iframe`、`script`、`style` 等类型；作者不得通过字段注入原始 HTML、CSS 或 JavaScript。

### 8.2 `markdown`

| 字段 | 必填 | 限制 |
|---|---:|---|
| `content` | 是 | ≤50000 字 |

内容按服务端 Markdown 渲染并经过 HTML 白名单清洗。支持标题、段落、强调、列表、链接、引用等常规语法；公式、代码和命令请使用 `code` 内容块，不要依赖 Markdown 代码围栏或原始 HTML。

### 8.3 `image`

| 字段 | 必填 | 限制 |
|---|---:|---|
| `src` | 是 | http/https 或站内相对 URL |
| `alt` | 是 | ≤300 字，描述图片内容 |
| `caption` | 否 | ≤255 字，显示在图片下方 |

`alt` 是必填字段，不得只写“图片”或留空。

### 8.4 `video`

| 字段 | 必填 | 限制 |
|---|---:|---|
| `src` | 是 | http/https 或站内相对 URL |
| `poster` | 否 | http/https 或站内相对 URL |
| `title` | 否 | ≤160 字 |

视频只做播放，不自动执行脚本或跳转。

### 8.5 `audio`

| 字段 | 必填 | 限制 |
|---|---:|---|
| `src` | 是 | http/https 或站内相对 URL |
| `title` | 否 | ≤160 字 |
| `transcript` | 否 | ≤50000 字，纯文本或 Markdown 文本 |

`transcript` 用于无障碍阅读和搜索，不替代 `audio.src`。

### 8.6 `quiz`

| 字段 | 必填 | 限制 |
|---|---:|---|
| `id` | 是 | 全局唯一标识；用于答题状态 |
| `question` | 是 | ≤1000 字 |
| `options` | 是 | 2–8 个选项对象 |
| `multiple` | 否 | 布尔值，默认 `false`；为 `true` 时表示多选题 |
| `answer` | 是 | 单选：某个选项的 `id`；多选：2–8 个唯一选项 `id` 的数组 |
| `explanation` | 否 | ≤2000 字，纯文本 |

选项对象：

```yaml
options:
  - id: fixed-text
    text: 一段固定文字
  - id: named-storage
    text: 一个有名字的存储位置
answer: named-storage
```

多选题示例：

```yaml
type: quiz
id: quiz-risk-points
question: 以下哪些属于需要优先上报的风险？
multiple: true
options:
  - id: wet-floor
    text: 地面有积水
  - id: normal-light
    text: 照明正常
  - id: blocked-exit
    text: 安全出口被货物挡住
  - id: no-sign
    text: 临时施工没有警示牌
answer:
  - wet-floor
  - blocked-exit
  - no-sign
explanation: 正确答案是三项；少选、多选错误项都判错。
```

选项 `id` 在本题内唯一，规则与步骤 id 相同；`text` 非空且 ≤500 字。选项顺序可以调整，答案以 `answer` 指向的 id 为准，不得使用选项下标。

多选题判定规则：

1. 提交的选项集合必须与 `answer` 集合完全一致。
2. 少选、漏选、多选错误项、只选中部分正确项，均判错。
3. 不做部分得分，不提示“答对一半”。
4. `multiple: true` 时只支持对象选项，不支持 legacy 字符串选项。
5. 单选题保持原行为；`multiple` 省略或为 `false` 时按单选处理。

兼容说明：为读取早期课件，实现可以继续接受“字符串数组 + 整数 `answer`”的旧格式，但该格式属于 legacy，不得用于新课件；保存时应当给出迁移 warning，并逐步转换为对象形式。多选不得使用该 legacy 格式。

### 8.7 `callout`

| 字段 | 必填 | 限制 |
|---|---:|---|
| `variant` | 否 | `info` / `warning` / `success` / `danger`，默认 `info` |
| `title` | 否 | ≤160 字 |
| `content` | 是 | ≤50000 字，Markdown |

### 8.8 `code`

| 字段 | 必填 | 限制 |
|---|---:|---|
| `language` | 否 | ≤24 字，默认 `text`，例如 `php`、`python`、`javascript` |
| `content` | 是 | ≤30000 字 |

代码块只展示，不执行。不得把可执行脚本、密钥或隐私数据写入课件源文件。

### 8.9 `divider`

无业务字段，仅允许可选 `id`。

### 8.10 `table`

| 字段 | 必填 | 限制 |
|---|---:|---|
| `headers` | 是 | 1–6 个非空表头，单个 ≤160 字 |
| `rows` | 是 | 1–30 行；每行列数与表头一致 |
| `caption` | 否 | ≤255 字，显示在表格上方 |

单元格必须是字符串、数字或布尔值，按纯文本显示，单个单元格 ≤500 字；不支持合并单元格、嵌套表格和单元格内 Markdown。窄屏下表格应横向滚动，不得挤压页面。

```yaml
type: table
caption: 常见变量类型
headers: [类型, 示例, 说明]
rows:
  - [整数, 1, 没有小数部分]
  - [字符串, "hello", 需要用引号包裹]
```

### 8.11 `flashcard`

| 字段 | 必填 | 限制 |
|---|---:|---|
| `id` | 是 | 全局唯一标识；用于翻面状态 |
| `front` | 是 | ≤1000 字，卡片正面 |
| `back` | 是 | ≤1000 字，卡片背面 |
| `hint` | 否 | ≤300 字，翻面前显示的提示 |

`front`、`back` 按纯文本显示，保留换行；不渲染 Markdown。一个 `flashcard` 块只包含一张卡片，多张卡片请使用多个块。翻面行为由播放器本地完成，不写入 DSL。

### 8.12 `fill`

| 字段 | 必填 | 限制 |
|---|---:|---|
| `id` | 是 | 全局唯一标识；用于填写和判题状态 |
| `question` | 是 | ≤1000 字 |
| `answers` | 是 | 1–6 个可接受答案，单个 ≤200 字 |
| `caseSensitive` | 否 | 布尔值，默认 `false` |
| `placeholder` | 否 | ≤120 字 |
| `explanation` | 否 | ≤2000 字，答完后显示 |

判定规则：

1. 用户输入和答案都先去除首尾空白，并把连续空白折叠为一个空格。
2. `caseSensitive` 为 `false` 时忽略 ASCII 字母大小写；为 `true` 时严格比较大小写。
3. 不忽略标点、全半角差异和同义表达；需要兼容多种写法时，把可接受写法全部列入 `answers`。
4. `answers` 按上述规则去重；重复答案属于 error。
5. 空输入不得提交。

```yaml
type: fill
id: fill-variable-name
question: 用来保存一段可变数据的“有名字的盒子”叫什么？
answers:
  - 变量
  - variable
caseSensitive: false
placeholder: 填写一个词
explanation: 变量是数据的命名存储位置。
```

安全边界：`answers` 属于作者字段。面向学员的播放数据不得直接下发答案；正式判题必须由服务端完成。当前管理员试播阶段暂由播放器本地判定。

### 8.13 `attachment`

| 字段 | 必填 | 限制 |
|---|---:|---|
| `src` | 是 | http/https 或站内相对 URL |
| `title` | 是 | ≤160 字 |
| `description` | 否 | ≤500 字 |

附件以链接卡片展示，点击后在新窗口打开或下载；不内嵌渲染，不执行文件内容，也不支持上传。附件地址必须指向可公开访问或站内受控资源，不得使用 `javascript:`、`data:` 或本地文件路径。

```yaml
type: attachment
src: ./resources/files/variable-cheatsheet.pdf
title: 变量速查表
description: 一页纸总结变量命名和常见类型。
```

示例中的附件路径是占位地址，部署时需要替换为真实存在的资源；播放器不会校验文件是否可下载。

## 9. 导航与完成

1. 默认阅读顺序：先按 `scenes` 数组顺序，再按每个场景内 `steps` 数组顺序。
2. 一个场景的最后一步之后，自动进入下一个场景的第一步。
3. 最后一个场景的最后一步之后，课程结束。
4. `next` 是可选覆盖项，只允许指向**同一场景内、位于当前步骤之后**的步骤。
5. `next` 不得指向自身、不得指向其他场景、不得回退到更早步骤。
6. 最后一个步骤不得填写 `next`。
7. v1 不支持跨场景分支、条件跳转和循环；这些能力留给 `course/v2` 的显式流程结构。

完成语义：

- 用户到达最后一步并触发完成操作后，播放器发出 `pe-script-complete`。
- 完成事件至少包含 `courseid`、`scriptid`、`version`、`sceneId`、`stepId`、`percent`。
- 中途跳转不改变“最后一步完成即课程完成”的口径。

## 10. TTS 与旁白

1. `step.narration` 存在且非空时，TTS 必须只朗读该文本，不再自动拼接步骤标题和正文。
2. `narration` 不存在时，回退到自动抽取：步骤标题、`markdown`、`callout`、`image` 的 `alt`/`caption` 可以进入朗读文本。
3. `code`、`quiz` 选项、`table`、`flashcard`、`fill`、`attachment` 和资源 URL 默认不进入自动朗读文本；需要朗读时由作者填写 `narration`。
4. `narration` 不使用 SSML；语速、音色、是否自动播放属于播放器设置，不写入 DSL。
5. 浏览器 `speechSynthesis` 的语音质量、可用语言和离线行为由运行环境决定，规范不承诺统一音色。

## 11. 校验与错误

校验结果分为 error 和 warning：

- error：阻止保存/发布，必须修复。
- warning：允许保存/发布，但应当提示作者；未知字段、legacy quiz、缺少摘要等属于 warning。
- 未知 `block.type` 属于 error。

错误项至少包含：

```json
{
  "path": "scenes[0].steps[1].blocks[0].answer",
  "message": "answer 必须是选项 id"
}
```

常见 error：

- `schema` 不是 `course/v1`；
- 缺少 `meta.title` 或 `scenes`；
- 场景/步骤 id 缺失、重复或格式非法；
- 步骤没有内容块；
- `next` 指向不存在、非当前场景或非后续步骤；
- quiz 选项数量不在 2–8、选项 id 重复、`answer` 不匹配；
- 多选题 `multiple` 不是布尔值、`answer` 不是数组、正确项少于 2 个、正确项重复或指向不存在的选项；
- `fill` 的 `answers` 为空、超过 6 项、重复或为空字符串；
- `flashcard` 缺少 `front`/`back`，或表格行列不一致；
- 资源 URL 非法；
- 内容块类型不在白名单。

## 12. 安全边界

1. Markdown 必须经过服务端清洗，禁止脚本、事件属性、危险标签和危险 URL。
2. 媒体地址只允许 http/https 或站内相对路径；不得使用 `javascript:`、`data:` 大对象或本地文件路径。
3. YAML/JSON 解析只生成数组和标量，不得实例化对象、执行代码或解析自定义标签。
4. `quiz.answer`、`quiz.answerIds`、`fill.answers` 属于作者字段，不得在学员答题前下发；面向学员的播放数据必须由后端裁剪答案，并在服务端判题。
5. `narration`、`transcript` 与普通正文同样属于不可信输入，输出前必须清洗。

## 13. 版本与兼容

- `course/v1` 是主版本，必须精确匹配。
- v1.x 只允许新增可选字段、增加 warning、增加新内容块类型，不得改变既有必填字段、导航语义和完成语义。
- 删除字段、改变字段含义、引入跨场景分支等破坏性变更必须发布 `course/v2`，并提供迁移说明。
- 插件发布版本 `sclversion`、数据库 `sclid` 与 DSL 的 `schema` 是三个不同概念，不得混用。
- JSON 与 YAML 共用同一套校验规则；不得出现只在一种格式下可用的字段。

## 14. 示例

- 最小完整示例：`Resources/examples/course-v1-canonical.yaml`
- 全内容块示例：`Resources/examples/course-v1-blocks.yaml`
- 新增内容块示例：`Resources/examples/course-v1-advanced.yaml`

早期 `Resources/examples/basic-course.yaml` 使用旧的字符串选项和整数答案，仅作为兼容性样例保留，不作为新课件模板。

## 15. 实现状态

| 组件 | 状态 |
|---|---|
| 校验器 `next` | 已限制为同场景、向后的步骤；最后一步不可填写 `next` |
| 校验器 quiz | 支持对象选项、稳定选项 id、单选题字符串答案和 `multiple` 多选数组；legacy 字符串选项仍可读取，保存时给出迁移 warning |
| 校验器 `narration` | 已识别，校验类型和 5000 字长度上限 |
| 校验器图片 | `alt` 已设为必填 |
| 校验器未知字段 | 输出 warning；未知 `block.type` 继续 error |
| 编译器 quiz | 输出 `multiple`、`optionItems[id,no,text,correct]`、单选 `answer`/`answerId` 和多选 `answerIds` |
| 编译器步骤 | 已输出 `narration` |
| 编译器 `meta` | 已输出 `locale`、`level`、`estimatedMinutes` |
| 播放器 TTS | 有 `narration` 时只读旁白；无旁白时跳过代码、quiz 选项和媒体标题 |
| 播放器 quiz | 单选保持原行为；多选支持勾选/取消、全对才判对，提交后高亮全部正确项和错误选中项 |
| 服务端判题 | 单选按选项 id 判定；多选按集合完全匹配判定，不做部分得分；答案在提交后才返回 |
| 学习版数据 | 已移除 `answer`、`answerId`、`answerIds`、`explanation` 和 `optionItems.correct`，保留 `multiple` |
| 校验器 `table` | 已校验表头、行列数、单元格长度和说明长度 |
| 校验器 `flashcard` | 已校验稳定 id、正面/背面和提示 |
| 校验器 `fill` | 已校验稳定 id、答案数量、去重、大小写开关和说明 |
| 校验器 `attachment` | 已校验 URL、标题和说明 |
| 编译器新块 | 已输出 `table`、`flashcard`、`fill`、`attachment`，附件纳入资源清单 |
| 播放器新块 | 已支持表格横向滚动、翻卡、填空判题和附件链接 |
| 后台保存 | 返回并在编辑抽屉展示 warnings，不阻断保存 |
| 后台预览 | 预览页顶部嵌入 `pe-script-course`，草稿也可实际翻页、答题和试听 TTS |
| 数据迁移 | `sclid=1` 已迁移为规范对象选项并发布 v3 |
| 测试 | 已覆盖单选、多选、legacy 兼容、导航边界、`narration`、对象选项编译，以及四类新增内容块的正反例 |

当前管理员试用阶段仍可在预览页本地答题；正式学员端按 `multiple` 走服务端集合判题，答案和解析在提交后才返回。
