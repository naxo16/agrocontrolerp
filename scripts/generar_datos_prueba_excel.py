"""
Script generador del set de datos de prueba para ERP Agrícola Cosecha (Demo).
Simula una contratista prestadora de servicios agrícolas con:
- 12 furgones de 13 a 15 personas (170 trabajadores en total).
- Choferes / Jefes de cuadrilla vinculados con patentes chilenas y teléfonos.
- Operarios con RUT chileno verificado (Módulo 11).
- Casos de terreno reales: Teléfonos (~88% presentes, ~12% vacíos), Patentes (~82% presentes, ~18% vacíos),
  Correos (~22% presentes, ~78% vacíos), y Cuentas Bancarias (~72% CuentaRUT BancoEstado,
  ~14% Cuentas Corrientes/Vista de otros bancos, ~6% cuentas familiares y ~8% pago en efectivo/sobre).
- Genera múltiples hojas: Consolidado Flota, Base Trabajadores, Nómina Transferencias,
  Planilla Báscula Diaria (Scan), Cuadrillas Lun-Sáb y Plantilla en Blanco.
"""
import os
import random
import xlsxwriter

def calcular_dv_chileno(cuerpo_num: int) -> str:
    s = str(cuerpo_num)
    multipliers = [2, 3, 4, 5, 6, 7]
    total = 0
    m_idx = 0
    for digit in reversed(s):
        total += int(digit) * multipliers[m_idx]
        m_idx = (m_idx + 1) % len(multipliers)
    resto = 11 - (total % 11)
    if resto == 11:
        return '0'
    elif resto == 10:
        return 'K'
    else:
        return str(resto)

def formatear_rut(cuerpo_num: int) -> str:
    dv = calcular_dv_chileno(cuerpo_num)
    cuerpo_fmt = f"{cuerpo_num:,}".replace(",", ".")
    return f"{cuerpo_fmt}-{dv}"

FURGONES_CONFIG = [
    {"num": 1,  "chofer": "Sergio Parra Leiva",         "rut": 18299106, "tel": "+56 9 8986 1801", "patente": "HRTV-48", "marca": "Hyundai H1 Cosecha 1",          "capacidad": 15, "dotacion": 15},
    {"num": 2,  "chofer": "Jorge Bravo Cortés",         "rut": 13569889, "tel": "+56 9 6002 4591", "patente": "KLCW-27", "marca": "Mercedes Sprinter 314 CDI",   "capacidad": 15, "dotacion": 14},
    {"num": 3,  "chofer": "Marcelo Valenzuela Soto",    "rut": 14821394, "tel": "+56 9 7712 3456", "patente": "PZXY-84", "marca": "Peugeot Boxer Minibus",         "capacidad": 15, "dotacion": 13},
    {"num": 4,  "chofer": "Ricardo González Morales",   "rut": 16745210, "tel": "+56 9 9823 4567", "patente": "RJBK-63", "marca": "Toyota HiAce Commuter",        "capacidad": 15, "dotacion": 15},
    {"num": 5,  "chofer": "Carlos Muñoz Alarcón",       "rut": 15342189, "tel": "+56 9 8123 1101", "patente": "SDWF-19", "marca": "Ford Transit Minibus",         "capacidad": 14, "dotacion": 14},
    {"num": 6,  "chofer": "Luis Sepúlveda Peña",        "rut": 17201458, "tel": "+56 9 7234 2202", "patente": "LKMP-52", "marca": "Renault Master Minibus",       "capacidad": 15, "dotacion": 15},
    {"num": 7,  "chofer": "Pedro Araya Castro",         "rut": 16112390, "tel": "+56 9 6345 3303", "patente": "TXBC-71", "marca": "Nissan NV350 Urvan",           "capacidad": 14, "dotacion": 13},
    {"num": 8,  "chofer": "Juan Pablo Contreras Mella", "rut": 18523671, "tel": "+56 9 5456 4404", "patente": "VJNY-88", "marca": "Maxus V80 Minibus",            "capacidad": 15, "dotacion": 14},
    {"num": 9,  "chofer": "Héctor Morales Silva",       "rut": 14238910, "tel": "+56 9 4567 5505", "patente": "BKLR-34", "marca": "JAC Sunray Executive",         "capacidad": 13, "dotacion": 15},
    {"num": 10, "chofer": "Manuel Rojas Fuentes",       "rut": 15890312, "tel": "+56 9 8678 6606", "patente": "CWDP-49", "marca": "Kia Grand Carnival Agro",      "capacidad": 13, "dotacion": 13},
    {"num": 11, "chofer": "Cristian Herrera Tapia",     "rut": 17432890, "tel": "+56 9 7789 7707", "patente": "DFGZ-65", "marca": "Hyundai New H1 Gl",            "capacidad": 14, "dotacion": 14},
    {"num": 12, "chofer": "Víctor Hugo Navarro Toledo", "rut": 13910456, "tel": "+56 9 6890 8808", "patente": "FRTK-82", "marca": "Mercedes Sprinter 415",       "capacidad": 15, "dotacion": 15},
]

NOMBRES_HOMBRES = [
    "Esteban Andrés", "Rodrigo Ignacio", "Matías Hernán", "Gonzalo Javier", "Diego Alonso",
    "Alejandro Tomás", "Sebastián Felipe", "Cristóbal Andrés", "Jorge Patricio", "Fabián Mauricio",
    "Mauricio Iván", "Claudio René", "Álvaro Daniel", "Nicolás Eduardo", "Felipe Ignacio",
    "Ignacio Javier", "Camilo Alberto", "Gabriel Antonio", "Benjamín Alexis", "Lucas Emiliano",
    "Joaquín Andrés", "Maximiliano José", "Tomás Agustín", "Bastián Eduardo", "Vicente Matías"
]

NOMBRES_MUJERES = [
    "Claudia Marcela", "Patricia Elena", "Camila Andrea", "Natalia Constanza", "Daniela Paz",
    "Francisca Javiera", "Valeria Soledad", "Marcela Alejandra", "Javiera Ignacia", "Romina Elizabeth",
    "Gloria del Carmen", "Constanza Nicole", "María José", "Paulina Vanessa", "Carolina Andrea",
    "Bárbara Estefanía", "Yocelyn Abigail", "Tamara Belén", "Scarlett Danitza", "Monserrat Antonella"
]

