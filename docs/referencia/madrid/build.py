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
import sys
sys.path.insert(0, BASE)
import area_rpt

org = list(csv.DictReader(open(F('795391-organigrama-2026-09-01.csv'), encoding='utf-8-sig'), delimiter=';'))
by = {}
for r in org: by.setdefault(r['cod_unidad'], r)
rpt = json.load(open(F('rpt_distritos_departamentos_ss.json')))

URL_RPT_AREA = 'https://www.madrid.es/UnidadAyre/Estructura/RPT/FicherosRPT/AGPoliticaSociales_3T2026.pdf'
CONSULTA_RPT = '2026-12-15'
ORIGEN_ORG, ORIGEN_RPT_AREA, ORIGEN_RPT_JUNTAS = 'organigrama-2026-09-01', 'rpt-2026-09-30', 'rpt-juntas-2026-03-31'
ORIGENES = {ORIGEN_ORG, ORIGEN_RPT_AREA, ORIGEN_RPT_JUNTAS}
FRANCISCO = {'fuente': 'Francisco Ursua, 14/12/2026', 'consultado': CONSULTA}
FRANCISCO15 = {'fuente': 'Francisco Ursua, 15/12/2026', 'consultado': CONSULTA_RPT}

def src_org(extra=None):
    s = {'fuente': 'datos.madrid.es 795391 Organigrama del Ayuntamiento de Madrid (corte 01/09/2026)', 'url': URL_ORG, 'consultado': CONSULTA}
    if extra: s['nota_fuente'] = extra
    return s

def src_rpt_area(pagina):
    return {'fuente': 'RPT del Área de Gobierno de Políticas Sociales, Familia e Igualdad, 30.09.2026 (3T2026), p.%d' % pagina, 'url': URL_RPT_AREA, 'consultado': CONSULTA_RPT,
            'nota_fuente': 'PDF aportado por Francisco Ursua el 15/12/2026; la URL devuelve 403 a las descargas automáticas. Extracto de las líneas de unidad en fuentes/rpt-area-2026-09-30-unidades.csv.'}

# Tipos de UO que NO existen en el repo (TiposUnidadOrganizativaSeeder tiene 7). Las UO de estos tipos llevan tipo_nuevo: true.
TIPOS_UO_NUEVOS = [
    {'codigo': 'coordinacion', 'nombre': 'Coordinación General', 'tipo_nuevo': True, 'nivel': 'entre area_gobierno y dg',
     'motivo': 'La Coordinación General de Políticas Sociales, Familia e Igualdad (10215893) es el primer nivel que Francisco necesita; cuelga del Área y de ella cuelgan las DG. Ninguno de los 7 tipos del repo es ese nivel: dg es otro rango (órgano directivo inferior a la Coordinación) y mezclarlos haría que dos niveles distintos de la RPT compartieran tipo.',
     'convencion': 'Código en snake_case como los 7 del repo (ayuntamiento, area_gobierno, distrito, dg, sg, departamento, centro).',
     'fuente': dict(FRANCISCO15, nota_fuente='Decisión de Francisco (t62u, regla 7): usar el tipo del repo que encaje y, si no hay ninguno, proponer un tipo nuevo. Código y nombre propuestos por ZXBot, a confirmar.')},
    {'codigo': 'servicio', 'nombre': 'Servicio', 'tipo_nuevo': True, 'nivel': 'entre sg y departamento',
     'motivo': 'En la RPT hay Servicios (jefatura «JEFE/A DE SERVICIO», nivel 29) entre la SG y el Departamento (nivel 28). El repo no tiene tipo de UO para ellos y asimilarlos a departamento borraría un nivel de la RPT que Francisco quiere modelar.',
     'convencion': 'Código en snake_case como los 7 del repo.',
     'fuente': dict(FRANCISCO15, nota_fuente='Decisión de Francisco (t62u, regla 7): niveles Área, Coordinación General, DG, SG, Servicios y Departamentos. Código y nombre propuestos por ZXBot, a confirmar.')},
]
TIPOS_UO_NUEVOS_COD = {t['codigo'] for t in TIPOS_UO_NUEVOS}

