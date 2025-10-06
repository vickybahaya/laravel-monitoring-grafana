<?php

namespace App\Console\Commands;

use App\Models\Router;
use App\Models\RouterStatusLog;
use App\Services\RouterOSService;
use Illuminate\Console\Command;

class CheckRoutersCommand extends Command
{
    protected $signature = 'routers:check {--router-id=}';
    protected $description = 'Check status of all routers or specific router';

    private RouterOSService $routerOS;

    public function __construct(RouterOSService $routerOS)
    {
        parent::__construct();
        $this->routerOS = $routerOS;
    }

    public function handle()
    {
        $routerId = $this->option('router-id');
        
        if ($routerId) {
            $routers = Router::where('id', $routerId)->where('is_active', true)->get();
        } else {
            $routers = Router::where('is_active', true)->get();
        }

        if ($routers->isEmpty()) {
            $this->error('No active routers found');
            return 1;
        }

        $this->info("Checking {$routers->count()} router(s)...");
        
        $bar = $this->output->createProgressBar($routers->count());
        $bar->start();

        $upCount = 0;
        $downCount = 0;

        foreach ($routers as $router) {
            $status = 'down';
            $message = null;
            $metrics = null;

            try {
                $connected = $this->routerOS->connect(
                    $router->ip_address,
                    $router->port,
                    $router->username,
                    $router->password
                );

                if ($connected) {
                    $status = 'up';
                    $upCount++;
                    
                    $resource = $this->routerOS->getSystemResource();
                    
                    if ($resource) {
                        $metrics = [
                            'uptime' => $resource['uptime'] ?? null,
                            'cpu_load' => $resource['cpu-load'] ?? null,
                            'free_memory' => $resource['free-memory'] ?? null,
                            'total_memory' => $resource['total-memory'] ?? null,
                            'free_hdd_space' => $resource['free-hdd-space'] ?? null,
                            'total_hdd_space' => $resource['total-hdd-space'] ?? null,
                            'version' => $resource['version'] ?? null,
                            'board_name' => $resource['board-name'] ?? null,
                        ];
                    }
                    
                    $this->routerOS->disconnect();
                } else {
                    $downCount++;
                    $message = 'Connection failed';
                }
            } catch (\Exception $e) {
                $downCount++;
                $status = 'down';
                $message = $e->getMessage();
            }

            // Update router status
            $router->update([
                'status' => $status,
                'last_checked_at' => now(),
            ]);

            // Log status
            RouterStatusLog::create([
                'router_id' => $router->id,
                'status' => $status,
                'message' => $message,
                'metrics' => $metrics,
                'checked_at' => now(),
            ]);

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        
        $this->info("Check completed!");
        $this->info("Up: {$upCount} | Down: {$downCount}");

        return 0;
    }
}
