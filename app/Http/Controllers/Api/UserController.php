<?php

namespace App\Http\Controllers\Api;

use App\Actions\User\CreateUser;
use App\Actions\User\DeleteUser;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\CreateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class UserController extends Controller
{
    use AuthorizesRequests;
    
    public function __construct(
        private CreateUser $createUser,
        private DeleteUser $deleteUser
    ) {}

    /**
     * Display a listing of users.
     */
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', User::class);

        $users = User::orderBy('created_at', 'desc')->get();

        return UserResource::collection($users);
    }

    /**
     * Store a newly created user.
     */
    public function store(CreateUserRequest $request): JsonResponse
    {
        $role = $request->input('role') 
            ? UserRole::from($request->input('role'))
            : UserRole::MEMBER;

        $user = $this->createUser->execute(
            name: $request->input('name'),
            email: $request->input('email'),
            password: $request->input('password'),
            role: $role
        );

        return response()->json([
            'message' => 'User created successfully.',
            'data' => new UserResource($user)
        ], 201);
    }

    /**
     * Remove the specified user.
     */
    public function destroy(User $user): JsonResponse
    {
        $this->authorize('delete', $user);

        $this->deleteUser->execute($user);

        return response()->json([
            'message' => 'User deleted successfully.'
        ]);
    }
}