APELLIDOS = [
    "Valenzuela", "Tapia", "Castro", "Bravo", "Orellana", "Fuenzalida", "Figueroa", "Carrasco",
    "Araya", "Bustamante", "Palma", "Villalobos", "Pavez", "Santander", "Henríquez", "Garrido",
    "Morales", "Muñoz", "Rojas", "Díaz", "Pérez", "Soto", "Contreras", "Silva", "Martínez",
    "Sepúlveda", "Rodríguez", "López", "Fuentes", "Hernández", "Torres", "Espinoza", "Castillo",
    "Reyes", "Gutiérrez", "Pizarro", "Álvarez", "Vásquez", "Sánchez", "Fernández", "Cáceres"
]

def obtener_cuenta_bancaria(rut_num, es_chofer=False, familiar_name=None):
    if es_chofer:
        return ("BancoEstado", "CuentaRUT", str(rut_num), "Propia", formatear_rut(rut_num))
    
    rnd = random.random()
    if rnd < 0.08:
        return ("Efectivo / Sobre", "Efectivo", "N/A", "Propia", "N/A")
    elif rnd < 0.15 and familiar_name:
        rut_familiar = rut_num - random.randint(100000, 500000)
        return ("BancoEstado", "CuentaRUT", str(rut_familiar), f"Familiar ({familiar_name})", formatear_rut(rut_familiar))
    elif rnd < 0.80:
        return ("BancoEstado", "CuentaRUT", str(rut_num), "Propia", formatear_rut(rut_num))
    elif rnd < 0.88:
        cta_num = str(random.randint(10000000, 99999999))
        return ("Banco Santander", "Cuenta Corriente", cta_num, "Propia", formatear_rut(rut_num))
    elif rnd < 0.94:
        cta_num = str(random.randint(100000000, 999999999))
        return ("Banco de Chile", "Cuenta Corriente", cta_num, "Propia", formatear_rut(rut_num))
    else:
        cta_num = str(random.randint(1000000, 9999999))
        return ("BCI", "Cuenta Vista", cta_num, "Propia", formatear_rut(rut_num))

