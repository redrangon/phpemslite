<?php

namespace PHPEMS\Lib\Utils\Office\Xlsx;

/**
 * 一张工作表的运行时状态。
 *
 * 原先在 Writer::addSheet() 里用 `(object)array(...)` 承载，键对静态分析不可见。
 * 换成有明确属性的类后，Writer 里的 `$sheet->file_writer` 等访问都有类型。
 * 全部属性 public 且可写，与替代的 stdClass 用法完全兼容。
 */
class Sheet
{
    public function __construct(
        public string $filename,
        public string $sheetname,
        public string $xmlname,
        public Buffer $file_writer,
        public bool $auto_filter = false,
        public int $freeze_rows = 0,
        public int $freeze_columns = 0,
        public int $row_count = 0,
        public array $columns = [],
        public array $merge_cells = [],
        public int $max_cell_tag_start = 0,
        public int $max_cell_tag_end = 0,
        public bool $finalized = false,
    ) {}
}