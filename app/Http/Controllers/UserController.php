<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchUserRequest;
use App\Services\UserAdmin;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(SearchUserRequest $request, UserAdmin $admin): View
    {
        return view('admin.user.index', [
            'users' => $admin->search($request->validated(), (int) $request->input('per_page', 6)),
            'counts' => $admin->counts(),
            'filters' => $request->validated(),
            'shiftOptions' => $admin->shiftOptions(),
        ]);
    }
}
