index.php
php
<?php
// --- Configuración de la Base de Datos ---
$servername = "localhost";
$username = "tu_usuario_db"; // Cambia esto por tu usuario de MySQL
$password = "tu_contraseña_db"; // Cambia esto por tu contraseña de MySQL
$dbname = "tienda_online"; // Cambia esto por el nombre de tu base de datos

// Crear conexión
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexión
if ($conn->connect_error) {
    die("http://villanueav.atwebpages.com/: " . $conn->connect_error);
}

// --- Lógica del Carrito (Sesiones) ---
session_start(); // Iniciar o reanudar la sesión

// Inicializar el carrito si no existe
if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

// Añadir producto al carrito
if (isset($_GET['accion']) && $_GET['accion'] == 'agregar' && isset($_GET['id'])) {
    $producto_id = intval($_GET['id']);

    // Buscar el producto en la base de datos
    $sql_producto = "SELECT id, nombre, precio FROM productos WHERE id = ?";
    $stmt_producto = $conn->prepare($sql_producto);
    $stmt_producto->bind_param("i", $producto_id);
    $stmt_producto->execute();
    $resultado_producto = $stmt_producto->get_result();

    if ($resultado_producto->num_rows > 0) {
        $producto = $resultado_producto->fetch_assoc();

        // Si el producto ya está en el carrito, incrementar cantidad
        if (isset($_SESSION['carrito'][$producto_id])) {
            $_SESSION['carrito'][$producto_id]['cantidad']++;
        } else {
            // Añadir nuevo producto al carrito
            $_SESSION['carrito'][$producto_id] = [
                'id' => $producto['id'],
                'nombre' => $producto['nombre'],
                'precio' => $producto['precio'],
                'cantidad' => 1
            ];
        }
        // Redirigir para evitar reenvío del formulario
        header("Location: index.php");
        exit();
    }
    $stmt_producto->close();
}

// Eliminar producto del carrito
if (isset($_GET['accion']) && $_GET['accion'] == 'eliminar' && isset($_GET['id'])) {
    $producto_id = intval($_GET['id']);
    if (isset($_SESSION['carrito'][$producto_id])) {
        unset($_SESSION['carrito'][$producto_id]);
    }
    header("Location: index.php");
    exit();
}

// Vaciar carrito
if (isset($_GET['accion']) && $_GET['accion'] == 'vaciar') {
    $_SESSION['carrito'] = [];
    header("Location: index.php");
    exit();
}

// --- Obtener Productos de la Base de Datos ---
$productos = [];
$sql_productos = "SELECT id, nombre, precio, imagen_url FROM productos WHERE activo = TRUE";
$resultado_productos = $conn->query($sql_productos);

if ($resultado_productos->num_rows > 0) {
    while($row = $resultado_productos->fetch_assoc()) {
        $productos[] = $row;
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Tienda Online</title>
    <link rel="stylesheet" href="style.css"> <!-- Enlaza tu archivo CSS -->
    <style>
        /* Estilos básicos inline para demostración */
        body { font-family: Arial, sans-serif; margin: 20px; }
        .producto, .carrito-item { border: 1px solid #ccc; padding: 10px; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center; }
        .producto img { max-width: 100px; height: auto; margin-right: 15px; }
        .carrito { margin-top: 30px; border: 2px solid #007bff; padding: 15px; }
        .carrito h2 { margin-top: 0; }
        .btn { background-color: #007bff; color: white; padding: 8px 15px; text-decoration: none; border: none; cursor: pointer; margin-left: 5px; }
        .btn-danger { background-color: #dc3545; }
        .btn-primary { background-color: #28a745; }
        .total { font-weight: bold; font-size: 1.2em; }
    </style>
</head>
<body>

    <h1>Catálogo de Productos</h1>

    <div class="productos-lista">
        <?php if (empty($productos)): ?>
            <p>No hay productos disponibles en este momento.</p>
        <?php else: ?>
            <?php foreach ($productos as $producto): ?>
                <div class="producto">
                    <div>
                        <?php if (!empty($producto['imagen_url'])): ?>
                            <img src="<?php echo htmlspecialchars($producto['imagen_url']); ?>" alt="<?php echo htmlspecialchars($producto['nombre']); ?>">
                        <?php endif; ?>
                        <h3><?php echo htmlspecialchars($producto['nombre']); ?></h3>
                        <p>Precio: $<?php echo number_format($producto['precio'], 2); ?></p>
                    </div>
                    <a href="index.php?accion=agregar&id=<?php echo $producto['id']; ?>" class="btn btn-primary">Añadir al Carrito</a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="carrito">
        <h2>Carrito de Compras</h2>
        <?php if (empty($_SESSION['carrito'])): ?>
            <p>Tu carrito está vacío.</p>
        <?php else: ?>
            <?php
                $total_carrito = 0;
                foreach ($_SESSION['carrito'] as $item):
                    $subtotal = $item['precio'] * $item['cantidad'];
                    $total_carrito += $subtotal;
            ?>
                <div class="carrito-item">
                    <span><?php echo htmlspecialchars($item['nombre']); ?> (<?php echo $item['cantidad']; ?> x $<?php echo number_format($item['precio'], 2); ?>)</span>
                    <a href="index.php?accion=eliminar&id=<?php echo $item['id']; ?>" class="btn btn-danger">Eliminar</a>
                </div>
            <?php endforeach; ?>
            <p class="total">Total: $<?php echo number_format($total_carrito, 2); ?></p>
            <a href="index.php?accion=vaciar" class="btn btn-warning">Vaciar Carrito</a>
            <!-- Aquí podrías añadir un botón para "Proceder al Pago" -->
        <?php endif; ?>
    </div>

</body>
</html>