<?php
namespace App\Models;
use App\Database;
class Claim {
    public static function create($item_id, $claimant_id, $message, $proof_url) {
        $stmt = Database::get()->prepare('INSERT INTO claims (item_id,claimant_id,message,proof_url,status,created_at,updated_at) VALUES (?,?,?,?,\'pending\',NOW(),NOW())');
        $stmt->execute([$item_id, $claimant_id, $message, $proof_url]);
    }
}
