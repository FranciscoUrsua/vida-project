#!/usr/bin/env python3
# Genera organizacion/uo.yaml y centros/*.yaml a partir de las fuentes oficiales descargadas en fuentes/.
# No inventa datos: todo campo sale de un CSV oficial o del organigrama/RPT municipal.
import csv, json, re, os, collections, unicodedata
import yaml

BASE = os.path.dirname(os.path.abspath(__file__))
F = lambda *p: os.path.join(BASE, 'fuentes', *p)
CONSULTA = '2026-12-14'

URL_ORG = 'https://datos.madrid.es/dataset/795391-0-organigrama-del-ayuntamiento-de-madrid-y-sus-organismos-autonomos/resource/795391-1-organigrama-del-ayuntamiento-de-madrid-y-sus-organismos-autonomos/download/organigrama_ayto_madrid_2026_09_01_transparencia.csv'
URL_ORG_PDF = 'https://www.madrid.es/UnidadAyre/Estructura/AcuerdosyOrganigramas2023/ficheros/Polit_Sociales_Familias_Igualdad_23022026.pdf'
DS_URL = 'https://datos.madrid.es/dataset/{id}'

DISTRITOS = {'01':'Centro','02':'Arganzuela','03':'Retiro','04':'Salamanca','05':'Chamartín','06':'Tetuán','07':'Chamberí','08':'Fuencarral-El Pardo','09':'Moncloa-Aravaca','10':'Latina','11':'Carabanchel','12':'Usera','13':'Puente de Vallecas','14':'Moratalaz','15':'Ciudad Lineal','16':'Hortaleza','17':'Villaverde','18':'Villa de Vallecas','19':'Vicálvaro','20':'San Blas-Canillejas','21':'Barajas'}

# ---------- UO ----------
org = list(csv.DictReader(open(F('795391-organigrama-2026-09-01.csv'), encoding='utf-8-sig'), delimiter=';'))
by = {}
for r in org: by.setdefault(r['cod_unidad'], r)
rpt = json.load(open(F('rpt_distritos_departamentos_ss.json')))

def src_org(extra=None):
    s = {'fuente': 'datos.madrid.es 795391 Organigrama del Ayuntamiento de Madrid (corte 01/09/2026)', 'url': URL_ORG, 'consultado': CONSULTA}
    if extra: s['nota_fuente'] = extra
    return s

uos = []
def uo(cod_oficial, tipo, padre, nombre=None, nombre_corto=None, alias_repo=None, fuente=None, nota=None, extra=None):
    nombre = nombre or by[cod_oficial]['unidad'].strip()
    d = {'codigo': 'MAD-UO-' + cod_oficial, 'nombre': nombre, 'tipo': tipo, 'parent': padre}
    if nombre_corto: d['nombre_corto'] = nombre_corto
    d['codigo_oficial'] = cod_oficial
    if alias_repo: d['alias_repo'] = alias_repo
    if extra: d.update(extra)
    d['fuente'] = fuente or src_org()
    if nota: d['nota'] = nota
    uos.append(d)
    return d['codigo']

AYTO = uo('10000001', 'ayuntamiento', None)
AREA = uo('10000040', 'area_gobierno', AYTO, nota='Entre el Área y las DG existe la Coordinación General de Políticas Sociales, Familia e Igualdad (10215893); VIDA no tiene tipo de UO para ella y se omite: las DG cuelgan directamente del Área.')
DG = {}
for cod, alias in [('10214926','Dirección General de Servicios Sociales'), ('10005936','Dirección General de Mayores'), ('10005939',None), ('10215895','Dirección General de Igualdad'), ('10005946',None), ('10225897',None)]:
    DG[cod] = uo(cod, 'dg', AREA, alias_repo=alias)
SG = {}
for cod in ['10207500','10220375','10007601','10007602','10215894','10215896','10004711','10213127','10005250']:
    padre = 'MAD-UO-' + by[cod]['unidad_padre']
    SG[cod] = uo(cod, 'sg', padre)