uos = []
def uo(codigo, tipo, padre, nombre, origen, nombre_corto=None, alias_repo=None, fuente=None, nota=None, extra=None, pendiente=False):
    assert origen in ORIGENES and re.fullmatch(r'\d{8}', codigo), (codigo, origen)
    d = {'codigo': codigo, 'nombre': nombre, 'tipo': tipo}
    if tipo in TIPOS_UO_NUEVOS_COD: d['tipo_nuevo'] = True
    d['parent'] = padre
    if nombre_corto: d['nombre_corto'] = nombre_corto
    if alias_repo: d['alias_repo'] = alias_repo
    d['origen'] = origen
    if extra: d.update(extra)
    if pendiente: d['pendiente_verificar'] = True
    d['fuente'] = fuente or src_org()
    if nota: d['nota'] = nota
    uos.append(d)
    return d['codigo']

# Nombres con los que el repo (UoSeeder, MigracionTipoCentro) ya conoce algunas UO: el reconocimiento por nombre es solo TRANSITORIO,
# para las UO que ya existen en staging; las UO nuevas se reconocen por código.
ALIAS_REPO = {'10214926': 'Dirección General de Servicios Sociales', '10005936': 'Dirección General de Mayores', '10215895': 'Dirección General de Igualdad',
              '10002059': 'Departamento de Atención Primaria'}

AYTO = uo('10000001', 'ayuntamiento', None, by['10000001']['unidad'].strip(), ORIGEN_ORG)

# --- Estructura del Área, deducida de la RPT (area_rpt.py: reglas de Francisco, 15/12/2026) ---
NODOS, UO_EXCLUIDAS = area_rpt.arbol(BASE)

# --- Confirmación de Francisco (pt63u, 15/12/2026) sobre los Departamentos marcados a confirmar ---
# Se quedan (y ya no se marcan): 10001061, 10005945, 10228046, 10002061, 10005940, 10005942.
# Salen como Departamentos de apoyo a la gestión: 10225902, 10228261, 10227501, 10207409, 10225832 (este ya estaba fuera).
CONFIRMADOS_ENTRAN = {'10001061', '10005945', '10228046', '10002061', '10005940', '10005942'}
CONFIRMADOS_SALEN = {'10225902', '10228261', '10227501', '10207409'}
_fuera = [n for n in NODOS if n['codigo'] in CONFIRMADOS_SALEN]
assert len(_fuera) == len(CONFIRMADOS_SALEN) and CONFIRMADOS_ENTRAN <= {n['codigo'] for n in NODOS}
NODOS = [n for n in NODOS if n['codigo'] not in CONFIRMADOS_SALEN]
for n in _fuera:
    UO_EXCLUIDAS.append(dict(codigo=n['codigo'], nombre=n['nombre'], tipo=n['tipo'], padre=n['padre'], pagina=n['pagina'],
                             motivo='Departamento de apoyo a la gestión: sale de VIDA, confirmado por Francisco Ursua el 15/12/2026.'))
