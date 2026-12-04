<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommentRequest;
use App\Models\Comment;
use App\Models\Customer;
use App\Services\CommentService;

class CommentController extends Controller
{
    public function __construct(private readonly CommentService $service) {}

    public function index(Customer $customer)
    {
        $this->ensureCustomer($customer);
        $comments = Comment::where('customer_id', $customer->id)->paginate(25);

        return view('customers.comments.index', compact('comments', 'customer'));
    }

    public function create(Customer $customer)
    {
        $this->ensureCustomer($customer);
        $comment = new Comment;

        return view('customers.comments.create', compact('customer', 'comment'));
    }

    public function store(StoreCommentRequest $request)
    {
        $customer = $request->route('customer');
        abort_unless($customer instanceof Customer && $customer->is_customer, 404);
        $validated = $request->validated();

        $comment = $this->service->create($validated);

        return redirect()->route('comments.index', $comment->customer)->with('success', __('Comment created successfully.'));
    }

    public function edit(Customer $customer, Comment $comment)
    {
        $this->ensureCustomer($customer);
        abort_unless($comment->customer_id === $customer->id, 404);
        return view('customers.comments.edit', compact('comment'));
    }

    public function update(StoreCommentRequest $request, Customer $customer, Comment $comment)
    {
        $this->ensureCustomer($customer);
        abort_unless($comment->customer_id === $customer->id, 404);
        $validated = $request->validated();
        $this->service->update($comment, $validated);

        return redirect()->route('comments.index', $customer)->with('success', __('Comment updated successfully.'));
    }

    public function destroy(Customer $customer, Comment $comment)
    {
        $this->ensureCustomer($customer);
        abort_unless($comment->customer_id === $customer->id, 404);
        $this->service->delete($comment);

        return redirect()->route('comments.index', $customer)->with('success', __('Comment deleted successfully.'));
    }

    private function ensureCustomer(Customer $customer): void
    {
        abort_unless($customer->is_customer, 404);
    }
}
