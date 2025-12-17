<?php
$pdo=new PDO('mysql:host=127.0.0.1;dbname=lbc','root','');
$sql="SELECT r.name FROM roles r JOIN user_roles ur ON ur.role_id = r.id WHERE ur.user_id = 5";
foreach($pdo->query($sql) as $row){
    echo $row['name']."\n";
}
?>
