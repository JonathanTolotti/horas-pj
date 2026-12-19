<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\CompanyResource;
use App\Http\Requests\StoreCompanyRequest;
use App\Models\Company;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $companies = Company::forUser($request->user()->id)
            ->orderBy('name')
            ->get();

        return response()->json(['data' => CompanyResource::collection($companies)]);
    }

    public function store(StoreCompanyRequest $request): JsonResponse
    {
        $company = Company::create(array_merge(
            $request->validated(),
            ['user_id' => $request->user()->id]
        ));

        return (new CompanyResource($company))->response()->setStatusCode(201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $company = Company::forUser($request->user()->id)->findOrFail($id);

        return response()->json(['data' => new CompanyResource($company)]);
    }

    public function update(StoreCompanyRequest $request, int $id): JsonResponse
    {
        $company = Company::forUser($request->user()->id)->findOrFail($id);
        $company->update($request->validated());

        return response()->json(['data' => new CompanyResource($company->fresh())]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $company = Company::forUser($request->user()->id)->findOrFail($id);
        $company->delete();

        return response()->json(['message' => 'Empresa excluída com sucesso.']);
    }
}
