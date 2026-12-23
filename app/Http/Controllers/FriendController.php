<?php

namespace App\Http\Controllers;

use App\Enums\FriendshipStatus;
use App\Models\Comment;
use App\Models\Friendship;
use App\Models\Like;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FriendController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $friends = $user->friends()
            ->where('friendships.status', FriendshipStatus::ACCEPTED->value)
            ->get();

        $posts = Post::whereIn('user_id', $friends->pluck('id'))->paginate(10);

        // Solo las solicitudes que otros usuarios me enviaron
        $pendingRequests = Friendship::where('friend_id', $user->id)
            ->where('status', FriendshipStatus::PENDING->value)
            ->with('user')
            ->get();

        $inactiveFriends = Friendship::where('user_id', $user->id)
            ->where('status', FriendshipStatus::INACTIVE->value)
            ->with('friend')
            ->get();

        return view('friends.index', compact('pendingRequests', 'friends', 'posts', 'inactiveFriends'));
    }

    /** Enviar una solicitud de amistad por correo. */
    public function store(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $user = Auth::user();
        $friend = User::where('email', $request->email)->first();

        if (!$friend) {
            return back()->with('error', 'No hay ningún usuario con ese correo.');
        }

        if ($friend->id === $user->id) {
            return back()->with('error', 'No puedes enviarte una solicitud a ti mismo.');
        }

        $exists = Friendship::where(function ($q) use ($user, $friend) {
                $q->where('user_id', $user->id)->where('friend_id', $friend->id);
            })->orWhere(function ($q) use ($user, $friend) {
                $q->where('user_id', $friend->id)->where('friend_id', $user->id);
            })->exists();

        if ($exists) {
            return back()->with('error', 'Ya existe una amistad o solicitud con este usuario.');
        }

        Friendship::create([
            'user_id' => $user->id,
            'friend_id' => $friend->id,
            'status' => FriendshipStatus::PENDING->value,
        ]);

        return back()->with('success', 'Solicitud de amistad enviada.');
    }

    /** Aceptar una solicitud recibida. */
    public function acceptRequest($friendshipId)
    {
        $friendship = $this->pendingRequestForMe($friendshipId);

        $friendship->status = FriendshipStatus::ACCEPTED->value;
        $friendship->save();

        Friendship::updateOrCreate(
            ['user_id' => Auth::id(), 'friend_id' => $friendship->user_id],
            ['status' => FriendshipStatus::ACCEPTED->value]
        );

        return back()->with('success', 'Solicitud de amistad aceptada.');
    }

    /** Rechazar una solicitud recibida. */
    public function declineRequest($friendshipId)
    {
        $this->pendingRequestForMe($friendshipId)->delete();

        return back()->with('success', 'Solicitud de amistad rechazada.');
    }

    public function reactivateFriendship($friendshipId)
    {
        $friendship = Friendship::where('user_id', Auth::id())
            ->where('status', FriendshipStatus::INACTIVE->value)
            ->findOrFail($friendshipId);

        $friendship->status = FriendshipStatus::ACCEPTED->value;
        $friendship->save();

        return back()->with('success', 'Amistad reactivada.');
    }

    /** Marcar una amistad como inactiva. */
    public function removeFriend($friendId)
    {
        $user = Auth::user();

        $friendship = Friendship::where('user_id', $user->id)
            ->where('friend_id', $friendId)
            ->first();

        if (!$friendship) {
            return back()->with('error', 'No tienes amistad con este usuario.');
        }

        $friendship->status = FriendshipStatus::INACTIVE->value;
        $friendship->save();

        // Eliminar solo lo que el amigo hizo en mis publicaciones
        $myPostIds = Post::where('user_id', $user->id)->pluck('id');

        Comment::where('user_id', $friendId)->whereIn('post_id', $myPostIds)->delete();
        Like::where('user_id', $friendId)->whereIn('post_id', $myPostIds)->delete();

        return back()->with('success', 'Amistad marcada como inactiva, comentarios y likes eliminados.');
    }

    /** Busca una solicitud pendiente dirigida al usuario autenticado. */
    private function pendingRequestForMe($friendshipId): Friendship
    {
        return Friendship::where('friend_id', Auth::id())
            ->where('status', FriendshipStatus::PENDING->value)
            ->findOrFail($friendshipId);
    }
}