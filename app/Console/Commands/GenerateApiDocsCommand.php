<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class GenerateApiDocsCommand extends Command
{
    protected $signature = 'api:docs 
                            {--output=public/docs : The output directory for the generated documentation}
                            {--force : Overwrite existing documentation}';

    protected $description = 'Generate API documentation from route definitions';
    protected $title = 'Shreeji HR API Documentation';
    protected $version = '1.0.0';
    protected $baseUrl;
    protected $format = 'html';
    protected $template = 'default';
    protected $routes = [];
    protected $groups = [];
    protected $securitySchemes = [
        'bearerAuth' => [
            'type' => 'http',
            'scheme' => 'bearer',
            'bearerFormat' => 'JWT',
        ],
    ];

    public function __construct()
    {
        parent::__construct();
        $this->baseUrl = config('app.url') . '/api';
    }

    public function handle()
    {
        $outputDir = $this->option('output');
        $force = $this->option('force');
        
        if (!File::exists($outputDir)) {
            File::makeDirectory($outputDir, 0755, true);
            $this->info("Created directory: {$outputDir}");
        }
        
        $spec = $this->generateOpenApiSpec();
        
        // Save as JSON
        $jsonFile = "{$outputDir}/openapi.json";
        File::put($jsonFile, json_encode($spec, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->info("Generated OpenAPI specification: {$jsonFile}");
        
        // Generate HTML
        $html = $this->generateHtmlDocs($spec);
        $htmlFile = "{$outputDir}/index.html";
        File::put($htmlFile, $html);
        $this->info("Generated HTML documentation: {$htmlFile}");
        
        $this->info('API documentation generated successfully!');
        return 0;
    }
    
    protected function generateOpenApiSpec()
    {
        $routes = app('router')->getRoutes();
        $paths = [];
        
        foreach ($routes as $route) {
            $uri = $route->uri();
            if (!Str::startsWith($uri, 'api/')) continue;
            
            $methods = array_diff($route->methods(), ['HEAD', 'OPTIONS']);
            if (empty($methods)) continue;
            
            $action = $route->getAction();
            if ($action['uses'] instanceof \Closure) continue;
            
            list($controller, $method) = explode('@', $action['uses']);
            $parameters = $route->parameterNames();
            $path = '/' . $uri;
            
            if (!isset($paths[$path])) {
                $paths[$path] = [];
            }
            
            foreach ($methods as $httpMethod) {
                $httpMethod = strtolower($httpMethod);
                if (isset($paths[$path][$httpMethod])) continue;
                
                $paths[$path][$httpMethod] = $this->generatePathItem(
                    $httpMethod, 
                    $path, 
                    $controller, 
                    $method, 
                    $parameters
                );
            }
        }
        
        return [
            'openapi' => '3.0.0',
            'info' => [
                'title' => $this->title,
                'version' => $this->version,
                'description' => 'API documentation for Shreeji HR application',
            ],
            'servers' => [
                ['url' => $this->baseUrl, 'description' => 'API Server']
            ],
            'paths' => $paths,
            'components' => [
                'securitySchemes' => $this->securitySchemes,
                'schemas' => [
                    'Error' => [
                        'type' => 'object',
                        'properties' => [
                            'message' => ['type' => 'string'],
                            'errors' => ['type' => 'object']
                        ]
                    ]
                ]
            ]
        ];
    }
    
    protected function generatePathItem($httpMethod, $path, $controller, $method, $parameters)
    {
        return [
            'tags' => $this->getTagsForPath($path),
            'summary' => $this->getSummaryForMethod($controller, $method),
            'description' => $this->getDescriptionForMethod($controller, $method),
            'operationId' => $this->generateOperationId($httpMethod, $path, $controller, $method),
            'parameters' => $this->generateParameters($parameters, $path, $httpMethod),
            'responses' => $this->generateResponses($httpMethod, $controller, $method),
            'security' => [['bearerAuth' => []]]
        ];
    }
    
    protected function getTagsForPath($path)
    {
        $segments = explode('/', trim($path, '/'));
        $apiIndex = array_search('api', $segments);
        
        if ($apiIndex !== false && isset($segments[$apiIndex + 1])) {
            $tag = ucfirst($segments[$apiIndex + 1]);
            $tagMap = [
                'auth' => 'Authentication',
                'users' => 'Users',
                'employees' => 'Employees'
            ];
            return [$tagMap[strtolower($tag)] ?? $tag];
        }
        return ['General'];
    }
    
    protected function getSummaryForMethod($controller, $method)
    {
        try {
            $reflection = new \ReflectionMethod($controller, $method);
            $docComment = $reflection->getDocComment();
            if ($docComment) {
                $lines = explode("\n", $docComment);
                foreach ($lines as $line) {
                    $line = trim($line, "/* \t");
                    if (!empty($line)) return $line;
                }
            }
        } catch (\ReflectionException $e) {}
        return ucfirst($method) . ' ' . class_basename($controller);
    }
    
    protected function getDescriptionForMethod($controller, $method)
    {
        // Similar to getSummaryForMethod but returns the full description
        return null;
    }
    
    protected function generateOperationId($httpMethod, $path, $controller, $method)
    {
        $path = preg_replace('#^/api/#', '', $path);
        $path = preg_replace('/\{([^}]+)\}/', 'by-\1', $path);
        $path = str_replace(['-', '/', '{', '}'], ' ', $path);
        $path = ucwords($path);
        $path = str_replace(' ', '', $path);
        return strtolower($httpMethod) . lcfirst($path);
    }
    
    protected function generateParameters($parameters, $path, $httpMethod)
    {
        $result = [];
        
        foreach ($parameters as $param) {
            $in = strpos($path, '{' . $param . '}') !== false ? 'path' : 'query';
            $result[] = [
                'name' => $param,
                'in' => $in,
                'required' => $in === 'path',
                'schema' => ['type' => 'string'],
                'description' => 'The ' . str_replace('_', ' ', $param)
            ];
        }
        
        return $result;
    }
    
    protected function generateResponses($httpMethod, $controller, $method)
    {
        return [
            '200' => ['description' => 'Successful operation'],
            '400' => ['description' => 'Bad request'],
            '401' => ['description' => 'Unauthenticated'],
            '403' => ['description' => 'Unauthorized'],
            '404' => ['description' => 'Not found'],
            '422' => ['description' => 'Validation error'],
            '500' => ['description' => 'Server error']
        ];
    }
    
    protected function generateHtmlDocs($spec)
    {
        $title = $spec['info']['title'] ?? 'API Documentation';
        $specJson = json_encode($spec, JSON_UNESCAPED_SLASHES);
        
        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <title>{$title}</title>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://fonts.googleapis.com/css?family=Montserrat:300,400,700|Roboto:300,400,700" rel="stylesheet">
    <style>
        body { margin: 0; padding: 0; }
        #redoc-container { padding: 20px; }
    </style>
</head>
<body>
    <div id="redoc-container"></div>
    <script src="https://cdn.jsdelivr.net/npm/redoc@next/bundles/redoc.standalone.js"></script>
    <script>
        Redoc.init({$specJson}, {
            scrollYOffset: 50,
            hideDownloadButton: false,
            expandResponses: "200,201"
        }, document.getElementById('redoc-container'));
    </script>
</body>
</html>
HTML;
    }
}
