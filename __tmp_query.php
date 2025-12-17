<?php
$pdo=new PDO('mysql:host=127.0.0.1;dbname=lbc','root','');
foreach($pdo->query("SELECT id, username FROM users WHERE username='Admin'") as $row){
    echo $row['id'].":{$row['username']}\n";
}
?>
