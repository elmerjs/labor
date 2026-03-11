import sys
import io
import json
import os
import time
import requests
import pandas as pd
import re

# --- Forzar salida sin buffer para que PHP pueda leer línea por línea en tiempo real ---
sys.stdout = io.TextIOWrapper(sys.stdout.buffer, encoding='utf-8')
print(" ", flush=True)

from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from selenium.webdriver.chrome.service import Service
from selenium.webdriver.chrome.options import Options
from selenium.webdriver.support.ui import Select
from webdriver_manager.chrome import ChromeDriverManager

# =============================================================================
# FUNCIÓN PARA APLICAR FILTRO DE VINCULACIÓN (VERSIÓN ROBUSTA)
# =============================================================================
def aplicar_filtro_vinculacion(driver, vinculacion_deseada):
    """
    Aplica el filtro de vinculación de forma robusta.
    vinculacion_deseada: 'CATEDRA', 'OCASIONAL' o 'PLANTA'
    """
    print("🔘 Aplicando filtro de vinculación...", flush=True)
    
    # Mapeo de tipos a IDs de input
    checkbox_ids = {
        'CATEDRA': 'filtroTipoVinculacion:1',
        'OCASIONAL': 'filtroTipoVinculacion:0',
        'PLANTA': 'filtroTipoVinculacion:2'
    }
    
    if vinculacion_deseada not in checkbox_ids:
        print("⚠️ Vinculación no reconocida.", flush=True)
        return

    target_id = checkbox_ids[vinculacion_deseada]

    # Esperar a que al menos un label esté presente (son visibles y más fiables)
    try:
        WebDriverWait(driver, 20).until(
            EC.presence_of_element_located((By.XPATH, "//label[starts-with(@for, 'filtroTipoVinculacion:')]"))
        )
        print("  - Checkboxes detectados.", flush=True)
    except:
        print("⚠️ No se detectaron checkboxes. Continuando sin filtro...", flush=True)
        return

    time.sleep(1)  # Pequeña pausa para estabilidad

    for intento in range(3):
        try:
            print(f"  - Intento {intento+1}", flush=True)

            # Obtener estado actual del input mediante JS
            estado_actual = driver.execute_script(f"return document.getElementById('{target_id}').checked;")
            if estado_actual:
                print("  - Ya estaba seleccionado", flush=True)
                return

            # Desmarcar todos los checkboxes mediante JS
            driver.execute_script("""
                document.querySelectorAll("input[name='filtroTipoVinculacion']")
                .forEach(cb => cb.checked = false);
            """)
            time.sleep(0.5)

            # Hacer clic en el label correspondiente
            label_xpath = f"//label[@for='{target_id}']"
            label = WebDriverWait(driver, 5).until(
                EC.element_to_be_clickable((By.XPATH, label_xpath))
            )
            driver.execute_script("arguments[0].click();", label)
            time.sleep(1)

            # Verificar que se haya seleccionado
            estado_final = driver.execute_script(f"return document.getElementById('{target_id}').checked;")
            if estado_final:
                print(f"✅ {vinculacion_deseada} seleccionado correctamente", flush=True)
                return
            else:
                print("  - No se seleccionó, reintentando...", flush=True)

        except Exception as e:
            print(f"  - Error en intento {intento+1}: {str(e)[:100]}", flush=True)
            time.sleep(2)

    print("❌ No se pudo aplicar el filtro de vinculación (continuando sin él)", flush=True)


# =============================================================================
# 1. RECIBIR ARGUMENTOS DESDE PHP
# =============================================================================
if len(sys.argv) < 3:
    print("❌ Error: Faltan argumentos (json_path, excel_simple_path)", flush=True)
    sys.exit(1)

json_path = sys.argv[1]
excel_simple_path = sys.argv[2]

with open(json_path, 'r', encoding='utf-8') as f:
    form_data = json.load(f)

upload_url = "http://localhost/labor/dt_ss/upload_excel_b.php"
DOWNLOAD_DIR = os.path.join(os.getcwd(), "temp_downloads")
if not os.path.exists(DOWNLOAD_DIR):
    os.makedirs(DOWNLOAD_DIR)
else:
    # Limpiar descargas previas para evitar confusiones
    for f in os.listdir(DOWNLOAD_DIR):
        if f.endswith('.xlsx') or f.endswith('.crdownload'):
            os.remove(os.path.join(DOWNLOAD_DIR, f))

print(f"✅ Python iniciado. Preparando resolución: {form_data.get('numero_resolucion')}", flush=True)