DISTUO, DEPSS = {}, {}
orgdist = {r['unidad'].replace('Distrito de ', '').strip(): c for c, r in by.items() if r['nivel_jerarquico'] == '2' and r['unidad'].startswith('Distrito de ')}
for dc, dn in DISTRITOS.items():
    oc = orgdist[dn]
    DISTUO[dc] = uo(oc, 'distrito', AYTO, nombre_corto=dn, alias_repo=dn if dn in ('Arganzuela','Retiro') else None, extra={'distrito_codigo': dc},
                    nota='Las UO de distrito del repo (UoSeeder) usan solo el nombre corto; aquí va en nombre_corto.' if dn in ('Arganzuela','Retiro') else None)
    depcod, depnum = rpt[dc]['departamento_ss']
    DEPSS[dc] = uo(depcod, 'departamento', DISTUO[dc], nombre='Departamento de Servicios Sociales del Distrito de ' + dn,
                   nombre_corto=('Dpto. SS.SS. ' + dn)[:40], extra={'distrito_codigo': dc, 'nombre_oficial': 'Departamento de Servicios Sociales', 'codigo_rpt': depnum},
                   fuente={'fuente': 'RPT del Ayuntamiento de Madrid, Distrito de ' + dn + ' (a ' + rpt[dc]['fecha_rpt'] + ')', 'url': rpt[dc]['url'], 'consultado': CONSULTA},
                   nota='En la RPT cuelga de la Coordinación del Distrito (' + rpt[dc]['coordinacion'] + '); VIDA no tiene tipo para la Coordinación y se omite. El nombre oficial es solo "Departamento de Servicios Sociales"; se añade el distrito para que sea único.')

FRANCISCO = {'fuente': 'Francisco Ursua, 14/12/2026', 'consultado': CONSULTA}
def uo_prov(codigo, nombre, tipo, padre, fuente, nota):
    d = {'codigo': codigo, 'nombre': nombre, 'tipo': tipo, 'parent': padre, 'codigo_oficial': None, 'pendiente_verificar': True, 'fuente': fuente, 'nota': nota}
    uos.append(d)
    return codigo

DAP = uo_prov('MAD-UO-PROV-ATENCION-PRIMARIA', 'Departamento de Atención Primaria', 'departamento', SG['10207500'],
              dict(FRANCISCO, nota_fuente='Existe según Francisco, que lo sitúa debajo de la SG de Servicios Sociales y Emergencia Social. El repo ya lo usa (UoSeeder, MigracionTipoCentro.UO_FUNCIONAL[css_general]).'),
              'Código PROVISIONAL: no aparece en el organigrama de datos.madrid.es (01/09/2026) ni en el PDF del Área (23/02/2026); la RPT del Área (AGPoliticaSociales_3T2026.pdf) no se pudo leer entera. Sustituir por el código oficial cuando se conozca. Los CSS del paquete cuelgan del Departamento de Servicios Sociales de su distrito (RPT); este departamento es la UO funcional del tipo css_general en el repo.')
CIAM_UO = uo_prov('MAD-UO-PROV-CIAM', 'CIAM - Centros Integrales de Atención a la Mujer', 'departamento', DG['10215895'],
                  dict(FRANCISCO, nota_fuente='Nombre tomado de Modules/Centro/app/Support/MigracionTipoCentro.php (UO_FUNCIONAL[ciam]). Padre propuesto: la DG de Igualdad y contra la Violencia de Género (mismo nivel que usa el repo para centro_vg).'),
                  'Código PROVISIONAL y padre por confirmar: el organigrama oficial no tiene ninguna unidad de CIAM (ni la RPT del Área, que no se pudo leer entera). El tipo `departamento` es el más cercano; Francisco debe confirmar nombre, tipo y padre (SG de Igualdad y Diversidad o SG de Prevención y Atención frente a la VG).')

