<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;
use ReflectionMethod;

class AuditRoutes extends Command
{
    protected $signature = 'app:audit-routes';

    protected $description =
    'Check registered routes for missing controllers and methods';

    public function handle(): int
    {
        $routes = Route::getRoutes();

        $issues = [];
        $routeNames = [];
        $total = 0;
        $valid = 0;

        foreach ($routes as $route) {

            $total++;

            $action = $route->getActionName();
            $name = $route->getName() ?? 'Unnamed';
            $uri = $route->uri();
            $methods = implode('|', $route->methods());

            $issueCountBefore = count($issues);

            // Check duplicate route names
            if ($route->getName()) {

                if (isset($routeNames[$name])) {

                    $issues[] = [
                        $methods,
                        $uri,
                        $name,
                        'Duplicate route name',
                    ];
                } else {

                    $routeNames[$name] = $uri;
                }
            }

            // Closure routes do not require controllers
            if ($action === 'Closure') {

                if (count($issues) === $issueCountBefore) {
                    $valid++;
                }

                continue;
            }

            if (str_contains($action, '@')) {

                [$controller, $method] =
                    explode('@', $action, 2);
            } else {

                $controller = $action;
                $method = '__invoke';
            }

            // Check controller existence
            if (!class_exists($controller)) {

                $issues[] = [
                    $methods,
                    $uri,
                    $name,
                    'Missing controller: ' . $controller,
                ];

                continue;
            }

            // Check controller method existence
            if (!method_exists($controller, $method)) {

                $issues[] = [
                    $methods,
                    $uri,
                    $name,
                    'Missing method: ' .
                        class_basename($controller) .
                        '::' . $method,
                ];

                continue;
            }

            // Check whether the method is public
            $reflection = new ReflectionMethod(
                $controller,
                $method
            );

            if (!$reflection->isPublic()) {

                $issues[] = [
                    $methods,
                    $uri,
                    $name,
                    'Controller method is not public: ' .
                        $method,
                ];

                continue;
            }

            if (count($issues) === $issueCountBefore) {
                    $valid++;
                }
        }

        $this->newLine();

        $this->info('ROUTE AUDIT REPORT');

        $this->line(
            'Total registered routes: ' . $total
        );

        $this->line(
            'Valid route actions: ' . $valid
        );

        $this->line(
            'Issues found: ' . count($issues)
        );

        $this->newLine();

        if (empty($issues)) {

            $this->info(
                'All registered route actions passed the audit.'
            );

            return self::SUCCESS;
        }

        $this->table(
            [
                'HTTP Method',
                'URI',
                'Route Name',
                'Issue',
            ],
            $issues
        );

        return self::FAILURE;
    }
}