# =============================================================================
# 2. CONFIGURACIÓN DEL PROXY Y SELENIUM
# =============================================================================
proxy_address = "http://proxy.unicauca.edu.co:3128"
os.environ['http_proxy'] = proxy_address
os.environ['https_proxy'] = proxy_address
os.environ['NO_PROXY'] = 'localhost,127.0.0.1,::1,localhost.unicauca.edu.co'

chrome_options = Options()
chrome_options.add_argument("--ignore-certificate-errors")
chrome_options.add_argument("--window-size=1920,1080")
chrome_options.add_argument("--disable-gpu")
chrome_options.add_argument(f'--proxy-server={proxy_address.replace("http://", "")}')
chrome_options.add_argument('--proxy-bypass-list=localhost,127.0.0.1,::1,localhost.unicauca.edu.co')

chrome_options.add_experimental_option("prefs", {
    "download.default_directory": DOWNLOAD_DIR,
    "download.prompt_for_download": False,
    "download.directory_upgrade": True
})

try:
    print("🌐 Accediendo a Puntos Docentes a través del proxy...", flush=True)
    driver = webdriver.Chrome(service=Service(ChromeDriverManager().install()), options=chrome_options)
    driver.get("https://simcas.unicauca.edu.co/puntosDocentes/")
    
    time.sleep(3)
    
    print("🔑 Esperando que cargue el formulario de credenciales...", flush=True)
    usuario = WebDriverWait(driver, 20).until(
        EC.presence_of_element_located((By.ID, "frmLogin:usuario"))
    )
    usuario.clear()
    usuario.send_keys("zoraida")  # Reemplazar con usuario real
    
    clave = driver.find_element(By.ID, "frmLogin:contrasena")
    clave.clear()
    clave.send_keys("242834563608")  # Reemplazar con contraseña real
    
    print("🖱️ Haciendo clic en Ingresar...", flush=True)
    driver.find_element(By.CSS_SELECTOR, "#frmLogin\\:j_idt19 > span").click()
    
    time.sleep(5)
    
    print("🚀 Redirigiendo al módulo Puntos Docentes...", flush=True)
    driver.get("https://simcas.unicauca.edu.co/puntosDocentes/")
    time.sleep(5)
    
    # =========================================================================
    # SELECCIÓN DEL PERIODO (VERSIÓN ROBUSTA CON SELECT OCULTO)
    # =========================================================================
    semestre = form_data.get('Periodo', 'I')
    vigencia = form_data.get('Vigencia', '2026')
    periodo_simcas = f"{semestre}-{vigencia}"
    
    print(f"📅 Seleccionando el periodo: {periodo_simcas}...", flush=True)
    
    # Localizar el select oculto de PrimeFaces
    select_id = "filtroPeriodo_input"  # Verificar en el DOM real; podría ser solo "filtroPeriodo"
    try:
        select_element = WebDriverWait(driver, 10).until(
            EC.presence_of_element_located((By.ID, select_id))
        )
        print("  ✅ Select oculto encontrado", flush=True)
    except:
        # Intento alternativo: buscar por nombre o clase
        select_element = driver.find_element(By.CSS_SELECTOR, "select[id*='filtroPeriodo']")
        print("  ✅ Select encontrado por CSS", flush=True)
    
    # Crear objeto Select de Selenium y elegir la opción por texto visible
    select = Select(select_element)
    select.select_by_visible_text(periodo_simcas)
    
    # Disparar el evento change para activar el AJAX de PrimeFaces
    driver.execute_script("arguments[0].dispatchEvent(new Event('change'));", select_element)
    print("  ✅ Evento change disparado", flush=True)
    
    # Esperar a que el panel de checkboxes se actualice
    try:
        WebDriverWait(driver, 15).until(
            EC.presence_of_element_located((By.CSS_SELECTOR, "#pnlFiltroTipoVinculacion input[type='checkbox']"))
        )
        print("  ✅ Panel de checkboxes actualizado", flush=True)
    except:
        print("  ⚠️ No se detectó la actualización del panel, continuando...", flush=True)
    
    # =========================================================================
    # APLICAR FILTRO DE VINCULACIÓN
    # =========================================================================
    aplicar_filtro_vinculacion(driver, form_data.get('Vinculacion', '').upper())

    # =========================================================================
    # BOTÓN DE FILTRAR
    # =========================================================================
    print("🔎 Filtrando resultados...", flush=True)
    boton_filtrar = driver.find_element(By.ID, "btnBuscar")
    driver.execute_script("arguments[0].click();", boton_filtrar)
    
    # Esperar a que la tabla cargue (puede mejorarse con una espera dinámica)
    print("⏳ Esperando que cargue la tabla (8 segundos)...", flush=True)
    time.sleep(8) 
    
    # =========================================================================
    # BOTÓN DE EXCEL Y DESCARGA CON ESPERA DINÁMICA
    # =========================================================================
    print("🔽 Solicitando descarga del Excel...", flush=True)
    driver.execute_cdp_cmd('Page.setDownloadBehavior', {'behavior': 'allow', 'downloadPath': DOWNLOAD_DIR})
    
    boton_excel = driver.find_element(By.ID, "listado:j_idt75")
    driver.execute_script("arguments[0].click();", boton_excel)
    
    print("⏳ Esperando que la descarga se complete...", flush=True)
    timeout = 180  # 3 minutos
    start_time = time.time()
    archivo_full = None

    while time.time() - start_time < timeout:
        archivos = [f for f in os.listdir(DOWNLOAD_DIR) if f.endswith('.xlsx')]
        if archivos:
            archivo_full = max([os.path.join(DOWNLOAD_DIR, f) for f in archivos], key=os.path.getctime)
            if not archivo_full.endswith('.crdownload'):
                print(f"\n✅ Archivo descargado: {os.path.basename(archivo_full)}", flush=True)
                break
        time.sleep(2)
        print(".", end='', flush=True)

    if not archivo_full:
        raise Exception("No se detectó la descarga del Excel")

    # =========================================================================
    # 3. PANDAS: PROCESAR EXCEL
    # =========================================================================
    print("\n🔀 Procesando el Excel descargado...", flush=True)
    
    import warnings
    warnings.filterwarnings("ignore", category=FutureWarning)
    warnings.filterwarnings("ignore", category=UserWarning)

    df_simple = pd.read_excel(excel_simple_path, header=None)
    cedulas_lista = df_simple.iloc[:, 0].astype(str).str.strip().tolist()
    df_full = pd.read_excel(archivo_full)
    
    col_cedula = df_full.columns[3]
    df_filtrado = df_full[df_full[col_cedula].astype(str).str.strip().isin(cedulas_lista)].copy()

    # --- FRENO: si no hay registros, abortar ---
    if df_filtrado.empty:
        print("❌ No se encontraron registros para las cédulas proporcionadas. Verifique que las cédulas existan en el sistema para el periodo seleccionado.", flush=True)
        sys.exit(0)

    # Determinar tipo de vinculación
    vinculacion_tipo = form_data.get('Vinculacion', '').upper()

    if vinculacion_tipo == 'PLANTA':
        # =====================================================================
        # Para Planta: no se realiza ninguna extracción adicional.
        # Se guarda el Excel filtrado tal cual.
        # =====================================================================
        archivo_filtrado = os.path.join(DOWNLOAD_DIR, f"Filtrado_{form_data.get('numero_resolucion')}.xlsx")
        df_filtrado.to_excel(archivo_filtrado, index=False)
        print(f"✅ Planta: {len(df_filtrado)} registros filtrados, listos para enviar.", flush=True)

    else:
        # =====================================================================
        # Para Cátedra y Ocasional: se ejecuta la lógica de extracción de puntos
        # a partir de la columna 'Puntos' (texto).
        # =====================================================================
        print("🔀 Reconstruyendo columnas con lógica de Cátedra/Ocasional...", flush=True)

        # --- FUNCIONES DE EXTRACCIÓN (igual que antes) ---
        def extraer_valor(texto, etiqueta):
            patron = fr"(?<!OID\s)\b{etiqueta}\s*:\s*([^\n\r\t,]+)"
            match = re.search(patron, str(texto))
            return match.group(1).strip() if match else ""

        def obtener_bloque_periodo(texto_puntos, anio_buscado, periodo_buscado):
            bloques = str(texto_puntos).split('-----------------------------------------------------------------------------')
            for bloque in bloques:
                if not bloque.strip(): continue
                anio_blk = extraer_valor(bloque, "Año")
                periodo_blk = extraer_valor(bloque, "Periodo")
                if anio_blk == str(anio_buscado) and str(periodo_buscado) in periodo_blk:
                    return bloque
            return bloques[0] if bloques else ""

        def desglosar_estudios_historico(texto_estudios):
            pre = 0.0
            pos = 0.0
            bloques = str(texto_estudios).split('-----------------------------------------------------------------------------')
            for bloque in bloques:
                if not bloque.strip(): continue
                pts_match = re.search(r'Puntos:\s*([\d\.]+)', bloque)
                if pts_match:
                    puntos = float(pts_match.group(1))
                    if re.search(r'Pregrado', bloque, re.IGNORECASE): pre += puntos
                    else: pos += puntos
            return pre, pos

        anio_res = form_data.get('Vigencia', '2026') 
        periodo_res = form_data.get('Periodo', 'I') 
        periodo_completo = f"{periodo_res}-{anio_res}" 

        for index, row in df_filtrado.iterrows():
            txt_puntos = str(row['Puntos'])
            txt_estudios = str(row['Estudios'])
            
            txt_estudios_limpio = re.sub(r'Puntos:\s*[\d\.]+', '', txt_estudios)
            df_filtrado.at[index, 'Estudios'] = txt_estudios_limpio.strip()

            bloque_actual = obtener_bloque_periodo(txt_puntos, anio_res, periodo_completo)
            
            vinculacion = extraer_valor(bloque_actual, "Tipo de Vinculación")
            categoria = extraer_valor(bloque_actual, "Categoría")
            pts_cat = float(extraer_valor(bloque_actual, "Puntos Categoría") or 0)
            pts_est_total = float(extraer_valor(bloque_actual, "Puntos Estudios") or 0)
            pts_exp = float(extraer_valor(bloque_actual, "Puntos Experiencia") or 0)
            pts_pro = float(extraer_valor(bloque_actual, "Puntos Producción") or 0)

            if "Catedrático" in vinculacion:
                df_filtrado.at[index, 'Puntos Estudios Pregrado'] = 0
                df_filtrado.at[index, 'Puntos Estudios Posgrado'] = pts_est_total
            else:
                pre_h, pos_h = desglosar_estudios_historico(txt_estudios)
                if abs((pre_h + pos_h) - pts_est_total) < 0.1:
                    df_filtrado.at[index, 'Puntos Estudios Pregrado'] = pre_h
                    df_filtrado.at[index, 'Puntos Estudios Posgrado'] = pos_h
                else:
                    df_filtrado.at[index, 'Puntos Estudios Pregrado'] = pts_est_total
                    df_filtrado.at[index, 'Puntos Estudios Posgrado'] = 0

            df_filtrado.at[index, 'Vigencia'] = anio_res
            df_filtrado.at[index, 'Descripción'] = periodo_completo
            df_filtrado.at[index, 'Tipo'] = vinculacion
            df_filtrado.at[index, 'Nombre'] = categoria
            df_filtrado.at[index, 'Puntos Categoría'] = pts_cat
            df_filtrado.at[index, 'Puntos Experiencia'] = pts_exp
            df_filtrado.at[index, 'Puntos Producción'] = pts_pro
            df_filtrado.at[index, 'Total Puntos'] = pts_cat + pts_est_total + pts_exp + pts_pro

        archivo_filtrado = os.path.join(DOWNLOAD_DIR, f"Filtrado_{form_data.get('numero_resolucion')}.xlsx")
        df_filtrado.to_excel(archivo_filtrado, index=False)
        print(f"✅ Reconstrucción terminada con éxito. ({len(df_filtrado)} registros)", flush=True)

    # =========================================================================
    # 4. ENVIAR A UPLOAD_EXCEL_B.PHP
    # =========================================================================
    print("📤 Enviando datos filtrados al procesador PHP final...", flush=True)

    from requests.adapters import HTTPAdapter
    from urllib3.util.retry import Retry

    session = requests.Session()
    retries = Retry(total=3, backoff_factor=1, status_forcelist=[500, 502, 503, 504])
    session.mount('http://', HTTPAdapter(max_retries=retries))

    with open(archivo_filtrado, 'rb') as f:
        archivos = {'file': (os.path.basename(archivo_filtrado), f, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')}
        
        respuesta = session.post(upload_url, data=form_data, files=archivos, timeout=300)

        # Buscar ID de la resolución
        print("🔍 Buscando ID de la resolución en la respuesta...", flush=True)
        match_id = re.search(r'ID_RESOLUCION_CREADA:\s*(\d+)', respuesta.text)
        if not match_id:
            match_id = re.search(r'(\d+)', respuesta.text)
        
        if match_id:
            id_creado = match_id.group(1)
            print(f"ID_RESOLUCION: {id_creado}", flush=True)
            print(f"✅ Resolución creada con ID: {id_creado}", flush=True)
        else:
            print("⚠️ No se pudo extraer el ID de la respuesta.", flush=True)
            print(respuesta.text[:500], flush=True)

except Exception as e:
    print(f"❌ ERROR: {str(e)}", flush=True)
    if "driver" in locals():
        ruta_imagen = os.path.join(os.getcwd(), "error_selenium.png")
        driver.save_screenshot(ruta_imagen)
        print(f"📸 Captura guardada en error_selenium.png", flush=True)
finally:
    if "driver" in locals():
        driver.quit()
    time.sleep(0.5)