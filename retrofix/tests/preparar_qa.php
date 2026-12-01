<?php
// Crea exclusivamente una base aislada y nueva para el runner de pruebas.
if (PHP_SAPI !== 'cli') exit;
$name = getenv('RETROFIX_DB_NAME');
if (!preg_match('/^retrofix_ollama_qa_[0-9]+$/D', $name)) exit(1);
$pdo = new PDO('mysql:host=127.0.0.1;port=3308;charset=utf8mb4','root','');
$pdo->exec("CREATE DATABASE $name CHARACTER SET utf8mb4");
$pdo->exec("USE $name");
$pdo->exec(file_get_contents(__DIR__.'/../app/schema.sql'));
foreach (['administrador','cliente','especialista'] as $role) {
    $stmt=$pdo->prepare('INSERT INTO rf_users(nombre,correo,password_hash,rol) VALUES(?,?,?,?)');
    $stmt->execute(['Prueba '.$role,$role.'@qa.test',password_hash('PruebaLocal123!',PASSWORD_DEFAULT),$role]);
}
$pdo->exec("INSERT INTO rf_meta VALUES('importacion_v1','qa')");
$pdo->exec("INSERT INTO rf_products(sku,titulo,plataforma,condicion,precio,stock,arte,descripcion) VALUES('QA-H','Halo Infinite','Xbox Series','Nuevo',69900,5,'orbit','Juego de prueba para comprobar contexto')");
echo "Base QA aislada preparada.\n";
