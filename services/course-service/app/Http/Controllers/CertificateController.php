<?php

namespace App\Http\Controllers;

use App\Http\Resources\CertificateResource;
use App\Models\Certificate;
use App\Services\CertificateService;
use Illuminate\Http\Request;

class CertificateController extends Controller
{
    public function __construct(
        public CertificateService $certificateService
    ) {
    }

    public function index(Request $request, string $userId)
    {
        $perPage = min($request->query('per_page', 9), 50);

        return CertificateResource::collection(
            $this->certificateService->getCertificates($userId, $perPage)
        );
    }

    public function show(Certificate $certificate)
    {
        return (new CertificateResource($certificate));
    }
}
