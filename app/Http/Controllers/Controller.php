<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'Laravel API - Categories & Products',
    description: 'API REST para la gestión de categorías y productos.'
)]
#[OA\Server(
    url: '/',
    description: 'Servidor local'
)]
abstract class Controller
{
    //
}
