
<form id="guardarDatos">
<div class="modal fade" id="dataRegister" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title" id="exampleModalLabel">Agregar Resolución</h4>
      </div>
      <div class="modal-body">
			<div id="datos_ajax_register"></div>
          <div class="form-row">
        <div class="form-group col-md-8">
            <label for="numero_resolucion" class="control-label">Número de Resolución:</label>
            <input type="text" id="numero_resolucion" class="form-control" name="numero_resolucion" required>
        </div>
        <div class="form-group col-md-4">
            <label for="Fecha_resolucion" class="control-label">Fecha de Resolución:</label>
            <input type="date" id="Fecha_resolucion" class="form-control" name="Fecha_resolucion" required>
        </div>
                     
    </div>

          
          <div class="form-row">
        <div class="form-group col-md-8">
            <label for="Vicerrector"  class="control-label">Vicerrector:</label>
            <input type="text" id="Vicerrector" class="form-control" name="Vicerrector" required>
        </div>
        <div class="form-group col-md-4">
            <label for="Encargo" class="control-label">Encargo:</label>
            <select id="Encargo" name="Encargo" class="form-control" required>
                 <option value="No">No</option>
                <option value="Si">Si</option>
               
            </select>
        </div>
              
          </div>    
          
		  <div class="form-row">
        <div class="form-group col-md-6">
            <label for="Reviso" class="control-label">Revisó:</label>
            <input type="text" id="Reviso" class="form-control" name="Reviso" required>
        </div>
        <div class="form-group col-md-6">
            <label for="Elaboro" class="control-label">Elaboró:</label>
            <input type="text" id="Elaboro" name="Elaboro" class="form-control" required>
        </div>
    </div>
    
      		  <div class="form-row">
        <div class="form-group col-md-6">
            <label for="vigencia" class="control-label">Vigencia:</label>
            <input type="text" id="vigencia" class="form-control" name="vigencia" required>
        </div>
        <div class="form-group col-md-6">
            <label for="periodo" class="control-label">Periodo:</label>
            <select id="periodo" name="periodo" class="form-control" required>
                        <option value="i">I</option>
                        <option value="ii">II</option>
                    </select>
        </div>
    </div>
    
          
       <div class="form-group col-md-13">
            <label for="vinculacion" class="control-label">Tipo nomina:</label>
            <select id="vinculacion" name="vinculacion" class="form-control" required>
                <option value="catedra">Cátedra</option>
                <option value="ocasional">Ocasional</option>
               
            </select>
        </div>
          
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
        <button type="submit" class="btn btn-primary">Guardar datos</button>
      </div>
    </div>
  </div>
</div>
</form>