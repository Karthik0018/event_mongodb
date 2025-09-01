<?php
require __DIR__ . '/../vendor/autoload.php'; // Composer autoloader

function getDB() {
    $client = new MongoDB\Client("mongodb://localhost:27017"); // Replace if your MongoDB URI is different
    return $client->eventDB; // Replace 'eventDB' with your actual MongoDB database name
}
