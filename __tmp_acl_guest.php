<?php
$pdo=new PDO('mysql:host=127.0.0.1;dbname=lbc','root','');
$guestId=$pdo->query("SELECT id FROM roles WHERE LOWER(name)='guest' LIMIT 1")->fetchColumn();
if(!$guestId){echo "no guest\n";exit;}
$stmt=$pdo->prepare("SELECT resource,access_level FROM acl WHERE role_id=:rid ORDER BY resource");
$stmt->execute(['rid'=>$guestId]);
foreach($stmt as $row){echo $row['resource'],"|",$row['access_level'],"\n";}
