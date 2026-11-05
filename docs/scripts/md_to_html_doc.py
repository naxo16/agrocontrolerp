#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
═══════════════════════════════════════════════════════════════════════════════
Script de Conversión de Markdown a Documento Formal (VARK + Feynman)
Agrícola AgrÃ­cola Demo SpA
═══════════════════════════════════════════════════════════════════════════════
Convierte cualquier archivo .md a un HTML interactivo y autónomo preparado para:
  1. Exportar a PDF en alta fidelidad (A4, saltos de página limpios, colores exactos).
  2. Pegar directamente en Microsoft Word conservando tablas, fuentes y recuadros.
"""

import sys
import os
import re
import json

def convert_md_to_formal_html(md_path, output_path=None):
    if not os.path.exists(md_path):
        print(f"Error: No existe el archivo {md_path}")
        return False

    with open(md_path, "r", encoding="utf-8") as f:
        md_content = f.read()

    # Extraer el título del documento (primer encabezado H1)
    title_match = re.search(r"^#\s+(.+)$", md_content, re.MULTILINE)
    doc_title = title_match.group(1).strip() if title_match else os.path.basename(md_path)

    # Ruta del CSS
    script_dir = os.path.dirname(os.path.abspath(__file__))
    css_path = os.path.abspath(os.path.join(script_dir, "..", "styles", "vark-feynman-docs.css"))
    
    css_content = ""
    if os.path.exists(css_path):
        with open(css_path, "r", encoding="utf-8") as f:
            css_content = f.read()

    if output_path is None:
        base, _ = os.path.splitext(md_path)
        output_path = f"{base}.html"

    # Serializar el markdown de forma segura en JSON para JS
    md_json = json.dumps(md_content)

    html_template = f"""<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{doc_title} — ERP Agrícola</title>
  
  <!-- Estilos VARK + Feynman Integrados -->
  <style>
{css_content}

    /* Barra Superior Flotante para Acciones Rápidas (Oculta al Imprimir) */
    .top-action-bar {{
      position: sticky;
      top: 0;
      z-index: 1000;
      background: #0f2744;
      color: #ffffff;
      padding: 0.65rem 1.5rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
      box-shadow: 0 2px 10px rgba(0,0,0,0.15);
      font-family: 'Plus Jakarta Sans', sans-serif;
    }}
    .top-action-bar-title {{
      font-size: 0.88rem;
      font-weight: 600;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }}
    .top-action-btns {{
      display: flex;
      gap: 0.75rem;
    }}
    .btn-action {{
      background: #10b981;
      color: #ffffff;
      border: none;
      padding: 0.4rem 0.9rem;
      border-radius: 4px;
      font-size: 0.82rem;
      font-weight: 700;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 0.4rem;
      transition: background 0.15s ease-in-out;
    }}
    .btn-action:hover {{
      background: #059669;
    }}
    .btn-word {{
      background: #2563eb;
    }}
    .btn-word:hover {{
      background: #1d4ed8;
    }}
    @media print {{
      .top-action-bar {{
        display: none !important;
      }}
    }}
  </style>

  <!-- Bibliotecas de Renderizado: Marked (Markdown) + Mermaid (Diagramas) + KaTeX (Fórmulas) -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.8/dist/katex.min.css">
  <script src="https://cdn.jsdelivr.net/npm/marked@9.1.2/marked.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/mermaid@10.6.1/dist/mermaid.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/katex@0.16.8/dist/katex.min.js"></script>
