<?php
class Connection {
    public function connect() {
        $connection = null;
        try {
            $connection = new PDO(
                "mysql:host=db-practica.c4j2eyy00fgm.us-east-1.rds.amazonaws.com;dbname=punto_venta_lugo",
                "admin",
                "Admin12345"
            );
            $connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            die("Error de conexión: " . $e->getMessage());
        }
        return $connection;
    }
}
?>