SG_SSES, SG_DISC, SG_MAY, SG_FAM, SG_IGU, SG_VG, SG_INC = (SG[c] for c in ['10207500','10220375','10007601','10007602','10215894','10215896','10004711'])

# ---------- Tipos de centro nuevos (no existen en el repo) ----------
TIPOS_NUEVOS = [{
    'codigo': 'centro_mayores', 'nombre': 'Centro Municipal de Mayores', 'siglas': 'CMM', 'orden_catalogo': 14, 'tipo_nuevo': True,
    'uo_funcional': 'Dirección General de Mayores y Prevención de la Soledad No Deseada', 'uo_funcional_propuesta': True,
    'motivo': 'Los Centros Municipales de Mayores (equipamientos no residenciales de convivencia y participación) no encajan en ninguno de los 13 tipos. Dependen de los distritos. Pedido por Francisco Ursua el 14/12/2026.',
    'convencion': 'Código en snake_case, sustantivo en singular + calificador, como centro_dia, residencia_mayores, punto_encuentro, centro_dia_inf. Siglas de 2-4 letras en mayúsculas.',
    'fuente': dict(FRANCISCO, nota_fuente='Decisión D2 de Francisco; código y siglas propuestos por ZXBot, a confirmar.'),
}]
TIPOS_NUEVOS_COD = {t['codigo'] for t in TIPOS_NUEVOS}

# ---------- Centros ----------

DATASETS = [
    ('209094-0-centros-servicios-sociales', 'Centros de servicios sociales municipales'),
    ('205736-0-atencion-mujeres', 'Puntos de atención a mujeres'),
    ('205732-0-centros-sin-hogar', 'Centros de acogida de la Red Municipal de Atención a Personas Sin Hogar'),
    ('205244-0-infancia-familia-adolescentes', 'Centros de atención para menores y familia'),
    ('200342-0-centros-dia', 'Centros de día'),
    ('300048-0-ancianos-residencias-apartamento', 'Residencias de mayores y apartamentos tutelados'),
    ('205712-0-centros-discapacidad', 'Centros para personas con discapacidad'),
    ('200337-0-centros-mayores', 'Centros municipales de mayores'),
    ('212774-0-atencion-social', 'Sedes. Centros de atención social'),
]
def clean(s):
    s = (s or '').replace('&amp;', '&').replace('\u00a0', ' ')
    return ' '.join(s.split())

def tel(raw):
    raw = clean(raw)
    m = re.search(r'(\d[\d ]{7,13}\d)', raw)
    if not m: return None, raw or None
    t = re.sub(r'\s+', ' ', m.group(1)).strip()
    return t, (raw if raw != t else None)

SIN_HOGAR_RED = {'12044276','12046758','12046796','12052491','12578736','12079668','12060347','6322988','6323009','179409'}
SIN_HOGAR_DUDA = {'12316326','12076300','5309191','5428135'}
VG = {'5433767','11952990','11089192','185182'}
PUNTOS_OBSERVATORIO = {'165256','7135449','11902424'}
COMUNITARIOS = {'84763','10384242','12155422','10750546','6396299','10269952'}
RES_MUN = {'4603128','5416084','4682195'}
APART_MUN = {'23711','11824'}

