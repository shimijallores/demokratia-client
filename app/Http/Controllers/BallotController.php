<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class BallotController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Ballot');
    }
}
