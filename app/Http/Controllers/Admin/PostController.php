<?php

namespace App\Http\Controllers\Admin;

use App\Models\Post;
use Illuminate\Http\Request;

/**
 * /admin/posts: thêm / sửa / xoá bài viết (kèm upload ảnh vào uploads/posts/).
 */
class PostController extends AdminController
{
    private const FOLDER = 'posts';

    public function index()
    {
        // Tất cả bài (kể cả bản nháp), mới nhất lên đầu
        $posts = Post::withAuthor()->orderByDesc('posts.id')->paginate(self::PER_PAGE);

        return view('admin.posts.list', ['posts_list' => $posts] + $this->pageData($posts));
    }

    public function create()
    {
        return view('admin.posts.add');
    }

    public function store(Request $request)
    {
        $this->validateRequest($request);

        $row = $this->formData($request);
        $row['slug'] = $this->makeSlug($request, 'posts', $row['title']);
        $row['image'] = $this->storeImage($request, self::FOLDER);
        Post::create($row);

        return redirect('admin/posts')->with('success', 'Thêm bài viết thành công!');
    }

    public function edit(int $id)
    {
        $post = Post::withAuthor()->where('posts.id', $id)->first();
        if (!$post) {
            return redirect('admin/posts')->with('error', 'Bài viết không tồn tại');
        }

        return view('admin.posts.editPost', ['post' => $post]);
    }

    public function update(Request $request, int $id)
    {
        $post = Post::find($id);
        if (!$post) {
            return redirect('admin/posts')->with('error', 'Bài viết không tồn tại');
        }

        $this->validateRequest($request);

        $row = $this->formData($request);
        $row['slug'] = $this->makeSlug($request, 'posts', $row['title'], $id);
        if ($image = $this->storeImage($request, self::FOLDER)) {
            $this->deleteImage(self::FOLDER, $post->image);
            $row['image'] = $image;
        }
        $post->update($row);

        return redirect('admin/posts')->with('success', 'Cập nhật bài viết thành công!');
    }

    public function destroy(int $id)
    {
        $post = Post::find($id);
        if (!$post) {
            return redirect('admin/posts')->with('error', 'Bài viết không tồn tại');
        }

        $post->delete();
        $this->deleteImage(self::FOLDER, $post->image);

        return redirect('admin/posts')->with('success', 'Đã xóa bài viết thành công');
    }

    private function validateRequest(Request $request): void
    {
        $this->validateForm($request, [
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            // Cột content kiểu TEXT: tối đa 65.535 byte (tiếng Việt 1 ký tự có thể 2-3 byte)
            'content' => ['required', 'string', function ($attribute, $value, $fail) {
                if (strlen($value) > 65000) {
                    $fail('Nội dung quá dài (tối đa khoảng 65.000 byte)');
                }
            }],
            'image' => self::IMAGE_RULE,
        ], ['title' => 'Tiêu đề', 'content' => 'Nội dung']);
    }

    private function formData(Request $request): array
    {
        return [
            'title' => trim((string) $request->input('title')),
            'content' => trim((string) $request->input('content')),
            // Checkbox "Đăng" được tick -> '1'; không tick -> 0 (bản nháp)
            'is_published' => $request->input('is_published') === '1' ? 1 : 0,
        ];
    }
}
