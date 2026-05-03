<?php

namespace App\Http\Controllers;

use App\Http\Resources\CertificateResource;
use App\Models\Certificate;
use Illuminate\Http\Request;

class CertificateController extends Controller
{
    public function show(Certificate $certificate)
    {
        return (new CertificateResource($certificate));
    }
}
