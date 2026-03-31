<?php

namespace App\Console\Commands\ResourceLibrary;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class MakeModelStructure extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'make:s-model {name} {--cs= : Optional columns for the migration} {--r= : Optional relations list} {--appPath= : Optional http folder path} {--migrationsPath= : Optional maigrations folder path} {--database= : Optional database name}'; // متغير name لتحديد اسم الـ Model

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'إنشاء Model وMigration وController وRequest وResource وRepository';

    protected $library = "App/ResourceLib/";
    protected $appPath = "App/";
    protected $projectName = "DeliveryOrder";
    protected $migrationsPath = "delivery_order/";
    protected $database = "'delivery'";
    protected $chlidren = [];
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $name = ($this->argument('name'));

        $columns = $this->option('cs') ? explode(',', $this->option('cs')) : [];
        $this->chlidren = $this->option('r') ? explode(',', $this->option('r')) : [];

        if (!File::exists(base_path("{$this->appPath}Models/{$this->projectName}"))) {
            File::makeDirectory(base_path("{$this->appPath}Models/{$this->projectName}"), 0755, true);
        }
        if (!File::exists(base_path("{$this->appPath}Http/Controllers/{$this->projectName}"))) {
            File::makeDirectory(base_path("{$this->appPath}Http/Controllers/{$this->projectName}"), 0755, true);
        }
        if (!File::exists(base_path("{$this->appPath}Repositories/{$this->projectName}"))) {
            File::makeDirectory(base_path("{$this->appPath}Repositories/{$this->projectName}"), 0755, true);
        }
        if (!File::exists(base_path("{$this->appPath}Http/Resources/{$this->projectName}"))) {
            File::makeDirectory(base_path("{$this->appPath}Http/Resources/{$this->projectName}"), 0755, true);
        }
        if (!File::exists(base_path("{$this->appPath}Http/Middleware/{$this->projectName}"))) {
            File::makeDirectory(base_path("{$this->appPath}Http/Middleware/{$this->projectName}"), 0755, true);
        }
        if (!File::exists(base_path("{$this->appPath}Http/Validators/{$this->projectName}"))) {
            File::makeDirectory(base_path("{$this->appPath}Http/Validators/{$this->projectName}"), 0755, true);
        }

        if ($this->migrationsPath) {
            if (!File::exists(database_path("migrations/{$this->migrationsPath}"))) {
                File::makeDirectory(database_path("migrations/{$this->migrationsPath}"), 0755, true);
            }
        }


        if ($path = $this->option('appPath')) $this->appPath = $path;
        if ($path = $this->option('migrationsPath')) $this->migrationsPath = $path;
        if ($database = $this->option('database')) $this->database = $database;

        //$path = base_path("{$this->httpPath}{$name}/{$name}.php");

        $this->createModel($name, $columns);
        $this->createController($name, $columns);
        $this->createResource($name, $columns);
        $this->createRepository($name);
        $this->createValidator($name, $columns);
        $this->createMigration($name, $columns);

        $this->info("تم إنشاء جميع المكونات بنجاح لـ {$name}!");
    }

    protected function createModel($model, $columns)
    {
        $modelUppercase = $this->singularStudly($model);
        $modelLowercase = $this->camelToSnakeCase($model);
        $table = Str::plural($modelLowercase);
        $path = $this->appPath . "Models/{$this->projectName}";

        $relationsDefinitions = [];
        $relationsUsings = '';
        $relationsList = '';

        foreach ($this->chlidren as $relation) {
            $relationName = Str::snake($relation);
            $relationModel = $this->singularStudly($relationName);
            array_push($relationsDefinitions, "\n            new ModelFullRelation('{$relationName}' , new {$relationModel}Repository() , '{$modelLowercase}_id')");
            $relationsUsings .= "use " . str_replace("/", "\\", $this->appPath) . "Repositories\\{$this->projectName}\\{$relationModel}Repository;\n";
            $relationsUsings .= "use " . str_replace("/", "\\", $this->appPath) . "Models\\{$this->projectName}\\{$relationModel};\n";

            if ($this->isPlural($relationName)) {
                $relationsList .=
                    "public function {$relationName}(){
        return \$this->hasMany({$relationModel}::class);
    }\n    ";
            } else {
                $relationsList .=
                    "public function {$relationName}(){
        return \$this->hasOne({$relationModel}::class);
    }\n    ";
            }
        }

        foreach ($columns as $column) {
            $column = Str::snake($column);
            if (str_ends_with($column, '_id')) {
                $column = str_replace("_id", "", $column);
                $relationModel = $this->singularStudly($column);
                $relationsUsings .= "use " . str_replace("/", "\\", $this->appPath) . "Models\\{$this->projectName}\\{$relationModel};\n";

                $relationsList .=
                    "public function {$column}(){
        return \$this->belongsTo({$relationModel}::class);
    }\n    ";
            }
        }

        $relationsDefinitions = implode(',', $relationsDefinitions);

        $content = "<?php

