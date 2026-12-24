<?php
/* "additional": ["seo_full"] and the older ["seo"]. Usage: php tests/seo_full_test.php */
require __DIR__ . '/../src/Class/index.php';

use Puneetxp\CompilePhp\Class\index;

$failed = 0;
$columns = function (array $additional): array {
    $model = ['name' => 'page', 'table' => 'pages', 'enable' => 1, 'additional' => $additional, 'data' => [['name' => 'heading', 'mysql_data' => 'varchar(255)', 'datatype' => 'string']]];
    return array_column(index::table_set($model, [$model])->table['data'], 'name');
};
$check = function (string $name, array $expected, array $got) use (&$failed): void {
    $failed += $expected === $got ? 0 : 1;
    echo ($expected === $got ? 'PASS' : 'FAIL') . " | $name | " . json_encode($got) . "\n";
};
$start = ['id', 'created_at', 'updated_at', 'enable'];
$full = ['meta_title', 'meta_description', 'meta_image', 'canonical', 'noindex', 'json_ld'];
$check('seo_full stands behind the own columns', [...$start, 'slug', 'heading', ...$full], $columns(['seo_full', 'slug']));
$check('seo is unchanged', [...$start, 'title', 'seo_description', 'slug', 'heading'], $columns(['seo', 'slug']));
$check('neither', [...$start, 'heading'], $columns([]));
exit($failed ? 1 : 0);