def generar_excel(dest_path: str):
    random.seed(42)
    trabajadores_totales = []
    rut_base = 18450100
    global_id = 1

    for fg in FURGONES_CONFIG:
        furgon_num = fg["num"]
        chofer_nombre = fg["chofer"]
        chofer_rut = fg["rut"]
        chofer_tel = fg["tel"]
        patente = fg["patente"]
        dotacion = fg["dotacion"]
        
        chofer_banco, chofer_tipo_cta, chofer_nro_cta, chofer_titular, chofer_rut_titular = obtener_cuenta_bancaria(chofer_rut, es_chofer=True)
        kilos_chofer = round(random.uniform(95, 145), 1)
        
        trabajadores_totales.append({
            "id": f"OP-{global_id:03d}",
            "rut": formatear_rut(chofer_rut),
            "rut_num": chofer_rut,
            "nombre": chofer_nombre,
            "rol": "Chofer / Jefe Cuadrilla",
            "furgon": f"Furgón {furgon_num:02d} - Jefe {chofer_nombre.split()[1]}",
            "furgon_num": furgon_num,
            "chofer": chofer_nombre,
            "patente": patente,
            "celular": chofer_tel,
            "correo": f"{chofer_nombre.split()[0].lower()}.{chofer_nombre.split()[1].lower()}@ejemplo.com",
            "banco": chofer_banco,
            "tipo_cuenta": chofer_tipo_cta,
            "nro_cuenta": chofer_nro_cta,
            "titular_cuenta": chofer_nombre,
            "rut_titular": chofer_rut_titular,
            "modalidad": "Por kilo",
            "kilos": kilos_chofer,
            "tarifa_kilo": 600,
            "dias_jornal": 6,
            "tarifa_dia": 28000,
            "amarres": 0,
            "tarifa_amarre": 50,
            "anticipos": random.choice([0, 0, 20000, 30000]),
        })
        global_id += 1
        
        for i in range(dotacion - 1):
            rut_num = rut_base + (furgon_num * 100) + i
            es_mujer = (i % 2 == 1)
            nombre_pila = NOMBRES_MUJERES[i % len(NOMBRES_MUJERES)] if es_mujer else NOMBRES_HOMBRES[i % len(NOMBRES_HOMBRES)]
            ap1 = APELLIDOS[(furgon_num + i) % len(APELLIDOS)]
            ap2 = APELLIDOS[(furgon_num * 2 + i) % len(APELLIDOS)]
            nombre_completo = f"{nombre_pila} {ap1} {ap2}"
            
            tel = f"{random.choice(['9', '+56 9 '])}{random.randint(6000, 9999)} {random.randint(1000, 9999)}" if random.random() < 0.88 else ""
            correo = f"{nombre_pila.split()[0].lower()}.{ap1.lower()}{random.randint(10, 99)}@gmail.com" if random.random() < 0.22 else ""
            patente_op = patente if random.random() < 0.82 else ""
            
            familiar = f"Cónyuge: {NOMBRES_MUJERES[(i+3)%len(NOMBRES_MUJERES)]} {ap1}" if not es_mujer else f"Cónyuge: {NOMBRES_HOMBRES[(i+3)%len(NOMBRES_HOMBRES)]} {ap2}"
            banco, tipo_cta, nro_cta, titular_tipo, rut_titular = obtener_cuenta_bancaria(rut_num, familiar_name=familiar)
            titular_final = nombre_completo if "Propia" in titular_tipo else familiar
            
            rnd_mod = random.random()
            if rnd_mod < 0.78:
                modalidad = "Por kilo"
                kilos = round(random.uniform(75, 160), 1)
                dias = random.choice([5, 6, 6, 6])
                amarres = 0
            elif rnd_mod < 0.90:
                modalidad = "Por día"
                kilos = 0.0
                dias = random.choice([5, 6, 6])
                amarres = 0
            else:
                modalidad = "A trato"
                kilos = 0.0
                dias = 0
                amarres = random.randint(480, 780)
                
            anticipo = random.choice([0, 0, 0, 15000, 20000, 30000, 50000])
            
            trabajadores_totales.append({
                "id": f"OP-{global_id:03d}",
                "rut": formatear_rut(rut_num),
                "rut_num": rut_num,
                "nombre": nombre_completo,
                "rol": "Operario Cosechero",
                "furgon": f"Furgón {furgon_num:02d} - Jefe {chofer_nombre.split()[1]}",
                "furgon_num": furgon_num,
                "chofer": chofer_nombre,
                "patente": patente_op,
                "celular": tel,
                "correo": correo,
                "banco": banco,
                "tipo_cuenta": tipo_cta,
                "nro_cuenta": nro_cta,
                "titular_cuenta": titular_final,
                "rut_titular": rut_titular,
                "modalidad": modalidad,
                "kilos": kilos,
                "tarifa_kilo": 600,
                "dias_jornal": dias,
                "tarifa_dia": 28000,
                "amarres": amarres,
                "tarifa_amarre": 50,
                "anticipos": anticipo,
            })
            global_id += 1

    workbook = xlsxwriter.Workbook(dest_path)

    fmt_title = workbook.add_format({'font_name': 'Segoe UI', 'font_size': 14, 'bold': True, 'font_color': '#1A365D'})
    fmt_subtitle = workbook.add_format({'font_name': 'Segoe UI', 'font_size': 10, 'italic': True, 'font_color': '#4A5568'})
    fmt_card_lbl = workbook.add_format({'font_name': 'Segoe UI', 'font_size': 9, 'bold': True, 'font_color': '#4A5568', 'align': 'center', 'valign': 'vcenter', 'bg_color': '#EDF2F7', 'border': 1, 'border_color': '#CBD5E0'})
    fmt_card_val_num = workbook.add_format({'font_name': 'Segoe UI', 'font_size': 13, 'bold': True, 'font_color': '#1A365D', 'align': 'center', 'valign': 'vcenter', 'bg_color': '#EDF2F7', 'border': 1, 'border_color': '#CBD5E0', 'num_format': '#,##0" Operarios"'})
    fmt_card_val_flota = workbook.add_format({'font_name': 'Segoe UI', 'font_size': 13, 'bold': True, 'font_color': '#1A365D', 'align': 'center', 'valign': 'vcenter', 'bg_color': '#EDF2F7', 'border': 1, 'border_color': '#CBD5E0'})
    fmt_card_val_kg = workbook.add_format({'font_name': 'Segoe UI', 'font_size': 13, 'bold': True, 'font_color': '#1A365D', 'align': 'center', 'valign': 'vcenter', 'bg_color': '#EDF2F7', 'border': 1, 'border_color': '#CBD5E0', 'num_format': '#,##0.0" kg"'})
    fmt_card_val_curr = workbook.add_format({'font_name': 'Segoe UI', 'font_size': 13, 'bold': True, 'font_color': '#1A365D', 'align': 'center', 'valign': 'vcenter', 'bg_color': '#EDF2F7', 'border': 1, 'border_color': '#CBD5E0', 'num_format': '"$" #,##0'})

    fmt_hdr_navy = workbook.add_format({'font_name': 'Segoe UI', 'font_size': 10, 'bold': True, 'font_color': '#FFFFFF', 'bg_color': '#1A365D', 'align': 'center', 'valign': 'vcenter', 'border': 1, 'border_color': '#CBD5E0'})
    fmt_hdr_berry = workbook.add_format({'font_name': 'Segoe UI', 'font_size': 10, 'bold': True, 'font_color': '#FFFFFF', 'bg_color': '#4A235A', 'align': 'center', 'valign': 'vcenter', 'border': 1, 'border_color': '#CBD5E0'})
    fmt_hdr_blue = workbook.add_format({'font_name': 'Segoe UI', 'font_size': 10, 'bold': True, 'font_color': '#FFFFFF', 'bg_color': '#2B6CB0', 'align': 'center', 'valign': 'vcenter', 'border': 1, 'border_color': '#CBD5E0'})

    fmt_cell_left = workbook.add_format({'font_name': 'Segoe UI', 'font_size': 10, 'align': 'left', 'valign': 'vcenter', 'border': 1, 'border_color': '#E2E8F0'})
    fmt_cell_center = workbook.add_format({'font_name': 'Segoe UI', 'font_size': 10, 'align': 'center', 'valign': 'vcenter', 'border': 1, 'border_color': '#E2E8F0'})
    fmt_cell_kg = workbook.add_format({'font_name': 'Segoe UI', 'font_size': 10, 'align': 'right', 'valign': 'vcenter', 'border': 1, 'border_color': '#E2E8F0', 'num_format': '#,##0.0'})
    fmt_cell_curr = workbook.add_format({'font_name': 'Segoe UI', 'font_size': 10, 'align': 'right', 'valign': 'vcenter', 'border': 1, 'border_color': '#E2E8F0', 'num_format': '"$" #,##0'})
    fmt_cell_int = workbook.add_format({'font_name': 'Segoe UI', 'font_size': 10, 'align': 'center', 'valign': 'vcenter', 'border': 1, 'border_color': '#E2E8F0', 'num_format': '#,##0'})

    fmt_z_left = workbook.add_format({'font_name': 'Segoe UI', 'font_size': 10, 'align': 'left', 'valign': 'vcenter', 'bg_color': '#F7FAFC', 'border': 1, 'border_color': '#E2E8F0'})
    fmt_z_center = workbook.add_format({'font_name': 'Segoe UI', 'font_size': 10, 'align': 'center', 'valign': 'vcenter', 'bg_color': '#F7FAFC', 'border': 1, 'border_color': '#E2E8F0'})
    fmt_z_kg = workbook.add_format({'font_name': 'Segoe UI', 'font_size': 10, 'align': 'right', 'valign': 'vcenter', 'bg_color': '#F7FAFC', 'border': 1, 'border_color': '#E2E8F0', 'num_format': '#,##0.0'})
    fmt_z_curr = workbook.add_format({'font_name': 'Segoe UI', 'font_size': 10, 'align': 'right', 'valign': 'vcenter', 'bg_color': '#F7FAFC', 'border': 1, 'border_color': '#E2E8F0', 'num_format': '"$" #,##0'})
    fmt_z_int = workbook.add_format({'font_name': 'Segoe UI', 'font_size': 10, 'align': 'center', 'valign': 'vcenter', 'bg_color': '#F7FAFC', 'border': 1, 'border_color': '#E2E8F0', 'num_format': '#,##0'})

    fmt_tot_left = workbook.add_format({'font_name': 'Segoe UI', 'font_size': 10, 'bold': True, 'align': 'left', 'valign': 'vcenter', 'bg_color': '#E2E8F0', 'top': 1, 'bottom': 6, 'border_color': '#A0AEC0'})
    fmt_tot_center = workbook.add_format({'font_name': 'Segoe UI', 'font_size': 10, 'bold': True, 'align': 'center', 'valign': 'vcenter', 'bg_color': '#E2E8F0', 'top': 1, 'bottom': 6, 'border_color': '#A0AEC0'})
    fmt_tot_kg = workbook.add_format({'font_name': 'Segoe UI', 'font_size': 10, 'bold': True, 'align': 'right', 'valign': 'vcenter', 'bg_color': '#E2E8F0', 'top': 1, 'bottom': 6, 'border_color': '#A0AEC0', 'num_format': '#,##0.0'})
    fmt_tot_curr = workbook.add_format({'font_name': 'Segoe UI', 'font_size': 10, 'bold': True, 'align': 'right', 'valign': 'vcenter', 'bg_color': '#E2E8F0', 'top': 1, 'bottom': 6, 'border_color': '#A0AEC0', 'num_format': '"$" #,##0'})
    fmt_tot_int = workbook.add_format({'font_name': 'Segoe UI', 'font_size': 10, 'bold': True, 'align': 'center', 'valign': 'vcenter', 'bg_color': '#E2E8F0', 'top': 1, 'bottom': 6, 'border_color': '#A0AEC0', 'num_format': '#,##0'})

    # 1. Consolidado_Flota
    ws1 = workbook.add_worksheet("Consolidado_Flota")
    ws1.hide_gridlines(False)
    ws1.write("B2", "🍇 CONTRATISTA DE SERVICIOS AGRÍCOLAS - DEMO", fmt_title)
    ws1.write("B3", "Control Operativo y Liquidación de Cuadrillas - Temporada Cosecha 2026-2027 (12 Furgones)", fmt_subtitle)
    ws1.merge_range("B5:C5", "DOTACIÓN GLOBAL", fmt_card_lbl)
    ws1.merge_range("B6:C6", "", fmt_card_val_num)
    ws1.write_formula("B6", "=SUM(G10:G21)", fmt_card_val_num, 170)
    ws1.merge_range("E5:F5", "FLOTA ACTIVA", fmt_card_lbl)
    ws1.merge_range("E6:F6", "12 Furgones (13-15 pax)", fmt_card_val_flota)
    total_kg_flota = sum(t["kilos"] for t in trabajadores_totales)
    ws1.merge_range("H5:I5", "TOTAL KILOS COSECHA", fmt_card_lbl)
    ws1.merge_range("H6:I6", "", fmt_card_val_kg)
    ws1.write_formula("H6", "=SUM(H10:H21)", fmt_card_val_kg, total_kg_flota)
    total_bruto_flota = sum((t["kilos"]*600 if t["modalidad"]=="Por kilo" else 0) + (t["dias_jornal"]*28000 if t["modalidad"]=="Por día" else 0) + (t["amarres"]*50 if t["modalidad"]=="A trato" else 0) for t in trabajadores_totales)
    total_ant_flota = sum(t["anticipos"] for t in trabajadores_totales)
    total_liq_flota = total_bruto_flota - total_ant_flota
    ws1.merge_range("K5:L5", "NÓMINA TOTAL LÍQUIDA", fmt_card_lbl)
    ws1.merge_range("K6:L6", "", fmt_card_val_curr)
    ws1.write_formula("K6", "=SUM(M10:M21)", fmt_card_val_curr, total_liq_flota)

    headers_ws1 = [
        "N°", "Cuadrilla / Furgón", "Chofer / Jefe de Cuadrilla", "Patente", "Celular Chofer",
        "Dotación", "Kilos Cosecha (kg)", "Días Jornal", "Amarres (pl)", "Total Bruto ($)",
        "Anticipos / Vales ($)", "Líquido a Pagar ($)", "Rendimiento (kg/op)", "Estado"
    ]
    for col_idx, h in enumerate(headers_ws1, start=1):
        ws1.write(8, col_idx, h, fmt_hdr_navy)

    for idx, fg in enumerate(FURGONES_CONFIG, start=1):
        r = 8 + idx
        z = (idx % 2 == 0)
        c_l = fmt_z_left if z else fmt_cell_left
        c_c = fmt_z_center if z else fmt_cell_center
        c_k = fmt_z_kg if z else fmt_cell_kg
        c_i = fmt_z_int if z else fmt_cell_int
        c_cur = fmt_z_curr if z else fmt_cell_curr
        ops_fg = [t for t in trabajadores_totales if t["furgon_num"] == fg["num"]]
        k_est = sum(t["kilos"] for t in ops_fg)
        d_est = sum(t["dias_jornal"] for t in ops_fg if t["modalidad"] == "Por día")
        a_est = sum(t["amarres"] for t in ops_fg if t["modalidad"] == "A trato")
        ant_est = sum(t["anticipos"] for t in ops_fg)
        bruto_est = (k_est * 600) + (d_est * 28000) + (a_est * 50)
        liq_est = bruto_est - ant_est
        rend_est = round(k_est / fg["dotacion"], 1)
        ws1.write(r, 1, idx, c_c)
        ws1.write(r, 2, f"Furgón {fg['num']:02d} - Jefe {fg['chofer'].split()[1]}", c_l)
        ws1.write(r, 3, fg["chofer"], c_l)
        ws1.write(r, 4, fg["patente"], c_c)
        ws1.write(r, 5, fg["tel"], c_c)
        ws1.write(r, 6, fg["dotacion"], c_i)
        ws1.write(r, 7, k_est, c_k)
        ws1.write(r, 8, d_est, c_i)
        ws1.write(r, 9, a_est, c_i)
        ws1.write_formula(r, 10, f"=(H{r+1}*600)+(I{r+1}*28000)+(J{r+1}*50)", c_cur, bruto_est)
        ws1.write(r, 11, ant_est, c_cur)
        ws1.write_formula(r, 12, f"=K{r+1}-L{r+1}", c_cur, liq_est)
        ws1.write_formula(r, 13, f"=IFERROR(H{r+1}/G{r+1}, 0)", c_k, rend_est)
        ws1.write(r, 14, "Aprobada", c_c)

    tot_r1 = 8 + len(FURGONES_CONFIG) + 1
    ws1.write(tot_r1, 1, "", fmt_tot_center)
    ws1.write(tot_r1, 2, "TOTAL GENERAL FLOTA (12 FURGONES)", fmt_tot_left)
    ws1.write(tot_r1, 3, "12 Cuadrillas Activas", fmt_tot_left)
    ws1.write(tot_r1, 4, "-", fmt_tot_center)
    ws1.write(tot_r1, 5, "-", fmt_tot_center)
    ws1.write_formula(tot_r1, 6, f"=SUM(G10:G{tot_r1})", fmt_tot_int, 170)
    ws1.write_formula(tot_r1, 7, f"=SUM(H10:H{tot_r1})", fmt_tot_kg, total_kg_flota)
    ws1.write_formula(tot_r1, 8, f"=SUM(I10:I{tot_r1})", fmt_tot_int, sum(t["dias_jornal"] for t in trabajadores_totales if t["modalidad"]=="Por día"))
    ws1.write_formula(tot_r1, 9, f"=SUM(J10:J{tot_r1})", fmt_tot_int, sum(t["amarres"] for t in trabajadores_totales if t["modalidad"]=="A trato"))
    ws1.write_formula(tot_r1, 10, f"=SUM(K10:K{tot_r1})", fmt_tot_curr, total_bruto_flota)
    ws1.write_formula(tot_r1, 11, f"=SUM(L10:L{tot_r1})", fmt_tot_curr, total_ant_flota)
    ws1.write_formula(tot_r1, 12, f"=SUM(M10:M{tot_r1})", fmt_tot_curr, total_liq_flota)
    ws1.write_formula(tot_r1, 13, f"=IFERROR(H{tot_r1+1}/G{tot_r1+1}, 0)", fmt_tot_kg, round(total_kg_flota/170, 1))
    ws1.write(tot_r1, 14, "OK", fmt_tot_center)

    ws1.set_column(0, 0, 3)
    ws1.set_column(1, 1, 5)
    ws1.set_column(2, 2, 25)
    ws1.set_column(3, 3, 26)
    ws1.set_column(4, 4, 12)
    ws1.set_column(5, 5, 17)
    ws1.set_column(6, 6, 11)
    ws1.set_column(7, 7, 18)
    ws1.set_column(8, 8, 13)
    ws1.set_column(9, 9, 13)
    ws1.set_column(10, 10, 16)
    ws1.set_column(11, 11, 16)
    ws1.set_column(12, 12, 17)
    ws1.set_column(13, 13, 17)
    ws1.set_column(14, 14, 12)

    # 2. Base_Trabajadores
    ws2 = workbook.add_worksheet("Base_Trabajadores")
    ws2.hide_gridlines(False)
    ws2.write("A1", "MAESTRO GENERAL DE PERSONAL, CUADRILLAS Y CUENTAS BANCARIAS - ERP AGRÍCOLA", fmt_title)
    ws2.write("A2", "Base consolidada de 170 trabajadores (12 furgones) con celulares, patentes y cuentas de pago", fmt_subtitle)
    headers_ws2 = [
        "ID", "RUT Cosechador", "Nombre Trabajador", "Celular / Móvil", "Correo Electrónico",
        "Furgón / Cuadrilla", "Chofer / Jefe Asignado", "Patente Furgón", "Banco Destino",
        "Tipo Cuenta", "N° Cuenta Bancaria", "Titular Cuenta", "RUT Titular Cuenta",
        "Modalidad", "Kilos Cosecha (kg)", "Tarifa Kilo ($)", "Subtotal Kilos ($)",
        "Días Jornal", "Tarifa Día ($)", "Subtotal Jornal ($)", "Plantas Trato",
        "Tarifa Trato ($)", "Subtotal Trato ($)", "Total Bruto ($)", "Anticipos / Vales ($)",
        "Líquido a Pagar ($)"
    ]
    for col_idx, h in enumerate(headers_ws2):
        ws2.write(3, col_idx, h, fmt_hdr_berry)

    for idx, t in enumerate(trabajadores_totales, start=1):
        r = 3 + idx
        z = (idx % 2 == 0)
        c_l = fmt_z_left if z else fmt_cell_left
        c_c = fmt_z_center if z else fmt_cell_center
        c_k = fmt_z_kg if z else fmt_cell_kg
        c_i = fmt_z_int if z else fmt_cell_int
        c_cur = fmt_z_curr if z else fmt_cell_curr
        subk = t["kilos"] * t["tarifa_kilo"]
        subj = (t["dias_jornal"] * t["tarifa_dia"]) if t["modalidad"] == "Por día" else 0
        subt = (t["amarres"] * t["tarifa_amarre"]) if t["modalidad"] == "A trato" else 0
        bruto = subk + subj + subt
        liq = bruto - t["anticipos"]
        ws2.write(r, 0, t["id"], c_c)
        ws2.write(r, 1, t["rut"], c_c)
        ws2.write(r, 2, t["nombre"], c_l)
        ws2.write(r, 3, t["celular"], c_c)
        ws2.write(r, 4, t["correo"], c_l)
        ws2.write(r, 5, t["furgon"], c_l)
        ws2.write(r, 6, t["chofer"], c_l)
        ws2.write(r, 7, t["patente"], c_c)
        ws2.write(r, 8, t["banco"], c_l)
        ws2.write(r, 9, t["tipo_cuenta"], c_l)
        ws2.write_string(r, 10, t["nro_cuenta"], c_l)
        ws2.write(r, 11, t["titular_cuenta"], c_l)
        ws2.write(r, 12, t["rut_titular"], c_c)
        ws2.write(r, 13, t["modalidad"], c_c)
        ws2.write(r, 14, t["kilos"], c_k)
        ws2.write(r, 15, t["tarifa_kilo"], c_cur)
        ws2.write_formula(r, 16, f"=O{r+1}*P{r+1}", c_cur, subk)
        ws2.write(r, 17, t["dias_jornal"] if t["modalidad"]=="Por día" else 0, c_i)
        ws2.write(r, 18, t["tarifa_dia"], c_cur)
        ws2.write_formula(r, 19, f"=R{r+1}*S{r+1}", c_cur, subj)
        ws2.write(r, 20, t["amarres"], c_i)
        ws2.write(r, 21, t["tarifa_amarre"], c_cur)
        ws2.write_formula(r, 22, f"=U{r+1}*V{r+1}", c_cur, subt)
        ws2.write_formula(r, 23, f"=Q{r+1}+T{r+1}+W{r+1}", c_cur, bruto)
        ws2.write(r, 24, t["anticipos"], c_cur)
        ws2.write_formula(r, 25, f"=X{r+1}-Y{r+1}", c_cur, liq)

    tot_r2 = 3 + len(trabajadores_totales) + 1
    ws2.write(tot_r2, 0, "", fmt_tot_center)
    ws2.write(tot_r2, 1, "", fmt_tot_center)
    ws2.write(tot_r2, 2, f"TOTALES CONSOLIDADOS ({len(trabajadores_totales)} OPERARIOS)", fmt_tot_left)
    for c in range(3, 14):
        ws2.write(tot_r2, c, "-", fmt_tot_center)

    ws2.write_formula(tot_r2, 14, f"=SUM(O5:O{tot_r2})", fmt_tot_kg, total_kg_flota)
    ws2.write(tot_r2, 15, "-", fmt_tot_center)
    ws2.write_formula(tot_r2, 16, f"=SUM(Q5:Q{tot_r2})", fmt_tot_curr, sum(t["kilos"]*600 for t in trabajadores_totales))
    ws2.write_formula(tot_r2, 17, f"=SUM(R5:R{tot_r2})", fmt_tot_int, sum(t["dias_jornal"] for t in trabajadores_totales if t["modalidad"]=="Por día"))
    ws2.write(tot_r2, 18, "-", fmt_tot_center)
    ws2.write_formula(tot_r2, 19, f"=SUM(T5:T{tot_r2})", fmt_tot_curr, sum(t["dias_jornal"]*28000 for t in trabajadores_totales if t["modalidad"]=="Por día"))
    ws2.write_formula(tot_r2, 20, f"=SUM(U5:U{tot_r2})", fmt_tot_int, sum(t["amarres"] for t in trabajadores_totales if t["modalidad"]=="A trato"))
    ws2.write(tot_r2, 21, "-", fmt_tot_center)
    ws2.write_formula(tot_r2, 22, f"=SUM(W5:W{tot_r2})", fmt_tot_curr, sum(t["amarres"]*50 for t in trabajadores_totales if t["modalidad"]=="A trato"))
    ws2.write_formula(tot_r2, 23, f"=SUM(X5:X{tot_r2})", fmt_tot_curr, total_bruto_flota)
    ws2.write_formula(tot_r2, 24, f"=SUM(Y5:Y{tot_r2})", fmt_tot_curr, total_ant_flota)
    ws2.write_formula(tot_r2, 25, f"=SUM(Z5:Z{tot_r2})", fmt_tot_curr, total_liq_flota)

    col_widths_ws2 = [9, 14, 28, 17, 26, 24, 25, 13, 17, 16, 17, 25, 14, 13, 17, 14, 16, 12, 14, 16, 13, 14, 16, 16, 16, 17]
    for c_idx, w in enumerate(col_widths_ws2):
        ws2.set_column(c_idx, c_idx, w)

    # 3. Nomina_Transferencias
    ws3 = workbook.add_worksheet("Nomina_Transferencias")
    ws3.hide_gridlines(False)
    ws3.write("A1", "PLANILLA DE TRANSFERENCIAS BANCARIAS - PAGO DE FAENA", fmt_title)
    ws3.write("A2", "Formato nómina para abonos masivos BancoEstado, Santander, Banco de Chile y Efectivo", fmt_subtitle)
    headers_ws3 = [
        "N°", "RUT Operario", "Nombre Trabajador", "Celular Contacto", "Banco Destino",
        "Tipo Cuenta", "N° Cuenta Bancaria", "RUT Titular Cuenta", "Nombre Titular Cuenta",
        "Monto Líquido a Transferir ($)", "Tipo de Pago", "Glosa de Pago", "Estado Transferencia"
    ]
    for col_idx, h in enumerate(headers_ws3):
        ws3.write(3, col_idx, h, fmt_hdr_navy)

    for idx, t in enumerate(trabajadores_totales, start=1):
        r = 3 + idx
        z = (idx % 2 == 0)
        c_l = fmt_z_left if z else fmt_cell_left
        c_c = fmt_z_center if z else fmt_cell_center
        c_cur = fmt_z_curr if z else fmt_cell_curr
        es_efectivo = (t["banco"] == "Efectivo / Sobre")
        tipo_pago = "Pago en Efectivo / Sobre" if es_efectivo else "Transferencia Electrónica"
        estado_pago = "Requiere Pago en Caja" if es_efectivo else "Listo para Transferir"
        subk = t["kilos"] * t["tarifa_kilo"]
        subj = (t["dias_jornal"] * t["tarifa_dia"]) if t["modalidad"] == "Por día" else 0
        subt = (t["amarres"] * t["tarifa_amarre"]) if t["modalidad"] == "A trato" else 0
        liq = (subk + subj + subt) - t["anticipos"]
        ws3.write(r, 0, idx, c_c)
        ws3.write(r, 1, t["rut"], c_c)
        ws3.write(r, 2, t["nombre"], c_l)
        ws3.write(r, 3, t["celular"], c_c)
        ws3.write(r, 4, t["banco"], c_l)
        ws3.write(r, 5, t["tipo_cuenta"], c_l)
        ws3.write_string(r, 6, t["nro_cuenta"], c_l)
        ws3.write(r, 7, t["rut_titular"], c_c)
        ws3.write(r, 8, t["titular_cuenta"], c_l)
        ws3.write_formula(r, 9, f"=Base_Trabajadores!Z{r+1}", c_cur, liq)
        ws3.write(r, 10, tipo_pago, c_c)
        ws3.write(r, 11, "Cosecha Semanal Demo", c_l)
        ws3.write(r, 12, estado_pago, c_c)

    tot_r3 = 3 + len(trabajadores_totales) + 1
    ws3.write(tot_r3, 0, "", fmt_tot_center)
    ws3.write(tot_r3, 1, "", fmt_tot_center)
    ws3.write(tot_r3, 2, "TOTAL GENERAL NÓMINA A TRANSFERIR", fmt_tot_left)
    for c in range(3, 9):
        ws3.write(tot_r3, c, "-", fmt_tot_center)
    ws3.write_formula(tot_r3, 9, f"=SUM(J5:J{tot_r3})", fmt_tot_curr, total_liq_flota)
    ws3.write(tot_r3, 10, "-", fmt_tot_center)
    ws3.write(tot_r3, 11, "", fmt_tot_left)
    ws3.write(tot_r3, 12, "100% Cuadrado", fmt_tot_center)

    col_widths_ws3 = [5, 14, 28, 17, 18, 16, 17, 15, 25, 22, 22, 25, 18]
    for c_idx, w in enumerate(col_widths_ws3):
        ws3.set_column(c_idx, c_idx, w)

    # 4. Planilla_Cosecha_Diaria
    ws4 = workbook.add_worksheet("Planilla_Cosecha_Diaria")
    ws4.hide_gridlines(False)
    ws4.write("A1", "RECEPCIÓN BÁSCULA DE TERRENO - CONTROL DIARIO DE COSECHA", fmt_title)
    ws4.write("A2", "Planilla digitalizada para prueba directa en módulo Scan Terreno / Importación Excel", fmt_subtitle)
    ws4.write("A4", "Fundo / Predio:", fmt_card_lbl)
    ws4.write("B4", "Fundo Los Aromos", fmt_cell_left)
    ws4.write("D4", "Fecha de Faena:", fmt_card_lbl)
    ws4.write("E4", "2026-10-28", fmt_cell_center)
    ws4.write("A5", "Cuadrilla Principal:", fmt_card_lbl)
    ws4.write("B5", "Furgón 01 - Sergio Parra", fmt_cell_left)
    ws4.write("D5", "Patente Vehículo:", fmt_card_lbl)
    ws4.write("E5", "HRTV-48", fmt_cell_center)
    ws4.write("A6", "Tarifa Cosecha:", fmt_card_lbl)
    ws4.write("B6", "$600 / kg", fmt_cell_left)
    ws4.write("D6", "Fruta:", fmt_card_lbl)
    ws4.write("E6", "Arándano Legacy", fmt_cell_center)

    headers_ws4 = [
        "N°", "RUT Cosechador", "Nombre Cosechador", "Furgón / Cuadrilla", "Patente",
        "Celular", "Pesaje Mañana (kg)", "Pesaje Tarde (kg)", "Kilos Totales (kg)",
        "Líquido Estimado ($)", "Observaciones"
    ]
    for col_idx, h in enumerate(headers_ws4):
        ws4.write(7, col_idx, h, fmt_hdr_blue)

    cosecheros_scan = [t for t in trabajadores_totales if t["modalidad"] == "Por kilo"][:35]
    for idx, t in enumerate(cosecheros_scan, start=1):
        r = 7 + idx
        z = (idx % 2 == 0)
        c_l = fmt_z_left if z else fmt_cell_left
        c_c = fmt_z_center if z else fmt_cell_center
        c_k = fmt_z_kg if z else fmt_cell_kg
        c_cur = fmt_z_curr if z else fmt_cell_curr
        k_tot = t["kilos"]
        k_m = round(k_tot * 0.55, 1)
        k_t = round(k_tot - k_m, 1)
        l_est = k_tot * 600
        ws4.write(r, 0, idx, c_c)
        ws4.write(r, 1, t["rut"], c_c)
        ws4.write(r, 2, t["nombre"], c_l)
        ws4.write(r, 3, t["furgon"], c_l)
        ws4.write(r, 4, t["patente"], c_c)
        ws4.write(r, 5, t["celular"], c_c)
        ws4.write(r, 6, k_m, c_k)
        ws4.write(r, 7, k_t, c_k)
        ws4.write_formula(r, 8, f"=G{r+1}+H{r+1}", c_k, k_tot)
        ws4.write_formula(r, 9, f"=I{r+1}*600", c_cur, l_est)
        ws4.write(r, 10, "Entrega normal" if idx % 5 != 0 else "Doble pesaje verificado", c_l)

    tot_r4 = 7 + len(cosecheros_scan) + 1
    ws4.write(tot_r4, 0, "", fmt_tot_center)
    ws4.write(tot_r4, 1, "", fmt_tot_center)
    ws4.write(tot_r4, 2, "TOTAL RECEPCIÓN DÍA BÁSCULA", fmt_tot_left)
    for c in range(3, 6):
        ws4.write(tot_r4, c, "-", fmt_tot_center)
    tot_k_m = sum(round(t["kilos"]*0.55, 1) for t in cosecheros_scan)
    tot_k_t = sum(round(t["kilos"] - round(t["kilos"]*0.55, 1), 1) for t in cosecheros_scan)
    tot_k_scan = sum(t["kilos"] for t in cosecheros_scan)
    ws4.write_formula(tot_r4, 6, f"=SUM(G9:G{tot_r4})", fmt_tot_kg, tot_k_m)
    ws4.write_formula(tot_r4, 7, f"=SUM(H9:H{tot_r4})", fmt_tot_kg, tot_k_t)
    ws4.write_formula(tot_r4, 8, f"=SUM(I9:I{tot_r4})", fmt_tot_kg, tot_k_scan)
    ws4.write_formula(tot_r4, 9, f"=SUM(J9:J{tot_r4})", fmt_tot_curr, tot_k_scan * 600)
    ws4.write(tot_r4, 10, "Conforme Báscula", fmt_tot_center)

    col_widths_ws4 = [5, 14, 28, 24, 12, 17, 18, 18, 18, 18, 24]
    for c_idx, w in enumerate(col_widths_ws4):
        ws4.set_column(c_idx, c_idx, w)

    # 5, 6, 7. Furgones detallados
    def agregar_hoja_furgon(wb, fg_info):
        fg_num = fg_info["num"]
        chofer = fg_info["chofer"]
        patente = fg_info["patente"]
        tel = fg_info["tel"]
        sheet_title = f"Furgón {fg_num:02d} - {chofer.split()[0]} {chofer.split()[1][:6]}"
        ws = wb.add_worksheet(sheet_title)
        ws.hide_gridlines(False)
        ws.write("A1", f"CONTROL SEMANAL DE CUADRILLA - FURGÓN {fg_num:02d} ({chofer.upper()})", fmt_title)
        ws.write("A2", f"Patente: {patente} | Capacidad: {fg_info['capacidad']} Asientos | Celular Chofer: {tel}", fmt_subtitle)
        ws.write("A4", "Semana:", fmt_card_lbl)
        ws.write("B4", "Semana 43 - Octubre 2026", fmt_cell_left)
        ws.write("D4", "Tarifa Base:", fmt_card_lbl)
        ws.write("E4", "$600 / kg", fmt_cell_left)
        ws.write("G4", "Fundo:", fmt_card_lbl)
        ws.write("H4", "Fundo Los Aromos", fmt_cell_left)
        headers = [
            "N°", "Trabajador", "RUT", "Celular", "Patente", "Rol en Furgón",
            "Lun (kg)", "Mar (kg)", "Mié (kg)", "Jue (kg)", "Vie (kg)", "Sáb (kg)",
            "Total Kilos (kg)", "Tarifa ($)", "Bruto Cosecha ($)", "Anticipo ($)", "Líquido ($)"
        ]
        for col_idx, h in enumerate(headers):
            ws.write(5, col_idx, h, fmt_hdr_navy)
            
        ops_fg = [t for t in trabajadores_totales if t["furgon_num"] == fg_num]
        for idx, t in enumerate(ops_fg, start=1):
            r = 5 + idx
            z = (idx % 2 == 0)
            c_l = fmt_z_left if z else fmt_cell_left
            c_c = fmt_z_center if z else fmt_cell_center
            c_k = fmt_z_kg if z else fmt_cell_kg
            c_cur = fmt_z_curr if z else fmt_cell_curr
            kt = t["kilos"] if t["kilos"] > 0 else 85.0
            d_peso = [round(kt * p, 1) for p in [0.17, 0.18, 0.16, 0.17, 0.18, 0.14]]
            kt_exact = sum(d_peso)
            bruto = kt_exact * 600
            liq = bruto - t["anticipos"]
            ws.write(r, 0, idx, c_c)
            ws.write(r, 1, t["nombre"], c_l)
            ws.write(r, 2, t["rut"], c_c)
            ws.write(r, 3, t["celular"], c_c)
            ws.write(r, 4, t["patente"], c_c)
            ws.write(r, 5, t["rol"], c_l)
            for d_idx, p_val in enumerate(d_peso):
                ws.write(r, 6 + d_idx, p_val, c_k)
            ws.write_formula(r, 12, f"=SUM(G{r+1}:L{r+1})", c_k, kt_exact)
            ws.write(r, 13, 600, c_cur)
            ws.write_formula(r, 14, f"=M{r+1}*N{r+1}", c_cur, bruto)
            ws.write(r, 15, t["anticipos"], c_cur)
            ws.write_formula(r, 16, f"=O{r+1}-P{r+1}", c_cur, liq)
            
        tot_r = 5 + len(ops_fg) + 1
        ws.write(tot_r, 0, "", fmt_tot_center)
        ws.write(tot_r, 1, f"TOTAL CUADRILLA {fg_num:02d} ({len(ops_fg)} PERSONAS)", fmt_tot_left)
        ws.write(tot_r, 2, "", fmt_tot_center)
        ws.write(tot_r, 3, "", fmt_tot_center)
        ws.write(tot_r, 4, patente, fmt_tot_center)
        ws.write(tot_r, 5, "", fmt_tot_center)
        for c_idx, col_l in enumerate(['G', 'H', 'I', 'J', 'K', 'L', 'M']):
            ws.write_formula(tot_r, 6 + c_idx, f"=SUM({col_l}7:{col_l}{tot_r})", fmt_tot_kg)
        ws.write(tot_r, 13, "-", fmt_tot_center)
        ws.write_formula(tot_r, 14, f"=SUM(O7:O{tot_r})", fmt_tot_curr)
        ws.write_formula(tot_r, 15, f"=SUM(P7:P{tot_r})", fmt_tot_curr)
        ws.write_formula(tot_r, 16, f"=SUM(Q7:Q{tot_r})", fmt_tot_curr)
        col_w = [5, 28, 14, 17, 12, 22, 11, 11, 11, 11, 11, 11, 15, 12, 16, 14, 16]
        for c_idx, w in enumerate(col_w):
            ws.set_column(c_idx, c_idx, w)

    agregar_hoja_furgon(workbook, FURGONES_CONFIG[0])
    agregar_hoja_furgon(workbook, FURGONES_CONFIG[1])
    agregar_hoja_furgon(workbook, FURGONES_CONFIG[2])

    # 8. Plantilla_Furgon_Vacia
    ws8 = workbook.add_worksheet("Plantilla_Furgon_Vacia")
    ws8.hide_gridlines(False)
    ws8.write("A1", "PLANTILLA MAESTRA EN BLANCO - REGISTRO DE CUADRILLA (13 A 15 PERSONAS)", fmt_title)
    ws8.write("A2", "Uso: Duplicar hoja para dar de alta un nuevo furgón de transporte y registrar pesajes semanales", fmt_subtitle)
    ws8.write("A4", "Nombre Cuadrilla:", fmt_card_lbl)
    ws8.write("B4", "[Ingresar Furgón / Cuadrilla]", fmt_cell_left)
    ws8.write("D4", "Chofer Responsable:", fmt_card_lbl)
    ws8.write("E4", "[Nombre Chofer]", fmt_cell_left)
    ws8.write("G4", "Patente Furgón:", fmt_card_lbl)
    ws8.write("H4", "[Patente]", fmt_cell_left)
    headers_ws8 = [
        "N°", "Trabajador", "RUT", "Celular", "Cuenta Banco / Tipo", "Rol",
        "Lun (kg)", "Mar (kg)", "Mié (kg)", "Jue (kg)", "Vie (kg)", "Sáb (kg)",
        "Total Kilos (kg)", "Tarifa ($)", "Total Líquido ($)"
    ]
    for col_idx, h in enumerate(headers_ws8):
        ws8.write(5, col_idx, h, fmt_hdr_navy)

    for idx in range(1, 16):
        r = 5 + idx
        z = (idx % 2 == 0)
        c_l = fmt_z_left if z else fmt_cell_left
        c_c = fmt_z_center if z else fmt_cell_center
        c_k = fmt_z_kg if z else fmt_cell_kg
        c_cur = fmt_z_curr if z else fmt_cell_curr
        rol_sug = "Chofer / Jefe Cuadrilla" if idx == 1 else "Operario Cosechero"
        ws8.write(r, 0, idx, c_c)
        ws8.write(r, 1, f"[Nombre Operario {idx}]", c_l)
        ws8.write(r, 2, f"[RUT {idx}]", c_c)
        ws8.write(r, 3, "[Celular]", c_c)
        ws8.write(r, 4, "BancoEstado CuentaRUT", c_l)
        ws8.write(r, 5, rol_sug, c_l)
        for d in range(6, 12):
            ws8.write(r, d, 0.0, c_k)
        ws8.write_formula(r, 12, f"=SUM(G{r+1}:L{r+1})", c_k, 0.0)
        ws8.write(r, 13, 600, c_cur)
        ws8.write_formula(r, 14, f"=M{r+1}*N{r+1}", c_cur, 0)

    tot_r8 = 5 + 16
    ws8.write(tot_r8, 0, "", fmt_tot_center)
    ws8.write(tot_r8, 1, "TOTAL CUADRILLA", fmt_tot_left)
    for c in range(2, 6):
        ws8.write(tot_r8, c, "", fmt_tot_center)
    for c_idx, col_l in enumerate(['G', 'H', 'I', 'J', 'K', 'L', 'M']):
        ws8.write_formula(tot_r8, 6 + c_idx, f"=SUM({col_l}7:{col_l}{tot_r8})", fmt_tot_kg, 0.0)
    ws8.write(tot_r8, 13, "-", fmt_tot_center)
    ws8.write_formula(tot_r8, 14, f"=SUM(O7:O{tot_r8})", fmt_tot_curr, 0)
    col_w8 = [5, 28, 14, 17, 24, 22, 11, 11, 11, 11, 11, 11, 15, 12, 16]
    for c_idx, w in enumerate(col_w8):
        ws8.set_column(c_idx, c_idx, w)

    workbook.close()
    print("EXITO: Archivo generado en " + dest_path)

if __name__ == "__main__":
    target = os.environ.get("EXCEL_OUTPUT_PATH", r"C:\Users\Seiketsu_Yamigiri\Desktop\test-agricola.xlsx")
    generar_excel(target)
