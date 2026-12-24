<?php

namespace Puneetxp\CompilePhp\Class;

class index {

    static function interface_set($table) {
        $x = [];
        foreach ($table['data'] as $item) {
            // Map database types to TypeScript types
            $tsType = match($item['datatype']) {
                'json' => 'any',
                'array' => 'string[]',
                'vector' => 'number[]',
                default => $item['datatype']
            };

            if (isset($item['sql_attribute']) && (str_contains($item['sql_attribute'], 'NOT NULL') || str_contains($item['sql_attribute'], 'PRIMARY') || str_contains($item['sql_attribute'], 'UNIQUE'))) {
                $x[] = $item['name'] . ': ' . $tsType;
            } else {
                $x[] = $item['name'] . ': ' . $tsType . ' | null';
            }
        }
        return "export interface " . ucfirst($table['name']) . " {
   " . implode(',
   ', $x) . '
}';
    }

    static function php_wrapper($data) {
        return '<?php ' . $data . '?> ';
    }

    static function php_w($data) {
        return "<?php\n" . $data;
    }

    static function class_wrapper($name, $data) {
        return ' class ' . $name . ' {' . $data . '} ';
    }

    static function unique_multidim_array($array, $key) {
        $temp_array = array();
        $i = 0;
        $key_array = array();

        foreach ($array as $val) {
            if (!in_array($val[$key], $key_array)) {
                $key_array[$i] = $val[$key];
                $temp_array[$i] = $val;
            }
            $i++;
        }
        return $temp_array;
    }

    static function fopen_dir($link) {
        $filename = $link;
        $dirname = dirname($filename);
        if (!is_dir($dirname)) {
            mkdir($dirname, 0755, true);
        }
        return fopen($filename, 'w');
    }

    static function createfile($dir, $string) {
        fwrite(index::fopen_dir($dir), $string);
    }

    public static function copyfile($from, $to) {
        fwrite(index::fopen_dir($to), file_get_contents($from));
    }

    static function scanfullfolder($dir) {
        $x = [];
        if (is_dir($dir)) {
            $d = scandir($dir);
            for ($i = 2; $i < count($d); $i++) {
                if (is_file("$dir/$d[$i]")) {
                    array_push($x, "$dir/$d[$i]");
                } else {
                    $x = [...$x, ...index::scanfullfolder("$dir/$d[$i]")];
                }
            }
        }
        return $x;
    }

    public $table = [];

    /**
     * The columns of "additional": ["seo_full"], for a model whose records have a public page. They
     * stand behind the model's own columns. "seo" (title and seo_description only) stays as it was,
     * for the sites that use it; a model takes one of the two.
     */
    public const SEO_FULL = [
        ['name' => 'meta_title', 'mysql_data' => 'varchar(255)', 'datatype' => 'string', 'default' => 'NULL'],
        ['name' => 'meta_description', 'mysql_data' => 'text', 'datatype' => 'string', 'default' => 'NULL'],
        // Address of the picture shown when the page is shared (og:image).
        ['name' => 'meta_image', 'mysql_data' => 'varchar(255)', 'datatype' => 'string', 'default' => 'NULL'],
        ['name' => 'canonical', 'mysql_data' => 'varchar(255)', 'datatype' => 'string', 'default' => 'NULL'],
        ['name' => 'noindex', 'mysql_data' => 'TINYINT(1)', 'datatype' => 'number', 'default' => '0'],
        // schema.org data of the page, as JSON text.
        ['name' => 'json_ld', 'mysql_data' => 'json', 'datatype' => 'string', 'default' => 'NULL'],
    ];

    /**
     * A crud entry is either letters (["c","r"]) or an object ({ "can": ["c","r"], "under": "book" }).
     * Returns the same crud block with every entry reduced to its letters.
     */
    public static function crudLetters(array $crud): array {
        $letters = fn($entry) => is_array($entry) && !array_is_list($entry) ? ($entry['can'] ?? []) : $entry;
        foreach ($crud as $audience => $entry) {
            if ($audience === 'roles' && is_array($entry)) {
                $crud['roles'] = array_map($letters, $entry);
            } else {
                $crud[$audience] = $letters($entry);
            }
        }
        return $crud;
    }

    public function __construct(private $rawtable, private $all) {
        $this->table["name"] = $this->rawtable['name'];
        $this->table["table"] = $this->rawtable['table'];
        if (isset($rawtable['type'])) {
            $this->table["type"] = $this->rawtable['type'];
        }
        if (isset($rawtable['crud'])) {
            // "access" keeps each entry as written ({ "can", "owner", "under" } or a list);
            // "crud" is letters only, so every generator keeps reading it as before.
            $this->table["access"] = $this->rawtable['crud'];
            $this->table["crud"] = index::crudLetters($this->rawtable['crud']);
        }
        if (isset($rawtable['index'])) {
            $this->table["index"] = $this->rawtable['index'];
        }
        if (isset($rawtable['unique'])) {
            $this->table["unique"] = $this->rawtable['unique'];
        }
        $this->table["data"] = [];
    }

    public function defaultsetup($default) {
        if (in_array('id', $default)) {
            $this->table["data"][] = ['name' => 'id', 'mysql_data' => 'bigint', 'datatype' => 'number', 'fillable' => "false", 'sql_attribute' => 'UNSIGNED PRIMARY KEY AUTO_INCREMENT'];
        }
        if (in_array('created_at', $default)) {
            $this->table["data"][] = ['name' => 'created_at', 'mysql_data' => 'timestamp', 'datatype' => 'Date', 'fillable' => "false", 'sql_attribute' => 'DEFAULT CURRENT_TIMESTAMP NOT NULL'];
        }
        if (in_array('updated_at', $default)) {
            $this->table["data"][] = ['name' => 'updated_at', 'mysql_data' => 'timestamp', 'datatype' => 'Date', 'fillable' => "false", 'sql_attribute' => 'DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP NOT NULL'];
        }
        return $this;
    }

    public function addional_default() {
        isset($this->rawtable['enable']) ?
                        $this->table["data"][] = ['name' => 'enable', 'mysql_data' => 'TINYINT(1)', 'datatype' => 'number', 'default' => 1] : '';
        if (isset($this->rawtable["additional"])) {
            foreach ($this->rawtable["additional"] as $item) {
                switch ($item) {
                    case "slug":
                        $this->table["data"][] = ['name' => 'slug', 'mysql_data' => 'VARCHAR(255)', 'datatype' => 'string', 'sql_attribute' => ' NOT NULL '];
                        break;
                    case "seo":
                        $this->table["data"][] = ['name' => 'title', 'mysql_data' => 'VARCHAR(255)', 'datatype' => 'string', 'default' => 'NULL'];
                        $this->table["data"][] = ['name' => 'seo_description', 'mysql_data' => 'longtext', 'datatype' => 'string', 'default' => 'NULL'];
                        break;
                    case "delete":
                        $this->table["data"][] = ['name' => 'deleted_at', 'mysql_data' => 'TIMESTAMP', 'datatype' => 'Date', 'default' => 'NULL'];
                        break;
                }
            }
        }
        return $this;
    }

    public static function table_set($table, $all) {
        return (new static($table, $all))->defaultsetup(isset($table["default"]) ? $table["default"] : ['id', 'created_at', 'updated_at'])->addional_default()->importdata()->relation();
    }

    public function importdata() {
        if (isset($this->rawtable['data']) && count($this->rawtable["data"])) {
            $this->table["data"] = array_merge($this->table["data"], $this->rawtable["data"]);
        }
        if (in_array("seo_full", $this->rawtable["additional"] ?? [], true)) {
            $this->table["data"] = array_merge($this->table["data"], self::SEO_FULL);
        }
        return $this;
    }

    public function relation() {
        // Support both 'relation' and 'relations' keys for backward compatibility
        $relationKey = isset($this->rawtable['relations']) ? 'relations' : 'relation';

        if (isset($this->rawtable[$relationKey])) {
            foreach ($this->rawtable[$relationKey] as $relName => $relation) {
                // Object form: "buyer": {"name": "buyer_id", "table": "users", "key": "id"} — here
                // "name" is the FK column, not a model name, so it must not go through the lookup below.
                if (is_array($relation) && isset($relation['table'])) {
                    $this->explicitRelation(is_string($relName) ? $relName : null, $relation);
                    continue;
                }
                $modelName = is_array($relation) ? $relation['name'] : $relation;
                $r = array_search($modelName, array_column($this->all, 'name'));
                if ($r === false) {
                    // Without this guard $this->all[false] silently resolves to the first model.
                    echo "Warning: {$this->rawtable['name']} relates to unknown model '$modelName', skipping\n";
                    continue;
                }
                $rx = ['table' => $this->all[$r]['table'], 'callback' => $this->all[$r]['name'], 'name' => isset($relation['alias']) ? $relation['alias'] : $this->all[$r]['name'] . '_id', 'key' => 'id'];
                $this->table["data"][] = [
                    'name' => isset($relation['alias']) ? $relation['alias'] : $this->all[$r]['name'] . '_id',
                    'mysql_data' => 'bigint UNSIGNED',
                    'datatype' => 'number',
                    ...(isset($relation["default"]) ? ["default" => $relation["default"]] : []),
                    ...(isset($relation["sql_attribute"]) ? ["sql_attribute" => $relation["sql_attribute"]] : []),
                    ...$this->onDelete($relation),
                    'relations' => [isset($relation['alias']) ? str_replace("_id", "", $relation['alias']) : $this->all[$r]['name'] => $rx]
                ];
                $this->table['relations'][isset($relation['alias']) ? str_replace("_id", "", $relation['alias']) : $this->all[$r]['name']] = $rx;
            }
        }
        return $this;
    }

    private function explicitRelation(?string $alias, array $relation): void {
        $target = array_search($relation['table'], array_column($this->all, 'table'));
        if ($target === false) {
            echo "Warning: {$this->rawtable['name']} relates to unknown table '{$relation['table']}', skipping\n";
            return;
        }
        $column = $relation['name'];
        $alias = $alias ?? $this->all[$target]['name'];
        $rx = ['table' => $relation['table'], 'callback' => $this->all[$target]['name'], 'name' => $column, 'key' => $relation['key'] ?? 'id'];

        // The FK column is normally declared in "data" already; attach the relation to it
        // instead of appending a second column with the same name.
        foreach ($this->table['data'] as $i => $col) {
            if ($col['name'] === $column) {
                $this->table['data'][$i]['relations'][$alias] = $rx;
                $this->table['data'][$i] = array_replace($this->table['data'][$i], $this->onDelete($relation));
                $this->table['relations'][$alias] = $rx;
                return;
            }
        }
        $this->table['data'][] = ['name' => $column, 'mysql_data' => 'bigint UNSIGNED', 'datatype' => 'number', ...$this->onDelete($relation), 'relations' => [$alias => $rx]];
        $this->table['relations'][$alias] = $rx;
    }

    /**
     * A relation's "on_delete" (cascade, set null, restrict, no action) as the
     * foreign key's ON DELETE rule. It is kept on the column, not in the
     * relation map, because the model generators copy every relation key into
     * the generated models.
     */
    private function onDelete($relation): array {
        if (!is_array($relation) || !isset($relation['on_delete'])) {
            return [];
        }
        $rule = strtoupper(trim(preg_replace('/[\s_]+/', ' ', (string) $relation['on_delete'])));
        if (!in_array($rule, ['CASCADE', 'SET NULL', 'RESTRICT', 'NO ACTION'], true)) {
            throw new \Exception("{$this->rawtable['name']}.json: on_delete must be cascade, set null, restrict or no action, not \"{$relation['on_delete']}\".");
        }
        return ['on_delete' => $rule];
    }

    /**
     * A model's "index" entries: each is a column or a list of columns.
     * Returns [index name => [columns]]; names are <model>_<columns>_index.
     */
    public static function indexes(array $table): array {
        $out = [];
        foreach ($table['index'] ?? [] as $columns) {
            $cols = array_values(array_filter(array_map(fn($c) => trim((string) $c), is_array($columns) ? $columns : [$columns])));
            if ($cols) {
                $out[$table['name'] . '_' . implode('_', $cols) . '_index'] = $cols;
            }
        }
        return $out;
    }

    public static function templatecopy(string $folder, string $destination) {
        foreach (index::scanfullfolder(__DIR__ . "/../template/$folder") as $file) {
            $target = str_replace(__DIR__ . "/../template/$folder", "", $file);
            if (!is_file($_ENV['dir'] . DIRECTORY_SEPARATOR . $destination . $target)) {
                index::copyfile($file, $_ENV['dir'] . DIRECTORY_SEPARATOR . $destination . $target);
            }
        }
    }
}
