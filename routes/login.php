<?php
require_once __DIR__ ."/../db.php";
require_once __DIR__ ."/auth.php";

$method = $_SERVER['REQUEST_METHOD'];

if($method !== 'POST') {
    throw new OtherError('Accept POST Only');
}

$data = json_decode(file_get_contents("php://input"), true);
$pdo = get_connection();
$userID = $data['userID'] ?? '';
$pw = $data['pw'] ?? '';
login($pdo, $userID, $pw);
echo json_encode(["message" => "login successed"], JSON_UNESCAPED_UNICODE);

?>