COMUN_NOTA = {
    '84763': 'Centro social comunitario del distrito Centro. madrid.es («Centros sociales comunitarios Centro - ¿Quiénes somos?»): equipamiento municipal de la Junta de Distrito, gestionado por el Departamento de Servicios Sociales a través del Proyecto de Intervención Social Comunitaria (ejes interdisciplinar, vecinal y asociativo; cede espacios a asociaciones). Gestiona también la Casa del Cura. Tipo del dataset: CentrosServiciosSociales.',
    '10384242': 'Centro social comunitario del distrito Centro: igual que Casino de la Reina (Departamento de Servicios Sociales, Proyecto de Intervención Social Comunitaria, Junta de Distrito Centro).',
    '12155422': 'Centro social comunitario del distrito Centro: igual que Casino de la Reina (Departamento de Servicios Sociales, Proyecto de Intervención Social Comunitaria). Según un blog vecinal (2023, no oficial) lo gestiona el equipo del Casino de la Reina.',
    '10750546': 'Centro comunitario municipal de Fuencarral-El Pardo, titularidad Ayuntamiento de Madrid. Aparece en el portal de Servicios Sociales de madrid.es; es un espacio polivalente en el que conviven programas municipales (ASPA, Madrid Salud, infancia vulnerable, espacio de mayores) y entidades sociales. La ficha oficial no dice qué unidad lo gestiona: pendiente de confirmar.',
    '6396299': 'Centro social comunitario de Tetuán. La ficha oficial lo describe como espacio abierto a la comunidad, con salas que las entidades usan con autorización de la Junta Municipal de Distrito de Tetuán; el correo de contacto es de participación ciudadana (participaciontetuan@madrid.es) y alberga un Centro de Día Infantil. No está claro que dependa de Servicios Sociales: posible sexto de la lista (ver README).',
    '10269952': 'Centro socio comunitario de Chamartín, inaugurado en abril de 2017 por la Junta de Distrito; las jornadas del centro las organiza el departamento de servicios sociales de la Junta (diario.madrid.es, 20/06/2018). Espacio abierto de participación y trabajo en red con asociaciones y entidades.',
}

