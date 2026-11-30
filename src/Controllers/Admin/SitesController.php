<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Http\Response;

/** Listagem de sites (o cadastro e a edição pela web chegam na Fase 3). */
final class SitesController extends AdminController
{
    public function index(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        return $this->render('admin/sites/lista', ['sites' => $this->app->sites()->all(), 'menu' => 'sites']);
    }
}
