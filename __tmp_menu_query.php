<?php
$pdo=new PDO('mysql:host=127.0.0.1;dbname=lbc','root','');
$stmt=$pdo->query("SELECT id,title,link,visible,parent_id,sort_order FROM menu WHERE title LIKE '%Admin%'");
foreach($stmt as $row){echo json_encode($row,JSON_UNESCAPED_SLASHES),PHP_EOL;}