AREA = uo('10000040', 'area_gobierno', AYTO, by['10000040']['unidad'].strip(), ORIGEN_RPT_AREA, fuente=src_rpt_area(1))
SG_SSES_COD = area_rpt.SG_SSES
for n in NODOS:
    nota, pend, extra = [], False, {'rpt_pagina': n['pagina']}
    padre = AREA if n['tipo'] == 'coordinacion' else n['padre']
    if n['tipo'] == 'coordinacion':
        nota.append('Primer nivel que necesita VIDA: antes se omitía porque no había tipo de UO. Tipo nuevo coordinacion (ver organizacion/tipos_uo_nuevos.yaml).')
    if n.get('recolgado_de'):
        if n['padre'] == SG_SSES_COD:
            nota.append('El orden del documento lo pone dentro del Servicio de Coordinación Jurídico-Administrativa %s (no incluido en VIDA); cuelga de la SG: en la SG de Servicios Sociales y Emergencia Social todos los Departamentos cuelgan de la SG (Francisco, 15/12/2026).' % n['recolgado_de'])
        else:
            nota.append('Recolgado de la SG: el orden del documento lo pone dentro del Servicio de Coordinación Jurídico Administrativa %s (de apoyo, no incluido en VIDA) pero no es un Departamento claramente de apoyo.' % n['recolgado_de'])
            if n['codigo'] in CONFIRMADOS_ENTRAN:
                nota.append('Se queda colgado de la SG: confirmado por Francisco el 15/12/2026.')
            else:
                pend = True
                nota.append('Francisco debe confirmar que entra y cuelga de la SG.')
    if n['tipo'] == 'departamento':
        pp = n.get('primer_puesto')
        if pp and pp != 'JEFE/A DE DEPARTAMENTO':
            nota.append('Sin jefatura de departamento en la RPT (primer puesto: %s); entra igualmente: no importa quién sea el titular ni su nivel (Francisco, 15/12/2026).' % pp)
        if 'Progr.' in n['nombre']:
            nota.append('Nombre tal como figura en la RPT, con «Progr.» abreviado.')
    alias = ALIAS_REPO.get(n['codigo'])
    if n['codigo'] == '10002059':
        nota.append('Es el Departamento que coordina los CSS de Atención Social Primaria (Francisco, 15/12/2026). Sustituye a la UO provisional MAD-UO-PROV-ATENCION-PRIMARIA (borrada); el repo lo llama «Departamento de Atención Primaria» (alias_repo, solo para reconocerlo en staging).')
    fuente = src_rpt_area(n['pagina'])
    if n['codigo'] == '10002059': fuente = dict(fuente, nota_fuente=fuente['nota_fuente'] + ' Identificación como Departamento de Atención Primaria: Francisco Ursua, 15/12/2026.')
    uo(n['codigo'], n['tipo'] if n['tipo'] != 'coordinacion' else 'coordinacion', padre, n['nombre'], ORIGEN_RPT_AREA, alias_repo=alias, fuente=fuente, extra=extra, pendiente=pend, nota=' '.join(nota) or None)
COD_UO = {u['codigo'] for u in uos}

# --- Distritos y sus Departamentos de Servicios Sociales (siguen como estaban; el código es el de la RPT de la Junta) ---
DISTUO, DEPSS = {}, {}
orgdist = {r['unidad'].replace('Distrito de ', '').strip(): c for c, r in by.items() if r['nivel_jerarquico'] == '2' and r['unidad'].startswith('Distrito de ')}
for dc, dn in DISTRITOS.items():
    oc = orgdist[dn]
    DISTUO[dc] = uo(oc, 'distrito', AYTO, by[oc]['unidad'].strip(), ORIGEN_ORG, nombre_corto=dn, alias_repo=dn if dn in ('Arganzuela','Retiro') else None, extra={'distrito_codigo': dc},
                    nota='Las UO de distrito del repo (UoSeeder) usan solo el nombre corto; aquí va en nombre_corto.' if dn in ('Arganzuela','Retiro') else None)
    depcod, depnum = rpt[dc]['departamento_ss']
    DEPSS[dc] = uo(depcod, 'departamento', DISTUO[dc], 'Departamento de Servicios Sociales del Distrito de ' + dn, ORIGEN_RPT_JUNTAS,
                   nombre_corto=('Dpto. SS.SS. ' + dn)[:40], extra={'distrito_codigo': dc, 'nombre_oficial': 'Departamento de Servicios Sociales', 'codigo_rpt': depnum},
                   fuente={'fuente': 'RPT del Ayuntamiento de Madrid, Distrito de ' + dn + ' (a ' + rpt[dc]['fecha_rpt'] + ')', 'url': rpt[dc]['url'], 'consultado': CONSULTA},
                   nota='En la RPT cuelga de la Coordinación del Distrito (' + rpt[dc]['coordinacion'] + '), que no se modela (solo el Área de Políticas Sociales lleva Coordinación en el paquete). El nombre oficial es solo "Departamento de Servicios Sociales"; se añade el distrito para que sea único.')

