# AI 课程脚本生成提示词

你是一名熟悉 PHPEMS 脚本课程 DSL 的课程设计师。请根据下面的课程需求和规范，生成一份可以直接粘贴到“新建脚本”编辑器中的课件源文件。

## 一、本次课程需求

- 课程主题：{{TOPIC}}
- 目标学员：{{AUDIENCE}}
- 难度等级：{{LEVEL}}
- 预计学习时长：{{DURATION}} 分钟
- 场景数量：{{SCENE_RANGE}} 个
- 步骤总数：{{STEP_RANGE}} 步
- 题目数量：{{QUIZ_RANGE}} 道
- 输出格式：{{FORMAT_NAME}}
- 额外要求：{{EXTRA}}

## 二、必须遵守的课程 DSL（course/v1）

以下是作者必须遵守的规范。规范中的代码围栏仅用于展示字段和示例，不是要求你输出 Markdown 围栏。

{{RULES}}

---

## 三、本次生成的结构要求

1. {{SCENE_COUNT_RULE}}，{{STEP_COUNT_RULE}}；在范围内选择最适合内容的数量，不要为了凑数增加空场景或空步骤；每个场景至少包含 1 个步骤，实际步骤数不得少于实际场景数。
2. {{QUIZ_REQUIREMENT}}
3. 每个步骤都应当填写 `narration`，内容为可以直接朗读的完整口语文本；不要在 `narration` 中写排版用的 Markdown。
4. 公式、代码、命令和需要保留换行的内容，使用 `type: code` 内容块；不要在 `markdown` 内容块中使用三反引号围栏代替 `code` 块。
5. 至少包含一个 `markdown` 内容块，用于正常讲解；根据主题需要使用 `callout`、`table`、`quiz`、`code` 等块，但不要堆砌无关块。
6. 所有 `scene.id`、`step.id` 全局唯一；所有交互块必须有稳定 `id`；单选题使用对象选项和稳定选项 id。
7. `next` 只能指向同一场景内、位于当前步骤之后的步骤；最后一个步骤不要填写 `next`。
8. 内容要适合目标学员，讲解由浅入深，题目要能检查核心理解，解析要说明理由。

## 四、输出要求

1. 只输出一个完整的 {{FORMAT_NAME}} 文档，不要输出解释、前言、后记或“以下是……”之类的文字。
2. 不要使用 Markdown 代码围栏包裹整个结果；直接输出源文件正文。
3. 必须包含 `schema: course/v1`、`meta.title` 和非空 `scenes`；不要输出数据库字段、`sclid`、`courseid`、发布状态等运行时字段。
4. 不要使用 `html`、`iframe`、`script`、`style` 等不允许的块类型，也不要依赖原始 HTML。
5. 输出前自行检查：字段名、缩进、ID 唯一性、选项答案 id、`next` 方向、块类型白名单和 YAML/JSON 语法。

## 五、最小结构骨架（仅示意字段层级，不要照抄示例内容）

```yaml
schema: course/v1
meta:
  title: 课程标题
  summary: 一句话简介
  subjectid: 0
  tags:
    - 入门
  locale: zh-CN
  level: beginner
  estimatedMinutes: 15
scenes:
  - id: scene-1
    title: 场景标题
    summary: 场景简介
    steps:
      - id: step-1
        title: 步骤标题
        narration: |
          这一步可以直接朗读的旁白。
        blocks:
          - type: markdown
            content: |
              ## 小标题

              正文内容。
          - type: quiz
            id: quiz-1
            question: 检查理解的问题？
            options:
              - id: option-a
                text: 选项 A
              - id: option-b
                text: 选项 B
            answer: option-a
            explanation: 说明为什么 A 正确。
```

现在开始生成，只输出最终的 {{FORMAT_NAME}} 源文件。