</head>
<body>

  <!-- Barra de Herramientas de Exportación -->
  <div class="top-action-bar no-print">
    <div class="top-action-bar-title">
      <span>🌱 ERP Agrícola Cosecha &amp; Gestión</span>
      <span style="opacity:0.5;">|</span>
      <span>{doc_title}</span>
    </div>
    <div class="top-action-btns">
      <button class="btn-action btn-word" onclick="copyForWord()">📋 Copiar para Word</button>
      <button class="btn-action" onclick="window.print()">🖨️ Guardar como PDF / Imprimir</button>
    </div>
  </div>

  <main class="document-container">
    <article id="doc-render-target" class="markdown-body">
      <!-- El contenido formateado se inyecta dinámicamente aquí -->
      <p style="text-align:center; padding:2rem; color:#64748b;">Cargando y renderizando documento formal...</p>
    </article>
  </main>

  <script>
    // Inicializar Mermaid para diagramas de flujo y arquitectura
    mermaid.initialize({{
      startOnLoad: false,
      theme: 'neutral',
      fontFamily: 'Plus Jakarta Sans, sans-serif'
    }});

    const rawMarkdown = {md_json};

    document.addEventListener("DOMContentLoaded", function() {{
      const target = document.getElementById("doc-render-target");
      
      // Configurar marcado seguro de Markdown
      marked.setOptions({{
        gfm: true,
        breaks: false,
        headerIds: true
      }});

      // Preprocesar diagramas Mermaid en bloques de código
      let processed = rawMarkdown.replace(/```mermaid([\\s\\S]*?)```/g, function(match, code) {{
        return '<div class="mermaid">' + code.trim() + '</div>';
      }});

      // Preprocesar fórmulas LaTeX KaTeX $$ ... $$ y $ ... $
      processed = processed.replace(/\\$\\$([\\s\\S]*?)\\$\\$/g, function(match, math) {{
        try {{
          return '<div style="text-align:center; margin:1rem 0;">' + katex.renderToString(math.trim(), {{ displayMode: true }}) + '</div>';
        }} catch(e) {{
          return match;
        }}
      }});
      processed = processed.replace(/\\$([^$\\n]+)\\$/g, function(match, math) {{
        try {{
          return katex.renderToString(math.trim(), {{ displayMode: false }});
        }} catch(e) {{
          return match;
        }}
      }});

      // Renderizar a HTML
      target.innerHTML = marked.parse(processed);

      // Post-procesar alertas estilo GitHub [!NOTE], [!TIP], etc.
      const blockquotes = target.querySelectorAll("blockquote");
      blockquotes.forEach(bq => {{
        const text = bq.innerHTML;
        if (text.includes("[!NOTE]")) {{
          bq.classList.add("alert-note");
          bq.innerHTML = text.replace("[!NOTE]", "<strong>ℹ️ NOTA:</strong>");
        }} else if (text.includes("[!TIP]")) {{
          bq.classList.add("alert-tip");
          bq.innerHTML = text.replace("[!TIP]", "<strong>💡 CONSEJO PRÁCTICO:</strong>");
        }} else if (text.includes("[!IMPORTANT]")) {{
          bq.classList.add("alert-important");
          bq.innerHTML = text.replace("[!IMPORTANT]", "<strong>📌 IMPORTANTE:</strong>");
        }} else if (text.includes("[!WARNING]")) {{
          bq.classList.add("alert-warning");
          bq.innerHTML = text.replace("[!WARNING]", "<strong>⚠️ ADVERTENCIA:</strong>");
        }} else if (text.includes("[!CAUTION]")) {{
          bq.classList.add("alert-caution");
          bq.innerHTML = text.replace("[!CAUTION]", "<strong>🛑 PRECAUCIÓN:</strong>");
        }}
      }});

      // Renderizar Mermaid
      setTimeout(() => {{
        mermaid.run();
      }}, 100);
    }});

    // Función para copiar con formato enriquecido directo a Microsoft Word
    function copyForWord() {{
      const target = document.getElementById("doc-render-target");
      const htmlContent = target.innerHTML;
      
      const blob = new Blob([htmlContent], {{ type: 'text/html' }});
      const textBlob = new Blob([target.innerText], {{ type: 'text/plain' }});

      if (navigator.clipboard && window.ClipboardItem) {{
        const item = new ClipboardItem({{
          'text/html': blob,
          'text/plain': textBlob
        }});
        navigator.clipboard.write([item]).then(() => {{
          alert("¡Copiado con éxito! Ahora abre Microsoft Word y presiona Ctrl + V para pegar con diseño completo, tablas y colores.");
        }}).catch(err => {{
          console.error("Error al copiar al portapapeles: ", err);
          fallbackCopy();
        }});
      }} else {{
        fallbackCopy();
      }}
    }}

    function fallbackCopy() {{
      const target = document.getElementById("doc-render-target");
      const range = document.createRange();
      range.selectNode(target);
      window.getSelection().removeAllRanges();
      window.getSelection().addRange(range);
      document.execCommand("copy");
      window.getSelection().removeAllRanges();
      alert("¡Contenido seleccionado y copiado! Puedes pegarlo en Word con Ctrl + V.");
    }}
  </script>
</body>
</html>
"""

    with open(output_path, "w", encoding="utf-8") as f:
        f.write(html_template)

    print(f"[OK] Documento formal generado exitosamente en: {output_path}")
    return True

if __name__ == "__main__":
    if len(sys.argv) > 1:
        md_file = sys.argv[1]
        out_file = sys.argv[2] if len(sys.argv) > 2 else None
        convert_md_to_formal_html(md_file, out_file)
    else:
        # Si no se pasan argumentos, convertir la plantilla de ejemplo y el documento SDLC
        script_dir = os.path.dirname(os.path.abspath(__file__))
        tpl_path = os.path.abspath(os.path.join(script_dir, "..", "templates", "PLANTILLA_DOCUMENTO_VARK_FEYNMAN.md"))
        sdlc_path = os.path.abspath(os.path.join(script_dir, "..", "lifecycle", "01_SDLC_ESTANDARES_Y_BUENAS_PRACTICAS.md"))
        
        convert_md_to_formal_html(tpl_path)
        convert_md_to_formal_html(sdlc_path)