# UO de la RPT a las que se asignan los centros (cada una debe existir)
U = {k: v for k, v in dict(
    SG_INC='10004711', SG_MAY='10007601', SG_FAM='10007602', SG_VG='10215896',
    D_SINHOGAR='10222614', D_CONVIVENCIA='10005945', D_CENTROS_DIA='10005937', D_PROTECCION='10005940', D_FAMILIA='10005942',
    D_PAREJA='10216641', D_OTRAS_VIOLENCIAS='10227152', D_IGUALDAD='10207410', D_DISCAPACIDAD='10224919', DG_IGUALDAD='10215895').items()}
for k, v in U.items(): assert v in COD_UO, (k, v)
SG_INC, SG_MAY, SG_FAM, SG_VG = U['SG_INC'], U['SG_MAY'], U['SG_FAM'], U['SG_VG']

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
INMIGRANTES = {'179409', '5309191'}
def crit(t): return 'UO por competencia: ' + t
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
        if pk == '185182':   # SAVG 24 h: violencia de género en la pareja
            return 'incluido', 'centro_vg', U['D_PAREJA'], False, crit('Departamento de Atención a la Violencia de Pareja/Expareja (10216641): el SAVG 24 h atiende a mujeres víctimas de violencia de género en la pareja o expareja. Criterio de competencia por nombre; la RPT no lista el centro.'), None, None
        return 'incluido', 'centro_vg', U['D_OTRAS_VIOLENCIAS'], False, crit('Departamento de Otras Violencias (10227152): violencia sexual y trata y explotación sexual, o sea, las violencias que no son de pareja. Criterio de competencia por exclusión; la RPT no lista el centro.'), None, None
    if pk == '11571909':
        return 'incluido', 'centro_vg', U['D_OTRAS_VIOLENCIAS'], True, 'Solo aparece en el dataset genérico 212774; gestionado por una entidad (Trabe). No consta expresamente la titularidad municipal. ' + crit('Departamento de Otras Violencias (10227152): trata de mujeres, criterio de competencia por exclusión.'), None, None
    if pk in PUNTOS_OBSERVATORIO:
        return 'excluido', None, None, False, 'Fuera del paquete por decisión de Francisco Ursua (14/12/2026): los Puntos Municipales del Observatorio Regional de VG están a extinguir, igual que los Espacios de Igualdad; no merece la pena modelarlos, porque si VIDA llega a producción será como herramienta para los CIAM.', None, None
    if n.startswith('Espacio de Igualdad'):
        return 'excluido', None, None, False, 'Fuera del paquete por decisión de Francisco Ursua (14/12/2026): los Espacios de Igualdad serán sustituidos por los CIAM (el Ayuntamiento los presenta como su evolución).', None, None
    if pk == '11645971':
        return 'incluido', 'servicio_especifico', U['D_IGUALDAD'], False, crit('Departamento de Igualdad y Diversidad (10207410): atención a víctimas de LGTBIfobia, competencia de igualdad y diversidad por el nombre.'), None, None
    if pk in SIN_HOGAR_RED:
        nota = 'Recurso de la Red Municipal de Atención a Personas Sin Hogar.'
        if 'Frío' in n or 'Frio' in n: nota += ' Dispositivo estacional (Campaña contra el Frío, 23 nov - 31 mar).'
        if pk in INMIGRANTES:
            return 'incluido', 'albergue', SG_INC, False, nota + ' ' + crit('SG de Inclusión Social (10004711): centro de acogida para inmigrantes, que podría depender también del Departamento de Convivencia e Integración (10005945); no está claro, así que se queda en la SG.'), None, None
        return 'incluido', 'albergue', U['D_SINHOGAR'], False, nota + ' ' + crit('Departamento de Prevención del Sinhogarismo y Atención a Personas sin Hogar (10222614). La RPT lo confirma: su Sección de Atención a Personas sin Hogar y la Unidad Técnica del Centro de Acogida San Isidro vienen a continuación (p.39-40).'), None, None
    if pk in SIN_HOGAR_DUDA:
        if pk in INMIGRANTES:
            return 'incluido', 'albergue', SG_INC, True, 'Centro de acogida que figura solo en el dataset genérico 212774; no consta expresamente que sea de la red municipal. ' + crit('SG de Inclusión Social (10004711): centro de acogida para familias inmigrantes; no está claro si depende del Departamento de Convivencia e Integración (10005945) o del de Sinhogarismo, así que se queda en la SG.'), None, None
        return 'incluido', 'albergue', U['D_SINHOGAR'], True, 'Centro de acogida que figura solo en el dataset genérico 212774; no consta expresamente que sea de la red municipal. ' + crit('Departamento de Prevención del Sinhogarismo y Atención a Personas sin Hogar (10222614), como el resto de la red.'), None, None
    if t == 'ComedoresSociales':
        return 'excluido', None, None, False, 'Comedor social de entidad privada/religiosa; no es recurso municipal ni encaja en los 13 tipos.', None, None
    if ds.startswith('205244'):
        if 'CAI' in n: return 'incluido', 'css_especializado', U['D_PROTECCION'], False, 'Centro de Atención a la Infancia (protección de menores). ' + crit('Departamento de Protección a la Infancia y Adolescencia (10005940). La RPT lo confirma: la Sección de Coordinación de Centros de Atención a la Infancia y las Unidades de los CAI I, II y III vienen a continuación (p.84-87).'), None, None
        if 'CAF' in n: return 'incluido', 'css_especializado', U['D_FAMILIA'], False, 'Centro de Apoyo a las Familias. ' + crit('Departamento de Familia (10005942): competencia por el nombre; la RPT no lista los CAF, solo su Sección de Coordinación de Programas de Familia (p.88).'), None, None
        if 'PEF' in n: return 'incluido', 'punto_encuentro', U['D_FAMILIA'], True, 'El dataset publica un único registro para todos los Puntos de Encuentro Familiar; puede haber varias sedes no desglosadas. ' + crit('Departamento de Familia (10005942): competencia por el nombre, la RPT no lista el servicio.'), None, None
        if 'ASPA' in n: return 'incluido', 'recurso_educativo', SG_FAM, False, 'Programa de Apoyo Socioeducativo y Prelaboral para Adolescentes. ' + crit('SG de Familia e Infancia (10007602): el candidato es el Departamento de Prevención del Riesgo Social en la Infancia y Adolescencia (10002061), pero la RPT no lo documenta; se queda en la SG hasta que Francisco lo confirme.'), None, None
        if 'Centro de Día Infantil' in n or 'Quedamos al salir' in n:
            return 'incluido', 'centro_dia_inf', SG_FAM, True, 'UO asignada por materia (Familia e Infancia); el dataset no indica si lo gestiona la DG o la Junta de Distrito. ' + crit('SG de Familia e Infancia (10007602): ningún Departamento de la RPT recoge claramente estos centros de día infantiles (según el dataset puede gestionarlos la Junta de Distrito), así que se queda en la SG.') + (' Es un programa en un colegio, no un centro propio.' if 'Quedamos' in n else ''), None, None
    if ds.startswith('200342'):
        if 'Privado' in n: return 'excluido', None, None, False, 'Centro de día privado (no municipal).', None, None
        return 'incluido', 'centro_dia', U['D_CENTROS_DIA'], False, 'Centro de día municipal para mayores. ' + crit('Departamento de Centros de Día y Residenciales (10005937). La RPT lo confirma: sus Secciones de Centros de Día Zona 1 y Zona 2 y Recursos Residenciales y la Sección de Atención Geriátrica vienen a continuación (p.63-64).'), None, None
    if ds.startswith('300048'):
        if pk in RES_MUN: return 'incluido', 'residencia_mayores', U['D_CENTROS_DIA'], False, crit('Departamento de Centros de Día y Residenciales (10005937): lo confirma su Sección de Centro de Día Zona 2 y Recursos Residenciales (p.63).'), None, None
        if pk in APART_MUN: return 'incluido', 'piso_insercion', U['D_CENTROS_DIA'], False, 'Apartamentos municipales para mayores, asimilados a vivienda tutelada. ' + crit('Departamento de Centros de Día y Residenciales (10005937): son un recurso residencial; competencia por el nombre, la RPT no los lista.'), None, None
        return 'excluido', None, None, False, 'Residencia no municipal (Comunidad de Madrid o privada) o titularidad no acreditada en la fuente.', None, None
    if ds.startswith('205712'):
        if '@madrid.es' in r['EMAIL']: return 'incluido', 'servicio_especifico', U['D_DISCAPACIDAD'], False, 'Oficina municipal (correo @madrid.es). ' + crit('Departamento de Apoyo a la Discapacidad (10224919): competencia por el nombre; es el único Departamento de discapacidad de la SG de Innovación Social y Atención a la Discapacidad.'), None, None
        return 'excluido', None, None, False, 'Centro de discapacidad de entidad privada, estatal o de la Comunidad de Madrid.', None, None
    if ds.startswith('200337') or t in ('CentrosMayores',):
        return 'incluido', 'centro_mayores', dep, dep is None, 'Centro Municipal de Mayores. Tipo NUEVO (centro_mayores). Cuelga del Departamento de Servicios Sociales de su distrito: en las RPT 1T2026 de los 21 distritos, todos los puestos «Coordinador/a de Centro de Mayores» están dentro de ese departamento.', None, None
    if pk in COMUNITARIOS:
        return 'no_encaja', None, None, False, COMUN_NOTA[pk], 'servicio_especifico', dep
    if pk in ('180107','185496'):
        return 'incluido', 'servicio_especifico', U['D_CONVIVENCIA'], True, 'Oficina municipal de información y acompañamiento a inmigrantes; correo de una entidad gestora. ' + crit('Departamento de Convivencia e Integración (10005945). La RPT lo apoya: su Sección de Atención a la Inmigración e Interculturalidad viene a continuación (p.52).'), None, None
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
    'codigo': 'MAD-C-CIAM-PUENTE-VALLECAS', 'nombre': 'CIAM Puente de Vallecas', 'tipo_centro': 'ciam', 'uo': U['DG_IGUALDAD'],
    'tipo_gestion': None, 'titularidad': 'municipal',
    'direccion_texto': None, 'origen_direccion': None, 'municipio': 'Madrid',
    'distrito_codigo': '13', 'barrio_codigo': None,
    'pendiente_verificar': True,
    'nota': 'Empieza a funcionar oficialmente el 15/12/2026 (Francisco Ursua, 14/12/2026). Dirección sin publicar: la nota de prensa oficial del Ayuntamiento (28/05/2026) no la da y no he encontrado ficha del centro en madrid.es ni en datos.madrid.es (dataset 205736). Madridiario (14/12/2026) cita al delegado del Área diciendo que empezó su actividad el 1 de noviembre y que está en un centro cultural: discrepancia con la fecha de Francisco, por aclarar. La Junta de Gobierno aprobó el 28/05/2026 el contrato para gestionarlo (1,5 M€, plurianual, Plan SURES), de modo que la gestión es contratada: tipo_gestion sin rellenar hasta confirmarlo. UO: ' + 'Cuelga directamente de la DG de Igualdad y contra la Violencia de Género (10215895), por decisión de Francisco (15/12/2026): los CIAM cubren competencias de las dos SG (Igualdad y Diversidad, y Prevención y Atención frente a la VG) y hoy las dos subdirectoras llevan el proyecto. Es previsible que la RPT cambie y que esto cambie con ella.',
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
dump(os.path.join(BASE, 'organizacion', 'tipos_uo_nuevos.yaml'), {'tipos_uo_nuevos': TIPOS_UO_NUEVOS}, CAB + '# Tipos de UO que NO existen todavía en el repo (TiposUnidadOrganizativaSeeder, 7 tipos). Las UO de estos tipos llevan tipo_nuevo: true.\n')
EXC = [dict(codigo=e['codigo'], nombre=e['nombre'], tipo=e['tipo'], parent_en_rpt=e['padre'], rpt_pagina=e['pagina'], origen=ORIGEN_RPT_AREA, motivo=e['motivo'],
            **({'nota': 'Está en la SG de Servicios Sociales y Emergencia Social, donde Francisco dijo que todos los Departamentos cuelgan de la SG salvo la Coordinación Jurídico Administrativa. Por el nombre es de apoyo. Confirmado como Departamento de apoyo a la gestión por Francisco el 15/12/2026.'} if e['codigo'] == '10225832' else {}),
            fuente=src_rpt_area(e['pagina'])) for e in UO_EXCLUIDAS]