def clasifica(ds, r):
    """Devuelve (estado, tipo, uo, pendiente, nota, tipo_sugerido, uo_sugerida). estado: incluido|no_encaja|excluido"""
    pk, n, t = r['PK'], clean(r['NOMBRE']), r['TIPO'].rsplit('/', 1)[-1]
    d = r['COD-DISTRITO'].strip()
    dep = DEPSS.get(d.zfill(2)) if d else None
    if ds.startswith('209094') or (t == 'CentrosServiciosSociales' and n.startswith('Centro de Servicios Sociales')):
        return 'incluido', 'css_general', dep, False, 'CSS de atención social primaria; dependen orgánicamente del Departamento de Servicios Sociales de la Junta de Distrito (RPT).', None, None
    if pk in VG:
        return 'incluido', 'centro_vg', SG_VG, False, None, None, None
    if pk == '11571909':
        return 'incluido', 'centro_vg', SG_VG, True, 'Solo aparece en el dataset genérico 212774; gestionado por una entidad (Trabe). No consta expresamente la titularidad municipal.', None, None
    if pk in PUNTOS_OBSERVATORIO:
        return 'excluido', None, None, False, 'Fuera del paquete por decisión de Francisco Ursua (14/12/2026): los Puntos Municipales del Observatorio Regional de VG están a extinguir, igual que los Espacios de Igualdad; no merece la pena modelarlos, porque si VIDA llega a producción será como herramienta para los CIAM.', None, None
    if n.startswith('Espacio de Igualdad'):
        return 'excluido', None, None, False, 'Fuera del paquete por decisión de Francisco Ursua (14/12/2026): los Espacios de Igualdad serán sustituidos por los CIAM (el Ayuntamiento los presenta como su evolución).', None, None
    if pk == '11645971':
        return 'incluido', 'servicio_especifico', SG_IGU, False, None, None, None
    if pk in SIN_HOGAR_RED:
        nota = 'Recurso de la Red Municipal de Atención a Personas Sin Hogar.'
        if 'Frío' in n or 'Frio' in n: nota += ' Dispositivo estacional (Campaña contra el Frío, 23 nov - 31 mar).'
        return 'incluido', 'albergue', SG_INC, False, nota, None, None
    if pk in SIN_HOGAR_DUDA:
        return 'incluido', 'albergue', SG_INC, True, 'Centro de acogida que figura solo en el dataset genérico 212774; no consta expresamente que sea de la red municipal.', None, None
    if t == 'ComedoresSociales':
        return 'excluido', None, None, False, 'Comedor social de entidad privada/religiosa; no es recurso municipal ni encaja en los 13 tipos.', None, None
    if ds.startswith('205244'):
        if 'CAI' in n: return 'incluido', 'css_especializado', SG_FAM, False, 'Centro de Atención a la Infancia (protección de menores).', None, None
        if 'CAF' in n: return 'incluido', 'css_especializado', SG_FAM, False, 'Centro de Apoyo a las Familias.', None, None
        if 'PEF' in n: return 'incluido', 'punto_encuentro', SG_FAM, True, 'El dataset publica un único registro para todos los Puntos de Encuentro Familiar; puede haber varias sedes no desglosadas.', None, None
        if 'ASPA' in n: return 'incluido', 'recurso_educativo', SG_FAM, False, 'Programa de Apoyo Socioeducativo y Prelaboral para Adolescentes.', None, None
        if 'Centro de Día Infantil' in n or 'Quedamos al salir' in n:
            return 'incluido', 'centro_dia_inf', SG_FAM, True, 'UO asignada por materia (Familia e Infancia); el dataset no indica si lo gestiona la DG o la Junta de Distrito.' + (' Es un programa en un colegio, no un centro propio.' if 'Quedamos' in n else ''), None, None
    if ds.startswith('200342'):
        if 'Privado' in n: return 'excluido', None, None, False, 'Centro de día privado (no municipal).', None, None
        return 'incluido', 'centro_dia', SG_MAY, False, 'Centro de día municipal para mayores.', None, None
    if ds.startswith('300048'):
        if pk in RES_MUN: return 'incluido', 'residencia_mayores', SG_MAY, False, None, None, None
        if pk in APART_MUN: return 'incluido', 'piso_insercion', SG_MAY, False, 'Apartamentos municipales para mayores, asimilados a vivienda tutelada.', None, None
        return 'excluido', None, None, False, 'Residencia no municipal (Comunidad de Madrid o privada) o titularidad no acreditada en la fuente.', None, None
    if ds.startswith('205712'):
        if '@madrid.es' in r['EMAIL']: return 'incluido', 'servicio_especifico', SG_DISC, False, 'Oficina municipal (correo @madrid.es).', None, None
        return 'excluido', None, None, False, 'Centro de discapacidad de entidad privada, estatal o de la Comunidad de Madrid.', None, None
    if ds.startswith('200337') or t in ('CentrosMayores',):
        return 'incluido', 'centro_mayores', dep, dep is None, 'Centro Municipal de Mayores. Tipo NUEVO (centro_mayores). Cuelga del Departamento de Servicios Sociales de su distrito: en las RPT 1T2026 de los 21 distritos, todos los puestos «Coordinador/a de Centro de Mayores» están dentro de ese departamento.', None, None
    if pk in COMUNITARIOS:
        return 'no_encaja', None, None, False, COMUN_NOTA[pk], 'servicio_especifico', dep
    if pk in ('180107','185496'):
        return 'incluido', 'servicio_especifico', SG_INC, True, 'Oficina municipal de información y acompañamiento a inmigrantes; correo de una entidad gestora. UO asignada por materia (Inclusión Social).', None, None
    return 'excluido', None, None, False, 'Fuera del alcance (no municipal o no de servicios sociales) según el tipo del dataset: ' + t, None, None

