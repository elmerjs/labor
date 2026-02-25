<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Formulario de Resolución</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
        }
        .overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }
        .container {
            max-width: 600px;
            background-color: #fff;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            font-weight: bold;
        }
        .form-group input[type="text"],
        .form-group input[type="date"],
        .form-group select {
            width: 100%;
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
        }
        .form-group button {
            padding: 10px 20px;
            background-color: #4caf50;
            color: #fff;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .form-group button:hover {
            background-color: #45a049;
        }
    </style>
</head>
<body>
    <button id="openForm">Agregar Resolución</button>
    <div class="overlay" id="overlay">
        <div class="container">
            <h2>Formulario de Resolución</h2>
            <form action="guardar_resolucion.php" method="post">
                <div class="form-group">
                    <label for="numero_resolucion">Número de Resolución:</label>
                    <input type="text" id="numero_resolucion" name="numero_resolucion" required>
                </div>
                <div class="form-group">
                    <label for="Fecha_resolucion">Fecha de Resolución:</label>
                    <input type="date" id="Fecha_resolucion" name="Fecha_resolucion" required>
                </div>
                <div class="form-group">
                    <label for="Vicerrector">Vicerrector:</label>
                    <input type="text" id="Vicerrector" name="Vicerrector" required>
                </div>
                <!-- Agrega más campos según sea necesario -->
                <div class="form-group">
                    <button type="submit">Guardar Resolución</button>
                </div>
            </form>
            <button id="closeForm">Cerrar</button>
        </div>
    </div>

    <script>
        document.getElementById('openForm').addEventListener('click', function() {
            document.getElementById('overlay').style.display = 'flex';
        });

        document.getElementById('closeForm').addEventListener('click', function() {
            document.getElementById('overlay').style.display = 'none';
        });
    </script>
</body>
</html>