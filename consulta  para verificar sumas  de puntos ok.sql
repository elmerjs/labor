SELECT *, 
       (COALESCE(Puntosestudio, 0) + 
        COALESCE(puntosestudiop, 0) + 
        COALESCE(puntoscategoria, 0) + 
        COALESCE(puntosexper, 0) + 
        COALESCE(puntosprodasig, 0)) AS suma_calculada
FROM docentes
WHERE Resolucion = '185'
AND (
    COALESCE(Puntosestudio, 0) + 
    COALESCE(puntosestudiop, 0) + 
    COALESCE(puntoscategoria, 0) + 
    COALESCE(puntosexper, 0) + 
    COALESCE(puntosprodasig, 0)
) <> asignado;