<?php
namespace App\Controllers;
use App\Models\Faculty;
use App\Utils\Response;
class FacultyController {
    public function index() {
        Response::json(Faculty::all());
    }
}
