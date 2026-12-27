<?php

define("DBHOST", "localhost");
define("DBNAME", "sine_web_db");
define("DBUSER", "root");
define("DBPASS", "");

define(
    "DBCONNSTRING",
    "mysql:host=" . DBHOST .
    ";dbname=" . DBNAME .
    ";charset=utf8mb4"
);

try {

    $pdo = new PDO(
        DBCONNSTRING,
        DBUSER,
        DBPASS
    );

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

}
catch (PDOException $e) {

    echo "Database connection failed.";
    exit;

}
