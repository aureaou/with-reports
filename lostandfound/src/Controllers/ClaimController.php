<?php
namespace App\Controllers;
use App\Models\Claim;
use App\Utils\Response;
class ClaimController {
    public function store($item_id) {
        $message = $_POST['message'] ?? '';
        $proof_url = $_POST['proof_url'] ?? '';
        $claimant_id = null;
        Claim::create($item_id, $claimant_id, $message, $proof_url);
        Response::json(['ok' => true], 201);
    }
}
