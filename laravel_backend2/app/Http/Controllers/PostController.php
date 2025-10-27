<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Post;
use App\Models\User;

class PostController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $posts = Post::with(['user', 'categories', 'comments'])->get();

        return response()->json([
            'message' => 'Danh sách bài viết',
            'data' => $posts,
        ], 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'category_ids' => 'array'
        ]);

        $post = Post::create([
            'user_id' => $validated['user_id'],
            'title' => $validated['title'],
            'content' => $validated['content'],
        ]);

        if (!empty($validated['category_ids'])) {
            $post->categories()->sync($validated['category_ids']);
        }

        return response()->json([
            'message' => 'POST CREATED SUCCESSFULLY',
            'data' => $post->load(['user', 'categories'])
        ], 201);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $post = Post::findOrFail($id);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'category_ids' => 'array',
        ]);

        $post->update($validated);

        if (isset($validated['category_ids'])) {
            $post->categories()->sync($validated['category_ids']);
        }

        return response()->json([
            'message' => 'POST UPDATED SUCCESSFULLY',
            'data' => $post->load(['user', 'categories']),
        ], 200);
    }

    public function show(string $id)
    {
        $post = Post::with(['user', 'categories', 'comments'])->findOrFail($id);

        return response()->json([
            'message' => 'POST DETAIL',
            'data' => $post,
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $post = Post::findOrFail($id);
        $post->categories()->detach();
        $post->delete();

        return response()->json([
            'message' => 'POST DELETED SUCCESSFULLY'
        ], 200);
    }

    public function topUsers()
    {
        $users = User::withCount('posts')
            ->orderByDesc('posts_count')
            ->take(5)
            ->get(['id', 'name', 'email', 'posts_count']);

        return response()->json([
            'message' => 'Top 5 người dùng có nhiều bài viết nhất',
            'data' => $users
        ], 200);
    }

    public function noComments()
    {
        try {
            $posts = Post::with(['user', 'categories'])
                ->doesntHave('comments')
                ->get();

            return response()->json([
                'message' => 'Danh sách bài viết không có bình luận',
                'data' => $posts
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Lỗi khi truy vấn dữ liệu',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function byCategory($id)
    {
        try {
            $posts = \App\Models\Post::with(['user', 'categories', 'comments'])
                ->whereHas('categories', function ($query) use ($id) {
                    $query->where('categories.id', $id);
                })
                ->get();

            if ($posts->isEmpty()) {
                return response()->json([
                    'message' => 'Không có bài viết nào trong chuyên mục này',
                    'data' => [],
                ], 200);
            }

            return response()->json([
                'message' => 'Danh sách bài viết theo chuyên mục',
                'data' => $posts,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Lỗi khi truy vấn bài viết theo chuyên mục',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function commentCount(Request $request)
    {
        try {
            $min = $request->query('min');
            $max = $request->query('max');

            $posts = \App\Models\Post::withCount('comments');

            if ($min !== null) {
                $posts->having('comments_count', '>=', $min);
            }
            if ($max !== null) {
                $posts->having('comments_count', '<=', $max);
            }

            $results = $posts->get();

            return response()->json([
                'message' => 'Danh sách bài viết kèm số lượng bình luận',
                'data' => $results,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Lỗi khi truy vấn số lượng bình luận',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function latestByUser()
    {
        try {
            $users = \App\Models\User::with([
                'posts' => function ($query) {
                    $query->latest()->limit(1);
                }
            ])->get();

            return response()->json([
                'message' => 'Bài viết mới nhất của từng người dùng',
                'data' => $users,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Lỗi khi truy vấn bài viết mới nhất',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function usersCommentedNoPost()
    {
        try {
            $users = \App\Models\User::whereDoesntHave('posts')
                ->whereHas('comments')
                ->withCount('comments')
                ->get();

            return response()->json([
                'message' => 'Danh sách người dùng chưa viết bài nhưng đã bình luận',
                'data' => $users,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Lỗi khi lấy danh sách người dùng',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function countByCategory()
    {
        try {
            $categories = \App\Models\Category::withCount('posts')
                ->get(['id', 'name']);

            return response()->json([
                'message' => 'Số lượng bài viết theo chuyên mục (bao gồm cả chuyên mục không có bài viết)',
                'data' => $categories
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Lỗi khi truy vấn dữ liệu',
                'error' => $e->getMessage()
            ], 500);
        }
    }


}