incl, noenc, excl = [], [], []
vistos = {}
for ds, titulo in DATASETS:
    for r in csv.DictReader(open(F(ds + '.csv'), encoding='latin-1'), delimiter=';'):
        pk = r['PK'].strip()
        if pk in vistos:
            continue
        if ds.startswith('212774'):
            # del genérico solo se consideran los PK seleccionados expresamente
            if pk not in SIN_HOGAR_DUDA | {'11571909','11645971','180107','185496'} | COMUNITARIOS | SIN_HOGAR_RED:
                continue
        vistos[pk] = ds
        estado, tipo, uoc, pend, nota, tsug, uosug = clasifica(ds, r)
        fuente = {'dataset': ds, 'titulo': titulo, 'url': DS_URL.format(id=ds), 'pk': pk, 'consultado': CONSULTA}
        if estado == 'excluido':
            excl.append({'codigo': 'MAD-C-' + pk, 'nombre': clean(r['NOMBRE']), 'motivo': nota, 'fuente': fuente})
            continue
        d = r['COD-DISTRITO'].strip(); b = r['COD-BARRIO'].strip()
        dc = d.zfill(2) if d else None
        bc = (dc + str(int(b))) if (d and b) else None
        t1, traw = tel(r['TELEFONO'])
        partes = [clean(r['CLASE-VIAL']), clean(r['NOMBRE-VIA'])]
        num = clean(r['NUM'])
        dirtxt = ' '.join(p for p in partes if p) + ((' ' + num) if num else '')
        cp = clean(r['CODIGO-POSTAL'])
        if dirtxt and cp: dirtxt += ', ' + cp + ' Madrid'
        c = {'codigo': 'MAD-C-' + pk, 'nombre': clean(r['NOMBRE']), 'tipo_centro': tipo, 'uo': uoc,
             'tipo_gestion': None, 'titularidad': 'municipal',
             'direccion_texto': dirtxt or None, 'origen_direccion': None,
             'tipo_via': clean(r['CLASE-VIAL']) or None, 'nombre_via': clean(r['NOMBRE-VIA']) or None,
             'tipo_numeracion': clean(r['TIPO-NUM']) or None, 'numero': num or None,
             'escalera': clean(r['ESCALERAS']) or None, 'piso': clean(r['PLANTA']) or None, 'puerta': clean(r['PUERTA']) or None,
             'codigo_postal': cp or None, 'municipio': 'Madrid',
             'coordenadas_lat': float(r['LATITUD']) if clean(r['LATITUD']) else None,
             'coordenadas_lng': float(r['LONGITUD']) if clean(r['LONGITUD']) else None,
             'distrito_codigo': dc, 'barrio_codigo': bc,
             'telefono': t1, 'email': clean(r['EMAIL']) or None, 'web': clean(r['CONTENT-URL']) or None,
             'pendiente_verificar': bool(pend) or not dc, 'nota': nota, 'fuente': fuente}
        if traw: c['telefono_texto_fuente'] = traw
        if not dc:
            c['nota'] = ((nota + ' ') if nota else '') + 'La fuente no publica distrito/barrio.'
        if estado == 'incluido':
            if tipo in TIPOS_NUEVOS_COD:
                c['tipo_nuevo'] = True
            if not uoc:
                c['pendiente_verificar'] = True
            incl.append(c)
        else:
            c['tipo_centro'] = None; c['uo'] = None; c['tipo_sugerido'] = tsug; c['uo_sugerida'] = uosug
            c['titularidad'] = 'municipal'
            noenc.append(c)

