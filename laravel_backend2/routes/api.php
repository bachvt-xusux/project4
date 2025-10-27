<?php

use App\Http\Controllers\PostController;
use Illuminate\Support\Facades\Route;

Route::apiResource('posts', PostController::class);

    Route::get('top-users', [PostController::class, 'topUsers']);
    Route::get('no-comments', [PostController::class, 'noComments']);
    Route::get('by-category/{id}', [PostController::class, 'byCategory']);
    Route::get('comment-count', [PostController::class, 'commentCount']);
    Route::get('latest-by-user', [PostController::class, 'latestByUser']);
    Route::get('users-commented-no-post', [PostController::class, 'usersCommentedNoPost']);
    Route::get('count-by-category', [PostController::class, 'countByCategory']);