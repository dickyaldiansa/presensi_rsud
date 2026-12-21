<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MessageController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $user->receivedMessages()->whereNull('read_at')->update(['read_at' => now()]);
        $messages = Message::with(['sender', 'recipient'])
            ->where(fn ($query) => $query->where('sender_id', $user->id)->orWhere('recipient_id', $user->id))
            ->latest()->paginate(20);

        return view('messages.index', [
            'messages' => $messages,
            'recipients' => $user->is_admin ? User::where('is_admin', false)->where('account_status', 'active')->orderBy('name')->get(['id', 'name', 'employee_id', 'department', 'position']) : collect(),
            'administrator' => $user->is_admin ? null : User::where('is_admin', true)->orderBy('id')->first(),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $rules = ['subject' => ['required', 'string', 'max:150'], 'body' => ['required', 'string', 'min:2', 'max:3000']];
        if ($user->is_admin) {
            $rules['recipient_id'] = ['required'];
        }
        $data = $request->validate($rules);

        if ($user->is_admin && $data['recipient_id'] === 'all') {
            $recipientIds = User::where('is_admin', false)->where('account_status', 'active')->pluck('id');
            if ($recipientIds->isEmpty()) {
                throw ValidationException::withMessages(['recipient_id' => 'Belum ada pegawai yang dapat menerima pesan.']);
            }

            $now = now();
            DB::transaction(function () use ($recipientIds, $user, $data, $now) {
                $recipientIds->chunk(500)->each(function ($ids) use ($user, $data, $now) {
                    Message::insert($ids->map(fn ($id) => [
                        'sender_id' => $user->id,
                        'recipient_id' => $id,
                        'subject' => $data['subject'],
                        'body' => $data['body'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ])->all());
                });
            });

            return back()->with('success', 'Pesan berhasil dikirim ke '.$recipientIds->count().' pegawai.');
        }

        $recipient = $user->is_admin && ctype_digit((string) ($data['recipient_id'] ?? ''))
            ? User::where('is_admin', false)->where('account_status', 'active')->find((int) $data['recipient_id'])
            : User::where('is_admin', true)->orderBy('id')->first();
        if (! $recipient || ($user->is_admin && $recipient->is_admin) || (! $user->is_admin && ! $recipient->is_admin)) {
            throw ValidationException::withMessages(['recipient_id' => 'Penerima pesan tidak valid.']);
        }
        Message::create(['sender_id' => $user->id, 'recipient_id' => $recipient->id, 'subject' => $data['subject'], 'body' => $data['body']]);

        return back()->with('success', 'Pesan berhasil dikirim.');
    }
}
