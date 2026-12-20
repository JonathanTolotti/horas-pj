<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\DeleteAccountRequest;
use App\Http\Resources\Api\UserResource;
use App\Services\AccountDeletionService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MeController extends Controller
{
    public function show(Request $request): UserResource
    {
        return new UserResource($request->user()->loadMissing('subscription'));
    }

    public function destroy(DeleteAccountRequest $request, AccountDeletionService $accounts): Response
    {
        $accounts->delete($request->user());

        return response()->noContent();
    }
}
