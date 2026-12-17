<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Product;
use Illuminate\Http\Request;

/** Chat dalam aplikasi antara pembeli dan penjual (pembaruan lewat polling, tanpa layanan tambahan). */
class ChatController extends Controller
{
    private function authorizeConversation(Request $request, Conversation $conversation): void
    {
        abort_unless($conversation->includes($request->user()), 403);
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $conversations = Conversation::with(['buyer', 'seller', 'messages' => fn ($q) => $q->latest('id')->limit(1)])
            ->where(fn ($q) => $q->where('buyer_id', $user->id)->orWhere('seller_id', $user->id))
            ->orderByDesc('last_message_at')->orderByDesc('id')->get()
            ->each(fn (Conversation $c) => $c->unread = $c->unreadCountFor($user));

        return view('chat.index', compact('conversations'));
    }

    /** Pembeli memulai/lanjutkan percakapan dengan penjual sebuah produk. */
    public function start(Request $request, int $product)
    {
        $product = Product::where('is_active', true)->whereNotNull('seller_id')->findOrFail($product);
        $user = $request->user();
        abort_unless($user->role === 'buyer', 403, 'Hanya pembeli yang dapat memulai chat dari halaman produk.');

        $conversation = Conversation::between($user->id, $product->seller_id);

        return redirect()->route('chat.show', ['conversation' => $conversation, 'produk' => $product->id]);
    }

    public function show(Request $request, Conversation $conversation)
    {
        $this->authorizeConversation($request, $conversation);
        $user = $request->user();

        $conversation->messages()->where('sender_id', '!=', $user->id)->whereNull('read_at')->update(['read_at' => now()]);
        $messages = $conversation->messages()->with('product')->orderByDesc('id')->limit(100)->get()->reverse()->values();
        $partner = $conversation->partnerOf($user);
        $product = $request->filled('produk') ? Product::where('is_active', true)->find((int) $request->query('produk')) : null;

        return view('chat.show', compact('conversation', 'messages', 'partner', 'product'));
    }

    public function send(Request $request, Conversation $conversation)
    {
        $this->authorizeConversation($request, $conversation);
        $data = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
        ]);
        $body = trim($data['body']);
        abort_if($body === '', 422);

        $message = $conversation->post($request->user(), $body, $data['product_id'] ?? null);

        if ($request->expectsJson()) {
            return response()->json($this->payload($message->load('product'), $request));
        }

        return redirect()->route('chat.show', $conversation);
    }

    /** Polling: pesan baru setelah ID tertentu (sekaligus ditandai terbaca). */
    public function poll(Request $request, Conversation $conversation)
    {
        $this->authorizeConversation($request, $conversation);
        $user = $request->user();
        $after = (int) $request->query('after', 0);

        $messages = $conversation->messages()->with('product')->where('id', '>', $after)->orderBy('id')->limit(100)->get();
        $conversation->messages()->where('sender_id', '!=', $user->id)->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json(['messages' => $messages->map(fn (Message $m) => $this->payload($m, $request))->all()]);
    }

    private function payload(Message $m, Request $request): array
    {
        return [
            'id' => $m->id, 'mine' => $m->sender_id === $request->user()->id, 'body' => $m->body,
            'time' => $m->created_at->format('d M H:i'),
            'product' => $m->product ? ['name' => $m->product->nama_produk, 'url' => route('products.show', $m->product_id)] : null,
        ];
    }
}
