# Laravel Job Orchestrator

A powerful workflow orchestration system for Laravel that enables complex job dependencies, parallel execution, conditional branching, and robust retry strategies.

![PHP](https://img.shields.io/badge/PHP-8.2+-blue)
![Laravel](https://img.shields.io/badge/Laravel-11+-red)
![License](https://img.shields.io/badge/license-MIT-green)

## Features

- 🔀 **DAG-based Dependencies** - Define complex job relationships with automatic dependency resolution
- ⚡ **Parallel Execution** - Jobs without dependencies run concurrently
- 🔄 **Smart Retry Strategies** - Fixed, linear, or exponential backoff with jitter
- 🎯 **Conditional Execution** - Run jobs based on runtime context values
- 🔒 **Distributed Locking** - Prevent race conditions with Redis/Database locks
- 📊 **Event Sourcing** - Complete audit trail of all workflow events
- 📡 **Real-time Updates** - WebSocket broadcasting for live status
- 🎨 **Fluent Builder API** - Intuitive workflow definition

## Installation

### Prerequisites
- PHP 8.2+
- PostgreSQL 14+
- Redis (for queues)
- Node.js 18+ (for dashboard)

### Quick Setup

```bash
# Clone and setup
cd laravel_job_orchestration
./setup.sh
```

### Manual Setup

```bash
# 1. Create PostgreSQL database
createdb workflow_orchestrator

# 2. Copy environment file
cp .env.example .env

# 3. Install dependencies
composer install
npm install

# 4. Generate key and run migrations
php artisan key:generate
php artisan migrate
php artisan db:seed --class=OrderWorkflowSeeder

# 5. Start services (in separate terminals)
php artisan serve          # Laravel server
php artisan horizon        # Queue worker
npm run dev                # Vite dev server

# 6. Open http://localhost:8000
```

## Quick Start

### 1. Define Job Handlers

```php
namespace App\Jobs\Handlers;

use App\Jobs\Handlers\BaseJobHandler;
use App\Models\JobExecution;

class ProcessPayment extends BaseJobHandler
{
    protected ?string $queue = 'payments';

    public function handle(JobExecution $execution, array $context): array
    {
        $orderId = $context['order_id'];
        $amount = $context['ValidateOrder']['total'];
        
        // Your business logic here
        $transactionId = PaymentGateway::charge($amount);
        
        return [
            'transaction_id' => $transactionId,
            'processed_at' => now()->toIso8601String(),
        ];
    }
}
```

### 2. Build a Workflow

```php
use App\Services\Workflow\WorkflowBuilder;
use App\Enums\RetryStrategy;

$workflow = WorkflowBuilder::create('order-processing')
    ->description('Process customer orders')
    
    // First job - no dependencies
    ->addJob(ValidateOrder::class)
        ->timeout(60)
        ->retries(2, RetryStrategy::Fixed, 5)
    
    // Depends on validation
    ->addJob(ProcessPayment::class)
        ->dependsOn(ValidateOrder::class)
        ->retries(3, RetryStrategy::Exponential, 30)
    
    // Parallel jobs after payment
    ->addJob(SendConfirmation::class)
        ->dependsOn(ProcessPayment::class)
    
    ->addJob(UpdateInventory::class)
        ->dependsOn(ProcessPayment::class)
    
    // Conditional job - only for high-value orders
    ->addJob(FraudCheck::class)
        ->dependsOn(ValidateOrder::class)
        ->when('ValidateOrder.total', '>', 1000)
    
    // Final job - waits for all parallel jobs
    ->addJob(NotifyWarehouse::class)
        ->dependsOn([SendConfirmation::class, UpdateInventory::class])
    
    ->save();
```

### 3. Execute the Workflow

```php
use App\Services\Execution\WorkflowExecutor;

$executor = app(WorkflowExecutor::class);

$run = $executor->start($workflow, [
    'order_id' => 'ORD-12345',
    'customer_email' => 'customer@example.com',
    'items' => [...],
    'total' => 299.99,
]);

// Check status
$run->status; // WorkflowRunStatus::Running
$run->getStats(); // ['completed' => 2, 'running' => 1, ...]
```

## Architecture

### Workflow DAG Visualization

```
                    ┌─────────────────┐
                    │  ValidateOrder  │
                    └────────┬────────┘
                             │
              ┌──────────────┼──────────────┐
              │              │              │
     ┌────────▼────────┐     │     ┌────────▼────────┐
     │   FraudCheck    │     │     │ ProcessPayment  │
     │  (conditional)  │     │     └────────┬────────┘
     └─────────────────┘     │              │
                             │   ┌──────────┼──────────┐
                             │   │          │          │
                             │ ┌─▼──┐   ┌───▼───┐  ┌───▼────┐
                             │ │Send│   │Update │  │Reserve │
                             │ │Mail│   │Stats  │  │Stock   │
                             │ └──┬─┘   └───┬───┘  └───┬────┘
                             │    │         │          │
                             │    └─────────┼──────────┘
                             │              │
                             │     ┌────────▼────────┐
                             │     │ NotifyWarehouse │
                             │     └─────────────────┘
```

### Database Schema

| Table | Purpose |
|-------|---------|
| `workflows` | Workflow definitions with DAG structure |
| `workflow_jobs` | Job configurations within workflows |
| `workflow_runs` | Execution instances |
| `job_executions` | Individual job execution records |
| `workflow_events` | Event sourcing log |
| `workflow_locks` | Distributed locking |

## API Reference

### Endpoints

```
GET    /api/v1/workflows              # List workflows
GET    /api/v1/workflows/{id}         # Get workflow details
GET    /api/v1/workflows/{id}/dag     # Get DAG for visualization
POST   /api/v1/workflows/{id}/start   # Start a workflow run
POST   /api/v1/workflows/{id}/toggle  # Enable/disable workflow

GET    /api/v1/runs                   # List runs (filterable)
GET    /api/v1/runs/{id}              # Get run details
GET    /api/v1/runs/{id}/status       # Get live job statuses
GET    /api/v1/runs/{id}/timeline     # Get event timeline
POST   /api/v1/runs/{id}/cancel       # Cancel running workflow
POST   /api/v1/runs/{id}/retry        # Retry failed workflow
```

### Starting a Workflow via API

```bash
curl -X POST http://localhost/api/v1/workflows/{id}/start \
  -H "Content-Type: application/json" \
  -d '{
    "context": {
      "order_id": "ORD-12345",
      "customer_email": "test@example.com"
    },
    "triggered_by": "api"
  }'
```

## Configuration

```php
// config/orchestrator.php

return [
    'default_queue' => 'workflows',
    'lock_driver' => 'redis', // cache, database, redis
    
    'defaults' => [
        'timeout' => 300,
        'max_retries' => 3,
        'retry_strategy' => 'exponential',
        'retry_delay' => 60,
    ],
    
    'cleanup' => [
        'enabled' => true,
        'retention_days' => 30,
    ],
];
```

## Retry Strategies

| Strategy | Formula | Best For |
|----------|---------|----------|
| `fixed` | `base_delay` | Rate limits, simple retries |
| `linear` | `base_delay × attempt` | Gradual backoff |
| `exponential` | `base_delay × 2^(attempt-1)` | External services, API calls |

All strategies include ±10% jitter to prevent thundering herd.

## Conditional Execution

```php
->addJob(FraudCheck::class)
    // Simple comparison
    ->when('order.total', '>', 1000)
    
    // Multiple conditions (AND)
    ->when('customer.is_new', 'is_true', true)
    ->when('payment_method', 'in', ['credit_card', 'debit_card'])
```

### Available Operators

- `equals`, `==` - Equal
- `not_equals`, `!=` - Not equal
- `>`, `<`, `>=`, `<=` - Numeric comparison
- `in`, `not_in` - Array membership
- `contains` - String contains
- `is_null`, `is_not_null` - Null checks
- `is_true`, `is_false` - Boolean checks

## Event Broadcasting

The system broadcasts real-time events for monitoring dashboards:

```javascript
// Subscribe to workflow updates
Echo.channel('workflow-run.' + runId)
    .listen('workflow.started', (e) => console.log('Started:', e))
    .listen('workflow.completed', (e) => console.log('Completed:', e))
    .listen('workflow.failed', (e) => console.log('Failed:', e));
```

## Best Practices

1. **Keep handlers focused** - One responsibility per job
2. **Use context wisely** - Pass only necessary data between jobs
3. **Handle failures gracefully** - Implement `onFailure()` for cleanup
4. **Set appropriate timeouts** - Prevent zombie jobs
5. **Use priorities** - Critical jobs should have higher priority
6. **Monitor queue health** - Use Laravel Horizon for visibility

## Testing

```php
public function test_order_workflow_completes(): void
{
    $workflow = Workflow::factory()
        ->has(WorkflowJob::factory()->count(3))
        ->create();
    
    $run = $this->executor->start($workflow, [
        'order_id' => 'TEST-001',
    ]);
    
    // Process all queued jobs
    $this->artisan('queue:work --once');
    
    $run->refresh();
    $this->assertEquals(WorkflowRunStatus::Completed, $run->status);
}
```

## License

MIT License - see LICENSE file for details.