incl.append({
    'codigo': 'MAD-C-CIAM-PUENTE-VALLECAS', 'nombre': 'CIAM Puente de Vallecas', 'tipo_centro': 'ciam', 'uo': CIAM_UO,
    'tipo_gestion': None, 'titularidad': 'municipal',
    'direccion_texto': None, 'origen_direccion': None, 'municipio': 'Madrid',
    'distrito_codigo': '13', 'barrio_codigo': None,
    'pendiente_verificar': True,
    'nota': 'Empieza a funcionar oficialmente el 15/12/2026 (Francisco Ursua, 14/12/2026). Dirección sin publicar: la nota de prensa oficial del Ayuntamiento (28/05/2026) no la da y no he encontrado ficha del centro en madrid.es ni en datos.madrid.es (dataset 205736). Madridiario (14/12/2026) cita al delegado del Área diciendo que empezó su actividad el 1 de noviembre y que está en un centro cultural: discrepancia con la fecha de Francisco, por aclarar. La Junta de Gobierno aprobó el 28/05/2026 el contrato para gestionarlo (1,5 M€, plurianual, Plan SURES), de modo que la gestión es contratada: tipo_gestion sin rellenar hasta confirmarlo.',
    'fuente': dict(FRANCISCO, nota_fuente='Existencia, nombre, distrito y fecha: Francisco Ursua.'),
    'fuentes_complementarias': [
        {'titulo': 'El primer Centro Integral de Atención a la Mujer abrirá en octubre en Puente de Vallecas (nota de prensa, Ayuntamiento de Madrid, 28/05/2026)', 'url': 'https://diario.madrid.es/blog/notas-de-prensa/el-primer-centro-integral-de-atencion-a-la-mujer-abrira-en-octubre-en-puente-de-vallecas/', 'consultado': CONSULTA},
        {'titulo': 'Más Madrid denuncia que el CIAM de Puente de Vallecas sigue sin atender a mujeres (Madridiario, 14/12/2026; prensa, no oficial)', 'url': 'https://www.madridiario.es/mas-madrid-denuncia-ciam-puente-vallecas-sigue-sin-atender-mujeres', 'consultado': CONSULTA},
    ],
})

def dump(path, obj, cabecera):
    os.makedirs(os.path.dirname(path), exist_ok=True)
    with open(path, 'w', encoding='utf-8') as fh:
        fh.write(cabecera)
        yaml.safe_dump(obj, fh, allow_unicode=True, sort_keys=False, width=200)

CAB = '# Paquete municipal Madrid - generado por build.py el ' + CONSULTA + ' a partir de fuentes oficiales (ver README.md).\n# BORRADOR para revisión de Francisco. No cargar sin revisar.\n'
dump(os.path.join(BASE, 'organizacion', 'uo.yaml'), {'parcial': True, 'unidades_organizativas': uos}, CAB)
dump(os.path.join(BASE, 'centros', 'centros.yaml'), {'parcial': True, 'centros': incl}, CAB)
dump(os.path.join(BASE, 'centros', 'tipos_centro_nuevos.yaml'), {'tipos_centro_nuevos': TIPOS_NUEVOS}, CAB + '# Tipos de centro que NO existen todavía en el repo (catálogo centro.tipo). Los centros de estos tipos llevan tipo_nuevo: true.\n')
dump(os.path.join(BASE, 'centros', 'no_encajan.yaml'), {'centros_sin_tipo_vida': noenc}, CAB + '# Centros municipales que NO encajan en los 13 tipos VIDA. No se cargan; decisión pendiente.\n')
dump(os.path.join(BASE, 'centros', 'excluidos.yaml'), {'excluidos': excl}, CAB + '# Registros de las fuentes descartados (no municipales o fuera de alcance), con motivo.\n')

# resumen
print('UO', len(uos), collections.Counter(u['tipo'] for u in uos))
print('centros', len(incl), collections.Counter(c['tipo_centro'] for c in incl))
print('pendientes', sum(c['pendiente_verificar'] for c in incl))
print('no_encajan', len(noenc), 'excluidos', len(excl))
print('por distrito', sorted(collections.Counter(c['distrito_codigo'] for c in incl).items(), key=lambda x: str(x[0])))
json.dump({'uo_tipo': collections.Counter(u['tipo'] for u in uos), 'centros_tipo': collections.Counter(c['tipo_centro'] for c in incl),
           'centros_distrito': collections.Counter(str(c['distrito_codigo']) for c in incl),
           'centros_tipo_distrito': collections.Counter(f"{c['tipo_centro']}|{c['distrito_codigo']}" for c in incl),
           'no_encajan_sugerido': collections.Counter(c['tipo_sugerido'] for c in noenc), 'excluidos': len(excl),
           'pendientes': [ (c['codigo'], c['nombre'], c['nota']) for c in incl if c['pendiente_verificar']]},
          open(os.path.join(BASE, 'resumen.json'), 'w'), ensure_ascii=False, indent=1)
