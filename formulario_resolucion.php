<div class="overlay" id="overlay">
    <div class="container">
        <h2>Formulario de Resolución</h2>
        <form action="guardar_resolucion.php" method="post">
            <div class="form-group">
                <label for="numero_resolucion">Número de Resolución:</label>
                <input type="text" id="numero_resolucion" name="numero_resolucion" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="Fecha_resolucion">Fecha de Resolución:</label>
                <input type="date" id="Fecha_resolucion" name="Fecha_resolucion" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="Vicerrector">Vicerrector:</label>
                <input type="text" id="Vicerrector" name="Vicerrector" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="Reviso">Revisó:</label>
                <input type="text" id="Reviso" name="Reviso" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="Elaboro">Elaboró:</label>
                <input type="text" id="Elaboro" name="Elaboro" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="Vinculacion">Vinculación:</label>
                <input type="text" id="Vinculacion" name="Vinculacion" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="Periodo">Período:</label>
                <input type="text" id="Periodo" name="Periodo" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="Vigencia">Vigencia:</label>
                <input type="number" id="Vigencia" name="Vigencia" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="Encargo">Encargo:</label>
                <select id="Encargo" name="Encargo" class="form-control" required>
                    <option value="Si">Si</option>
                    <option value="No">No</option>
                </select>
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-success">Guardar Resolución</button>
                <button type="button" id="closeForm" class="btn btn-danger">Cerrar</button>
            </div>
        </form>
    </div>
</div>