namespace " . str_replace("/", "\\", $path) . ";

use " . str_replace("/", "\\", $this->library) . "Abstractions\ModelBase;
use " . str_replace("/", "\\", $this->library) . "UtilityTypes\ModelFullRelation;
{$relationsUsings}

class {$modelUppercase} extends ModelBase{

    protected \$table = '{$table}';
    protected \$fillable = " . $this->formatFillableArray($columns) . ";
    protected \$with = [];
    public static array \$filePaths = [];

    public function __construct()
    {
        " . ($this->database ? "\$this->connection  = {$this->database};" : "") . "
        \$this->listedRelations = [{$relationsDefinitions}
        ];
    }

    {$relationsList}
}
";
        if (file_exists($path . '/' . $modelUppercase . '.php')) {
            unlink($path . '/' . $modelUppercase . '.php');
        }
        file_put_contents($path . '/' . $modelUppercase . '.php', $content);
    }
    protected function createController($model)
    {
        $modelUppercase = $this->singularStudly($model);
        $path = $this->appPath . "Http/Controllers/{$this->projectName}";


        $content =
            "<?php

namespace " . str_replace("/", "\\", $path) . ";

use " . str_replace("/", "\\", $this->library) . "Abstractions\RecourceControllerBase;
use " . str_replace("/", "\\", $this->appPath) . "Repositories\\{$this->projectName}\\{$modelUppercase}Repository;
use " . str_replace("/", "\\", $this->appPath) . "Http\\Validators\\{$this->projectName}\\{$modelUppercase}Validator;
use " . str_replace("/", "\\", $this->appPath) . "Http\\Resources\\{$this->projectName}\\{$modelUppercase}Resource;

class {$modelUppercase}Controller extends RecourceControllerBase{
    public function __construct(){

        \$this->resource = new {$modelUppercase}Resource(null);

        \$this->validator = new {$modelUppercase}Validator();

        \$this->repository = new {$modelUppercase}Repository();
    }
}
";
        if (file_exists($path . '/' . $modelUppercase . 'Controller.php')) {
            unlink($path . '/' . $modelUppercase . 'Controller.php');
        }
        file_put_contents($path . '/' . $modelUppercase . 'Controller.php', $content);
    }

    protected function createRepository($model)
    {
        $modelUppercase = $this->singularStudly($model);
        $path = $this->appPath . "Repositories/{$this->projectName}";

        $content =
            "<?php

namespace " . str_replace("/", "\\", $path) . ";

use " . str_replace("/", "\\", $this->library) . "abstractions\RepositoryBase;
use " . str_replace("/", "\\", $this->appPath) . "Models\\{$this->projectName}\\{$modelUppercase};\n;

class {$modelUppercase}Repository extends RepositoryBase
{
    public function __construct()
    {
        parent::__construct({$modelUppercase}::class );
    }
}
";

        if (file_exists($path . '/' . $modelUppercase . 'Repository.php')) {
            unlink($path . '/' . $modelUppercase . 'Repository.php');
        }

        file_put_contents($path . '/' . $modelUppercase . 'Repository.php', $content);
    }
    protected function createResource($model, $columns)
    {
        $modelUppercase = $this->singularStudly($model);
        $path = $this->appPath . "Http/Resources/{$this->projectName}";

        $columnsDefinition = '';

        $relationsUsings = "";

        //$columnsDefinitionArray = '';
        foreach ($columns as $column) {
            $columnName = \Illuminate\Support\Str::snake($column);
            $columnsDefinition .= ",\n            '$columnName'=>\$item->$columnName";
            // $columnsDefinitionArray .= ",\n'$columnName'=>\$item['$columnName']";
        }

        foreach ($this->chlidren as $relation) {
            $columnName = Str::snake($relation);
            $relationModel = $this->singularStudly($columnName);
            $columnsDefinition .= ",\n            '$columnName'=>\$item->$columnName?" . (
                $this->isPlural($columnName) ? ("{$relationModel}Resource::collection(\$item->$columnName)") : ("{$relationModel}Resource::make(\$item->$columnName)")
            ) . ":null";
            $relationsUsings .= "use " . str_replace("/", "\\", $this->appPath) . "Http\\Resources\\{$this->projectName}\\{$relationModel}Resource;\n";
        }

        $content =
            "<?php

namespace " . str_replace("/", "\\", $path) . ";

use " . str_replace("/", "\\", $this->library) . "Abstractions\ResourceBase;
{$relationsUsings}

class {$modelUppercase}Resource extends ResourceBase{
    protected function Formate(\$item):array{
        return [
            'id'=>\$item->id$columnsDefinition
        ];
    }
}
";

        if (file_exists($path . '/' . $modelUppercase . 'Resource.php')) {
            unlink($path . '/' . $modelUppercase . 'Resource.php');
        }

        file_put_contents($path . '/' . $modelUppercase . 'Resource.php', $content);
    }
    protected function createValidator($model, $columns)
    {
        $modelUppercase = $this->singularStudly($model);
        $path = $this->appPath . "Http/Validators/{$this->projectName}";

        $columnsDefinition = '';
        $messegs = '';

        $relationsUsings = "";

        $validators = "";

        foreach ($columns as $column) {
            $columnName = Str::snake($column);
            if (str_ends_with($columnName, '_id')) {
                $columnsDefinition .= ",\n            '$columnName'=>new StringOrNumber()";
            } else if (str_contains($columnName, 'email')) {
                $columnsDefinition .= ",\n            '$columnName'=>'email|max:255'";
            } else if (str_contains($columnName, 'mobile') || str_contains($columnName, 'phone')) {
                $columnsDefinition .= ",\n            '$columnName'=>new MobileNumberRule() ";
            } else if (str_contains($columnName, 'img') || str_contains($columnName, 'image') || str_contains($columnName, 'file') || str_contains($columnName, 'video')) {
                $columnsDefinition .= ",\n            '$columnName'=>new FileOrNameRule() ";
            } else {
                $columnsDefinition .= ",\n            '$columnName'=>'string'";
            }




            $messegs .= ",\n            '$columnName'=>'$columnName is not valid'";
        }


        foreach ($this->chlidren as $relation) {
            $columnName = Str::snake($relation);
            $relationModel = $this->singularStudly($columnName);
            $relationsUsings .= "use " . str_replace("/", "\\", $this->appPath) . "Http\\Validators\\{$this->projectName}\\{$relationModel}Validator;\n";

            $validators .=
                "\${$relationModel}Validator = new {$relationModel}Validator();\n        ";

            if ($this->isSingular($columnName)) {
                $columnsDefinition .=
                    ",\n            '$columnName'=>[ function(\$itemData) use (\${$relationModel}Validator){ return \${$relationModel}Validator->dataValidate(\$itemData); } ]";
            } else {
                $columnsDefinition .=
                    ",\n            '$columnName.*'=>[ function(\$itemData) use (\${$relationModel}Validator){ return \${$relationModel}Validator->dataValidate(\$itemData); } ]";
            }
        }

        $content =
            "<?php

namespace " . str_replace("/", "\\", $path) . ";

use " . str_replace("/", "\\", $this->library) . "abstractions\ValidatorBase;
use " . str_replace("/", "\\", $this->library) . "Rules\StringOrNumber;
use " . str_replace("/", "\\", $this->library) . "Rules\FileOrNameRule;
use " . str_replace("/", "\\", $this->library) . "Rules\MobileNumberRule;
{$relationsUsings}

class {$modelUppercase}Validator extends ValidatorBase
{
    public function __construct()
    {
        $validators

        \$rules = [
            'id'=>new StringOrNumber()$columnsDefinition
        ];

        \$messeges = [
            'id'=>'id is not valid'$messegs
        ];
    }
}
";

        if (file_exists($path . '/' . $modelUppercase . 'Validator.php')) {
            unlink($path . '/' . $modelUppercase . 'Validator.php');
        }

        file_put_contents($path . '/' . $modelUppercase . 'Validator.php', $content);
    }
    /*protected function createRequest($path, $model)
    {
        $modelLowercase = lcfirst($model);
                $modelUppercase = $this->singularStudly($model);

        $content = "<?php

        namespace App\Http\Requests;

        use App\Lib\Lib;
        use Illuminate\Foundation\Http\FormRequest;

        class {$modelUppercase}Request extends FormRequest{

            public function authorize(): bool
            {
                return true;
            }

            public function rules(): array
            {
                return [

                ];
            }

            public function messages(): array
            {
                return [
                ];
            }
        }
        ";

        file_put_contents($path, $content);
    }*/

    protected function createMigration($model, $columns)
    {
        $tableName = Str::plural(Str::snake($model));

        $columnsDefinition = '';
        foreach ($columns as $column) {
            $columnName = \Illuminate\Support\Str::snake($column);
            if (str_ends_with($columnName, "_id")) {
                $constrained = Str::plural($this->replaceEnding($columnName, "_id", ""));
                $columnsDefinition .=
                    "\$table->foreignId('$columnName')->constrained('$constrained')->cascadeOnDelete();\n                  ";
            } else if (str_starts_with($columnName, "is_")) {
                $columnsDefinition .=
                    "\$table->boolean('$columnName');\n                  ";
            } else if (str_ends_with($columnName, "_type")) {
                $columnsDefinition .=
                    "\$table->enum('$columnName',[]);\n                  ";
            } else if (str_ends_with($columnName, "_date")) {
                $columnsDefinition .=
                    "\$table->date('$columnName');\n                  ";
            } else if (str_ends_with($columnName, "_time")) {
                $columnsDefinition .=
                    "\$table->time('$columnName');\n                  ";
            } else {
                $columnsDefinition .= "\$table->string('$columnName');\n                  ";
            }
        }

        $content =
            "<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        " . ($this->database ? " \$connection  = {$this->database};" : "") . "
        Schema::" . ($this->database ? "connection(\$connection)->" : "") . "create('$tableName', function (Blueprint \$table) {
            \$table->id();
            $columnsDefinition
            \$table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
    " . ($this->database ? "\$connection  = {$this->database};" : "") . "
        Schema::" . ($this->database ? "connection(\$connection)->" : "") . "dropIfExists('$tableName');
    }
};

        ";
        $micro = explode(' ', microtime());
        $date = date('Y_m_d_His') . '_' . substr($micro[0], 2, 6);
        $path = database_path("migrations/" . $this->migrationsPath . $date . '_create_' . $tableName . '_table.php');


        file_put_contents($path, $content);
    }
    private function formatFillableArray(array $columns): string
    {
        $formattedColumns = array_map(fn($column) => "'" . Str::snake($column) . "'", $columns);
        return '[' . implode(', ', $formattedColumns) . ']';
    }
    function camelToSnakeCase($string)
    {
        return Str::snake($string);
    }

    function replaceEnding($string, $ending, $replacement)
    {
        if (substr($string, -strlen($ending)) === $ending) {
            return substr($string, 0, -strlen($ending)) . $replacement;
        }
        return $string;
    }
    function singularStudly(string $tableName): string
    {
        /*$parts = explode('_', $tableName);

        $studlyParts = array_map('ucfirst', $parts);

        $className = implode('', $studlyParts);

        if ($this->__constructisSingular($className)) {
            $className = $this->isSingular($className);
        }*/
        $tableName = Str::studly(Str::singular($tableName));
        $tableName = str_replace('_', '', $tableName);

        return $tableName;
    }
    function isPlural(string $word): bool
    {
        return Str::singular($word) !== $word;
    }

    function isSingular(string $word): bool
    {
        return Str::plural($word) !== $word;
    }
}
