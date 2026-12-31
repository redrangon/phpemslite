/**
 * 树形控件字段映射
 *
 * 后端分类、目录类接口统一返回 { id, title, children }
 * （见 app/Exam/Service/Model/ExamCategory::buildTree、content 分类树），
 * 而 Element Plus 的 el-tree / el-tree-select 默认读 label 字段，
 * 不显式配置就会出现"节点存在但没有文字"的空节点。
 *
 * 所有树形控件统一引用 TREE_PROPS，node-key 也统一用 'id'，与 value 保持一致。
 *
 * 用法（Options API 需要先在 data 里挂一份，模板不能直接读到模块作用域的常量）：
 *   import { TREE_PROPS } from '@/framework/utils/dataProps';
 *   data() { return { treeProps: TREE_PROPS } }
 *   <el-tree-select :props="treeProps" node-key="id" ... />
 */
export const TREE_PROPS = {
    value: 'id',
    label: 'title',
    children: 'children'
};