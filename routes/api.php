<?php

use App\Http\Controllers\Api\HandlersController;
use App\Http\Controllers\Api\ScheduleController;
use App\Http\Controllers\Api\WorkflowController;
use App\Http\Controllers\Api\WorkflowRunController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Workflow Orchestrator API Routes
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // Job Handlers
    Route::get('/handlers', [HandlersController::class, 'index']);

    // Workflows
    Route::prefix('workflows')->group(function () {
        Route::get('/', [WorkflowController::class, 'index']);
        Route::post('/', [WorkflowController::class, 'store']);
        Route::get('/{workflow}', [WorkflowController::class, 'show']);
        Route::put('/{workflow}', [WorkflowController::class, 'update']);
        Route::get('/{workflow}/dag', [WorkflowController::class, 'dag']);
        Route::post('/{workflow}/start', [WorkflowController::class, 'start']);
        Route::post('/{workflow}/toggle', [WorkflowController::class, 'toggle']);
        Route::delete('/{workflow}', [WorkflowController::class, 'destroy']);
    });

    // Workflow Runs
    Route::prefix('runs')->group(function () {
        Route::get('/', [WorkflowRunController::class, 'index']);
        Route::get('/{run}', [WorkflowRunController::class, 'show']);
        Route::get('/{run}/status', [WorkflowRunController::class, 'status']);
        Route::get('/{run}/timeline', [WorkflowRunController::class, 'timeline']);
        Route::get('/{run}/logs', [WorkflowRunController::class, 'logs']);
        Route::post('/{run}/cancel', [WorkflowRunController::class, 'cancel']);
        Route::post('/{run}/retry', [WorkflowRunController::class, 'retry']);
    });

    // Scheduled Workflows
    Route::prefix('schedules')->group(function () {
        Route::get('/', [ScheduleController::class, 'index']);
        Route::post('/', [ScheduleController::class, 'store']);
        Route::post('/validate-cron', [ScheduleController::class, 'validateCron']);
        Route::get('/{schedule}', [ScheduleController::class, 'show']);
        Route::put('/{schedule}', [ScheduleController::class, 'update']);
        Route::delete('/{schedule}', [ScheduleController::class, 'destroy']);
        Route::post('/{schedule}/toggle', [ScheduleController::class, 'toggle']);
        Route::post('/{schedule}/trigger', [ScheduleController::class, 'trigger']);
    });

});