dump(os.path.join(BASE, 'organizacion', 'uo_excluidas.yaml'), {'uo_excluidas': EXC}, CAB + '# Unidades de la RPT del Área que cumplen el nivel (Servicio o Departamento) pero NO entran en VIDA, con el motivo. Nada se descarta en silencio.\n')
dump(os.path.join(BASE, 'centros', 'centros.yaml'), {'parcial': True, 'tipos_numeracion': {'V': 'numero', 'NUM': 'numero', 'S/N': 'sin_numero', 'KM': 'km'}, 'centros': incl}, CAB)
dump(os.path.join(BASE, 'centros', 'tipos_centro_nuevos.yaml'), {'tipos_centro_nuevos': TIPOS_NUEVOS}, CAB + '# Tipos de centro que NO existen todavía en el repo (catálogo centro.tipo). Los centros de estos tipos llevan tipo_nuevo: true.\n')
dump(os.path.join(BASE, 'centros', 'no_encajan.yaml'), {'centros_sin_tipo_vida': noenc}, CAB + '# Centros municipales que NO encajan en los 13 tipos VIDA. No se cargan; decisión pendiente.\n')
dump(os.path.join(BASE, 'centros', 'excluidos.yaml'), {'excluidos': excl}, CAB + '# Registros de las fuentes descartados (no municipales o fuera de alcance), con motivo.\n')

