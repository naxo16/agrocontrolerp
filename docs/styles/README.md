# 🎨 Guía de Plantillas y Exportación de Documentos (VARK + Feynman)
## Agrícola AgrÃ­cola Demo SpA

Esta carpeta contiene el sistema de diseño formal para la documentación técnica, operativa y ejecutiva del ERP.

---

## 1. Archivos del Sistema

* [`docs/styles/vark-feynman-docs.css`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/docs/styles/vark-feynman-docs.css): Hoja de estilos CSS completa con variables corporativas, diseño editorial A4, componentes Feynman (cajas de intuición, analogías), componentes VARK (V: visual/KPIs, A: audio/diálogos, R: lectura/tablas, K: kinestésico/pasos y checklists) y optimización para impresión `@media print`.
* [`docs/templates/PLANTILLA_DOCUMENTO_VARK_FEYNMAN.md`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/docs/templates/PLANTILLA_DOCUMENTO_VARK_FEYNMAN.md): Plantilla Markdown de referencia lista para copiar y adaptar.
* [`docs/scripts/md_to_html_doc.py`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/docs/scripts/md_to_html_doc.py): Script en Python que transforma cualquier archivo Markdown (`.md`) en un HTML autónomo imprimible.

---

## 2. Cómo Convertir Documentos Markdown

### Paso 1: Ejecutar el conversor
Desde la terminal en la raíz del proyecto, ejecuta:

```powershell
python docs/scripts/md_to_html_doc.py docs/lifecycle/01_SDLC_ESTANDARES_Y_BUENAS_PRACTICAS.md
```

Esto generará automáticamente el archivo `.html` en la misma ubicación.

---

## 3. Cómo Exportar a PDF

1. Haz doble clic en el archivo `.html` generado para abrirlo en **Google Chrome** o **Microsoft Edge**.
2. Haz clic en el botón superior **"🖨️ Guardar como PDF / Imprimir"** (o presiona `Ctrl + P`).
3. En el diálogo de impresión:
   * **Destino:** `Guardar como PDF`.
   * **Diseño:** `Vertical`.
   * **Tamaño de papel:** `A4`.
   * **Márgenes:** `Predeterminado` (el CSS ya define 20mm/15mm con cabeceras y pie de página).
   * **Gráficos de fondo:** Asegúrate de que la casilla esté **marcada**.
4. Haz clic en **Guardar**. Obtendrás un PDF formal con diagramas vectoriales, tablas cebradas y saltos de página limpios.

---

## 4. Cómo Exportar o Pegar en Microsoft Word

### Método Rápido (Recomendado):
1. Abre el archivo `.html` en el navegador.
2. Haz clic en el botón superior **"📋 Copiar para Word"**.
3. Abre un documento en blanco en **Microsoft Word** y presiona `Ctrl + V`.
4. Word importará nativamente el diseño, conservando tablas con formato, encabezados, colores corporativos y cajas de intuición.

### Método Alternativo:
En Word, ve a `Archivo > Abrir > Examinar`, selecciona el archivo `.html` generado y Word lo convertirá automáticamente a formato `.docx` editable.
