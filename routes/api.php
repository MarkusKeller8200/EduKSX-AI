<?php

use App\Http\Controllers\Api\AttachmentController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\ConversationController;
use App\Http\Controllers\Api\MessageController;
use Illuminate\Support\Facades\Route;

// Beschreibung: openapi/ai-v1.json (/api/docs). `/me` = eigene Daten der angemeldeten Person, `/org` = Angebot der Organisation.
Route::prefix('me')->group(function (): void {
    Route::get('conversations', [ConversationController::class, 'index']);
    Route::post('conversations', [ConversationController::class, 'store']);
    Route::get('conversations/{conversation}', [ConversationController::class, 'show']);
    Route::patch('conversations/{conversation}', [ConversationController::class, 'update']);
    Route::delete('conversations/{conversation}', [ConversationController::class, 'destroy']);
    Route::get('conversations/{conversation}/messages', [ConversationController::class, 'messages']);
    Route::middleware('throttle:messages')->group(function (): void {
        Route::post('conversations/{conversation}/messages', [MessageController::class, 'store']);
        Route::post('conversations/{conversation}/regenerate', [MessageController::class, 'regenerate']);
    });
    Route::put('messages/{message}/feedback', [MessageController::class, 'rate']);
    Route::post('attachments', [AttachmentController::class, 'store'])->middleware('throttle:uploads');
    Route::delete('attachments/{attachment}', [AttachmentController::class, 'destroy']);
    Route::get('attachments/{attachment}/content', [AttachmentController::class, 'content']);
    Route::put('favorites/{assistant}', [CatalogController::class, 'addFavorite']);
    Route::delete('favorites/{assistant}', [CatalogController::class, 'removeFavorite']);
});
Route::prefix('org')->group(function (): void {
    Route::get('models', [CatalogController::class, 'models']);
    Route::get('assistants', [CatalogController::class, 'assistants']);
    Route::get('knowledge-collections', [CatalogController::class, 'collections']);
});