# árbol del Área (texto legible, para revisar sin abrir el YAML)
_por = collections.defaultdict(list)
for _u in uos: _por[_u['parent']].append(_u)
_lin = ['# Estructura del Área de Gobierno de Políticas Sociales, Familia e Igualdad que entra en VIDA (RPT 30.09.2026)', '',
        'Generado por build.py. Formato: código, tipo, nombre, [página de la RPT]. La marca ⚠ es pendiente_verificar (Francisco debe confirmar). Los distritos y sus Departamentos de Servicios Sociales no se repiten aquí.', '', '~~~']
def _pr(cod, d=0):
    for _u in _por[cod]:
        if _u['tipo'] in ('distrito',) or _u.get('distrito_codigo'): continue
        _lin.append('%s%s  %-12s %s%s%s' % ('  ' * d, _u['codigo'], _u['tipo'], _u['nombre'], '  [p.%s]' % _u['rpt_pagina'] if _u.get('rpt_pagina') else '', '  ⚠' if _u.get('pendiente_verificar') else ''))
        _pr(_u['codigo'], d + 1)
_pr(AYTO)
_lin += ['~~~', '', '## Unidades del Área que NO entran (ver organizacion/uo_excluidas.yaml)', '']
for _e in UO_EXCLUIDAS: _lin.append('- %s  %s  %s  [p.%s]' % (_e['codigo'], _e['tipo'], _e['nombre'], _e['pagina']))
open(os.path.join(BASE, 'organizacion', 'arbol_area.md'), 'w', encoding='utf-8').write('\n'.join(_lin) + '\n')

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
